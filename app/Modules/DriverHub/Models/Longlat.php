<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master titik geografis (drv_tr_longlat).
 *
 * Hasil merge dari drv_ms_destination + drv_ms_longlat (lama). Sekarang
 * `drv_code_longlat` jadi natural key tunggal yang dipakai SPK
 * (drv_from_code, drv_dest_code), drv_ms_route (ms_point_1..6), dan
 * drv_tr_spk_meta (drv_pool_dest_code).
 *
 *  drv_codedesc:  POOL / PABRIK / DEPO / SPBU
 *  drv_name:      display name (mis. "POOL CAKUNG", "SPBU PERTAMINA KM12")
 *
 * Handheld membaca drv_codedesc setiap titik di route untuk memutuskan
 * apakah perlu menampilkan konfirmasi masuk/keluar SPBU. Rute tanpa titik
 * ber-codedesc SPBU tidak akan pernah memunculkan step SPBU.
 */
class Longlat extends Model
{
    // Nilai valid drv_codedesc
    public const CODEDESC_POOL   = 'POOL';
    public const CODEDESC_PABRIK = 'PABRIK';
    public const CODEDESC_DEPO   = 'DEPO';
    public const CODEDESC_SPBU   = 'SPBU';
    protected $table = 'drv_tr_longlat';

    public const CREATED_AT = 'rec_datecreated';
    public const UPDATED_AT = 'rec_dateupdated';

    protected $fillable = [
        'drv_code_longlat',
        'drv_codedesc',
        'drv_name',
        'drv_latitude',
        'drv_longitude',
        'drv_address',
        'rec_status',
        'rec_usercreated',
        'rec_userupdated',
    ];

    protected $casts = [
        'drv_latitude'  => 'decimal:7',
        'drv_longitude' => 'decimal:7',
        'rec_status'    => 'boolean',
    ];

    /**
     * Apakah titik ini adalah SPBU (memerlukan konfirmasi isi BBM).
     * Handheld membaca ini via response route untuk membangun checkpoint list.
     */
    public function isFuelStop(): bool
    {
        return $this->drv_codedesc === self::CODEDESC_SPBU;
    }

    /**
     * Daftar tipe yang valid (drv_codedesc).
     *
     * @return array<int, string>
     */
    public static function codedescOptions(): array
    {
        return [self::CODEDESC_POOL, self::CODEDESC_PABRIK, self::CODEDESC_DEPO, self::CODEDESC_SPBU];
    }

    /**
     * Generate kode titik berurutan berdasarkan tipe.
     * Format: {TIPE}{nnn} — mis. POOL001, PABRIK002, DEPO015, SPBU003.
     *
     * Mencari running number tertinggi yang sudah dipakai (yang punya prefix
     * sama) lalu +1. Jika belum ada satupun, mulai dari 001. Padding 3 digit;
     * begitu mencapai 1000+ otomatis melebar (POOL1000, POOL1001, ...).
     */
    public static function generateNextCode(string $type): string
    {
        $prefix = strtoupper(trim($type));
        $existing = static::query()
            ->where('drv_codedesc', $prefix)
            ->where('drv_code_longlat', 'like', $prefix . '%')
            ->pluck('drv_code_longlat');

        $max = 0;
        $prefixLen = strlen($prefix);
        foreach ($existing as $code) {
            $tail = substr((string) $code, $prefixLen);
            if ($tail !== '' && ctype_digit($tail)) {
                $n = (int) $tail;
                if ($n > $max) $max = $n;
            }
        }
        $next = $max + 1;
        return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
