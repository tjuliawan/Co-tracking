<?php

namespace App\Modules\DriverHub\Services;

use App\Modules\DriverHub\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Provision / link akun drvhub_users ke driver RCM (ms_driver.Drv_Id).
 *
 * - RCM strict READ-ONLY: hanya SELECT pada koneksi `rcm`.
 * - Penulisan hanya pada drvhub_users (koneksi default).
 *
 * Skema mapping:
 *   drvhub_users.rcm_drv_id == RCM_HGS_DUMMY.ms_driver.Drv_Id
 *                            == tr_kp_order_DN.kporderdn_Driver_code
 */
class DriverProvisioningService
{
    /**
     * Password sementara default untuk akun driver yang baru di-provision.
     * Aturan: minimal 8 karakter, mengandung huruf besar, dan angka.
     * Driver wajib ganti password saat login pertama (di-handle di flow login).
     */
    public const TEMP_PASSWORD = 'Password123';

    /**
     * Buat akun drvhub_users baru berdasarkan data RCM.ms_driver.
     *
     * @return array{user: User, temp_password: string}
     */
    public function provisionFromRcm(string $rcmDrvId, ?string $actorLogin = null): array
    {
        $rcmDrvId = trim($rcmDrvId);
        if ($rcmDrvId === '') {
            throw ValidationException::withMessages([
                'rcm_drv_id' => 'Drv_Id RCM wajib diisi.',
            ]);
        }

        // Sumber kebenaran: ms_driver di RCM (read-only).
        $rcmDriver = DB::connection('rcm')->table('ms_driver')
            ->where('Drv_Id', $rcmDrvId)
            ->where('rec_status', 1)
            ->first();
        if (! $rcmDriver) {
            throw ValidationException::withMessages([
                'rcm_drv_id' => 'Driver "' . $rcmDrvId . '" tidak ditemukan / nonaktif di RCM.ms_driver.',
            ]);
        }

        // Duplikasi cek — Drv_Id sudah ter-mapping ke salah satu user lokal?
        $existing = User::query()->where('rcm_drv_id', $rcmDrvId)->first();
        if ($existing) {
            throw ValidationException::withMessages([
                'rcm_drv_id' => 'Drv_Id "' . $rcmDrvId . '" sudah ter-mapping ke user lokal "' . $existing->usr_loginname . '".',
            ]);
        }

        // Loginname diturunkan dari Drv_FistName saja — bukan dari Drv_Id —
        // karena Drv_Id di RCM formatnya tidak konsisten (campuran nama+angka,
        // angka saja, dll). Drv_FistName lebih natural & mudah diingat driver
        // saat login. Kalau bentrok, ditambah suffix angka (`.1`, `.2`, dst).
        $firstName = trim((string) ($rcmDriver->Drv_FistName ?? ''));
        $loginname = $this->generateUniqueLoginname($firstName, $rcmDrvId);
        $email     = $this->generateUniqueEmail($loginname);
        $tempPwd   = self::TEMP_PASSWORD;

        $fullname = $this->buildFullName($rcmDriver);

        $user = User::create([
            'usr_loginname'  => $loginname,
            'usr_fullname'   => $fullname !== '' ? $fullname : null,
            'usr_loginemail' => $email,
            'password_hash'  => Hash::make($tempPwd),
            'usr_rolecode'   => 'driver',
            'rec_status'     => 1,
            'rcm_drv_id'     => $rcmDrvId,
            'rec_areacode'   => (string) ($rcmDriver->rec_areacode ?? ''),
            'rec_comcode'    => (string) ($rcmDriver->rec_comcode ?? ''),
        ]);

        return [
            'user'          => $user,
            'temp_password' => $tempPwd,
            'rcm_driver'    => $rcmDriver,
        ];
    }

