# Manajemen Driver & Pengguna

Dua controller terpisah — satu untuk akun **driver** (pengguna aplikasi Android), satu untuk akun **staf kantor** (dispatcher/admin/SPV).

## Manajemen Driver (`DriverManagementController`)

Menu `/driver-hub/drivers` — dipakai terutama untuk membantu driver yang lupa username/password atau akunnya bermasalah.

| Method | Path | Aksi |
|---|---|---|
| GET | `drivers` | Daftar driver |
| GET | `drivers/{id}` | Detail — termasuk snapshot RCM, SPK terbaru, statistik |
| PUT | `drivers/{id}` | Ubah username/email |
| POST | `drivers/{id}/reset-password` | Reset password |
| POST | `drivers/{id}/toggle-status` | Aktifkan/nonaktifkan akun |

### Reset password driver

1. Cari driver (nama lengkap / username / `Drv_Id` RCM).
2. Buka **Detail Driver** → tombol **Reset Password**.
3. Sistem menampilkan **banner kredensial satu kali** berisi username + password sementara (`Password123`).
4. Dispatcher **membacakan lewat telepon** ke driver — jangan dikirim lewat chat grup.
5. Banner hilang begitu halaman di-refresh — tidak bisa dilihat ulang, harus generate reset baru kalau lupa mencatat.

### Nonaktifkan / aktifkan akun

`toggleStatus` juga **mencabut `auth_token`** yang sedang aktif — driver otomatis ter-logout dari HP-nya saat dinonaktifkan (lihat chapter [01](01-autentikasi.md)).

## Manajemen Pengguna (`UserManagementController`)

Menu `/driver-hub/users` — untuk akun dispatcher/admin/SPV/pending.

| Method | Path | Aksi |
|---|---|---|
| GET | `users` | Daftar akun staf (dispatcher/admin/SPV/pending) |
| POST | `users/{id}/toggle-status` | Aktifkan/nonaktifkan |
| POST | `users/{id}/change-role` | Ubah role |
| POST | `users/{id}/reset-password` | Reset password |
| DELETE | `users/{id}` | Hapus akun |

Aturan penting:

- **SPV hanya boleh mengubah role ke `driver` atau `dispatcher`** — tidak bisa menaikkan seseorang jadi admin/super_admin (mencegah eskalasi privilese oleh SPV).
- **Penghapusan akun** (`DELETE users/{id}`) hanya diizinkan untuk akun yang **masih `pending` dan tidak aktif** — akun yang pernah aktif tidak bisa dihapus, hanya bisa dinonaktifkan (menjaga jejak audit).
- Akun baru dari halaman registrasi web (chapter [01](01-autentikasi.md)) muncul di sini dengan status `pending` menunggu approval.

## Role yang tersedia

| Role (`usr_rolecode`) | Bisa login web? | Catatan |
|---|---|---|
| `driver` | Tidak (khusus API/Android) | `User::canAccessWeb()` menolak |
| `dispatcher` | Ya | Operasional harian |
| `spv` | Ya | Approval route override, cancel, force-close SPK tertentu, manajemen role terbatas |
| `admin` | Ya | Setara dispatcher + kelola user |
| `super_admin` | Ya | Akses penuh |
| `pending` | Tidak | Akun baru menunggu approval |

## Profil pengguna (`ProfileController`)

`/driver-hub/profile/password` — self-service ganti password untuk akun web yang sedang login. Validasi password lama dilakukan manual karena atribut disimpan sebagai `password_hash` (bukan konvensi default `password` Laravel).
