# Autentikasi

Driver_Hub punya dua mekanisme login yang terpisah total — satu untuk dispatcher di web, satu untuk driver di HP Android.

## Ringkasan

| Layer | Guard/Middleware | Siapa | Bentuk kredensial |
|---|---|---|---|
| Web Panel | Session guard `drvhub_web` | Dispatcher, Admin, Super Admin, SPV | Session cookie |
| REST API | `drvhub.dev-auth` (alias `DevTokenAuth`) | Driver | Bearer token (kolom `auth_token` di `drv_users`) |

> **Status & rencana:** Auth API saat ini pakai token custom sederhana (bukan Laravel Sanctum) — token acak disimpan di kolom `drv_users.auth_token` saat login, dan divalidasi oleh middleware `DevTokenAuth` pada setiap request. Migrasi ke Sanctum direncanakan, kontrak header (`Authorization: Bearer <token>`) tidak akan berubah. Flag `driver_hub.api_auth_enabled` mengontrol mode ini.

## 1. Login Dispatcher (Web Panel)

Three-step login: **pilih company → pilih branch/cabang → isi username & password**.

- Company & branch diambil dari `RCM_HGS_DUMMY.ms_company` / `ms_cabang` (read-only) — bukan tabel lokal, supaya daftar cabang selalu sinkron dengan RCM.
- Validasi: branch yang dipilih harus benar-benar milik company yang dipilih.
- **Hanya role dispatcher/admin/SPV/super_admin yang boleh login di web.** Akun dengan role `driver` ditolak dengan pesan yang mengarahkan ke aplikasi Android (`User::canAccessWeb()`).
- Saat login berhasil, `rec_comcode` user di-sync dengan nama branch RCM terbaru.

**Register dispatcher baru:** akun baru dibuat dengan status **pending**, menunggu approval admin/super_admin di menu Manajemen Pengguna (lihat chapter [10](10-manajemen-driver-user.md)) sebelum bisa dipakai login.

Endpoint terkait (`Http/Controllers/Web/AuthController.php`):

| Method | Path | Aksi |
|---|---|---|
| GET | `/driver-hub/login` | `showLogin` |
| POST | `/driver-hub/login` | `login` |
| GET | `/driver-hub/register` | `showRegister` |
| POST | `/driver-hub/register` | `register` |
| POST | `/driver-hub/logout` | `logout` |

## 2. Login Driver (REST API)

Alur di Android:

1. `GET /api/v1/driver-hub/companies` (public) — daftar company untuk dropdown.
2. `GET /api/v1/driver-hub/branches` (public) — daftar cabang.
3. `POST /api/v1/driver-hub/auth/login` (public, throttle 10/menit/IP) — kirim username + password (+ konteks cabang). Backend mencocokkan `drv_users.usr_loginname` + `rec_areacode`, verifikasi bcrypt, cek `rec_status=1` dan role driver.
4. Jika valid → server men-generate `auth_token` acak, simpan ke `drv_users.auth_token`, kembalikan token + profil user.
5. Android menyimpan token (idealnya di `EncryptedSharedPreferences`) dan mengirimkannya di header `Authorization: Bearer <token>` untuk semua endpoint protected.

**Register driver baru** (`POST /api/v1/driver-hub/auth/register`, public, throttle 10/menit/IP): validasi `cab_code` harus ada di `RCM_HGS_DUMMY.ms_cabang`, akun langsung dibuat dengan `rec_status=1` (aktif — tidak ada tahap approval terpisah untuk driver, berbeda dari dispatcher).

**Endpoint auth lain** (protected, middleware `drvhub.dev-auth` + `throttle:120,1`):

| Method | Path | Aksi |
|---|---|---|
| POST | `/api/v1/driver-hub/auth/logout` | Invalidasi `auth_token` (di-set NULL di server) — Android wajib hapus token lokal juga |
| GET | `/api/v1/driver-hub/auth/me` | Info driver yang sedang login |
| POST | `/api/v1/driver-hub/auth/update-password` | Ganti password driver |

Detail request/response lengkap: lihat chapter [12 — Referensi API](12-referensi-api.md).

## 3. Provisioning akun driver dari RCM

Driver tidak selalu perlu registrasi manual — dispatcher bisa membuat akun langsung dari data master RCM saat proses import SPK (lihat chapter [02](02-alur-import-rcm.md)), lewat `DriverProvisioningService`:

- Username auto-generate dari nama depan driver RCM (mis. `asep.ari`), kalau bentrok ditambah angka (`asep.ari.1`, dst.)
- Password sementara: **`Password123`** — ditampilkan sekali ke dispatcher untuk dibacakan lewat telepon ke driver, **bukan** dikirim lewat chat grup
- Akun otomatis ter-mapping ke `rcm_drv_id` sehingga sinkron dengan data RCM ke depannya

## 4. Middleware kunci

| Middleware | Fungsi |
|---|---|
| `drvhub.web` | Guard session untuk seluruh route dispatcher panel |
| `drvhub.dev-auth` (`DevTokenAuth`) | Validasi Bearer token untuk endpoint API driver |
| `EnsureWebUser` | Memastikan user web punya role yang diizinkan mengakses panel |

## 5. Hal yang perlu diperhatikan tim IT/support

- Password driver yang lupa **hanya bisa direset oleh dispatcher** lewat menu Manajemen Driver (reset password menampilkan kredensial sementara satu kali, hilang setelah refresh halaman) — lihat chapter [10](10-manajemen-driver-user.md).
- Akun dispatcher yang di-nonaktifkan otomatis tidak bisa login lagi meski sesi masih tersimpan di browser (dicek ulang tiap request lewat status `rec_status`).
- Toggle status driver juga otomatis mencabut `auth_token` yang aktif — driver langsung ter-logout dari HP.