    /**
     * Sambungkan user drvhub_users yang sudah ada ke Drv_Id RCM tertentu.
     */
    public function linkExistingUser(int $userId, string $rcmDrvId): User
    {
        $rcmDrvId = trim($rcmDrvId);

        $user = User::query()->find($userId);
        if (! $user) {
            throw ValidationException::withMessages([
                'user_id' => 'User tidak ditemukan.',
            ]);
        }
        if ($user->usr_rolecode !== 'driver') {
            throw ValidationException::withMessages([
                'user_id' => 'User bukan role driver.',
            ]);
        }

        $rcmExists = DB::connection('rcm')->table('ms_driver')
            ->where('Drv_Id', $rcmDrvId)
            ->where('rec_status', 1)
            ->first(['Drv_Id', 'Drv_FistName', 'Drv_LastName']);
        if (! $rcmExists) {
            throw ValidationException::withMessages([
                'rcm_drv_id' => 'Drv_Id "' . $rcmDrvId . '" tidak ditemukan / nonaktif di RCM.',
            ]);
        }

        $other = User::query()
            ->where('rcm_drv_id', $rcmDrvId)
            ->where('id', '!=', $userId)
            ->first();
        if ($other) {
            throw ValidationException::withMessages([
                'rcm_drv_id' => 'Drv_Id sudah dipakai user "' . $other->usr_loginname . '".',
            ]);
        }

        $user->rcm_drv_id = $rcmDrvId;
        $rcmFullname = $this->buildFullName($rcmExists);
        if ($rcmFullname !== '' && empty($user->usr_fullname)) {
            $user->usr_fullname = $rcmFullname;
        }
        $user->save();

        return $user;
    }

    /**
     * Susun nama lengkap dari row RCM.ms_driver.
     * Catatan: kolom asli di RCM bernama `Drv_FistName` (typo bawaan database)
     * dan `Drv_LastName`. Jika `Drv_LastName` identik / sudah terkandung di
     * `Drv_FistName` (kasus data kotor yg cukup umum di RCM), kita pakai
     * `Drv_FistName` saja agar tidak jadi "Asep Ari Asep Ari".
     */
    private function buildFullName(?object $rcmDriver): string
    {
        if (! $rcmDriver) {
            return '';
        }
        $first = trim((string) ($rcmDriver->Drv_FistName ?? ''));
        $last  = trim((string) ($rcmDriver->Drv_LastName ?? ''));
        $first = (string) preg_replace('/\s+/', ' ', $first);
        $last  = (string) preg_replace('/\s+/', ' ', $last);

        if ($last === '' || strcasecmp($first, $last) === 0) {
            return $first;
        }
        // hindari duplikasi parsial: "Asep Ari" + "Ari" -> "Asep Ari"
        if ($first !== '' && stripos($first, $last) !== false) {
            return $first;
        }
        return trim($first . ' ' . $last);
    }

    /**
     * Generate loginname unik dari Drv_FistName.
     *
     * - Sumber utama: nama depan driver (di-lowercase, hilangkan karakter non-alfanumerik).
     *   Spasi/karakter aneh diganti titik. Contoh: "Asep Ari" → "asep.ari".
     * - Fallback bila nama kosong/tidak menghasilkan apa pun: `drv.<drvId>` agar tetap unik.
     * - Anti-bentrok: tambah suffix `.1`, `.2`, dst sampai unik.
     */
    private function generateUniqueLoginname(?string $firstName, string $drvId): string
    {
        $base = Str::of((string) $firstName)
            ->lower()
            ->ascii()
            ->replaceMatches('/[^a-z0-9]+/', '.')
            ->trim('.')
            ->toString();

        if ($base === '') {
            $base = 'drv.' . Str::of($drvId)->lower()->replaceMatches('/[^a-z0-9]+/', '')->toString();
        }
        $base = Str::limit($base, 50, '');

        $candidate = $base;
        $i = 1;
        while (User::query()->where('usr_loginname', $candidate)->exists()) {
            $candidate = Str::limit($base, 56, '') . '.' . $i;
            $i++;
            if ($i > 999) {
                $candidate = $base . '.' . Str::lower(Str::random(4));
                break;
            }
        }
        return $candidate;
    }

    private function generateUniqueEmail(string $loginname): string
    {
        $base = $loginname . '@driver.local';
        $candidate = $base;
        $i = 1;
        while (User::query()->where('usr_loginemail', $candidate)->exists()) {
            $candidate = $loginname . '+' . $i . '@driver.local';
            $i++;
        }
        return $candidate;
    }
}
