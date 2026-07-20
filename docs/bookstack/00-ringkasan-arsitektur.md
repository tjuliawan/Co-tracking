# Ringkasan & Arsitektur Modul

> Chapter ini adalah pintu masuk dokumentasi **Driver_Hub** (nama kode lama: `coatracking`), modul manajemen SPK (Surat Perintah Kerja) untuk armada truck & water tanker. Modul ini berjalan **di dalam** aplikasi Laravel yang sama dengan sistem existing (ERP/RCM), sebagai satu *modular monolith*.

## Apa yang dilakukan sistem ini

Driver_Hub menghubungkan dua sisi:

- **Web Panel** — dipakai dispatcher/admin/SPV di kantor untuk mengimpor SPK dari RCM, memantau posisi driver secara real-time, menyetujui pengisian BBM, menyetujui override rute/pembatalan/force-close, dan melihat laporan.
- **Mobile API** — dipakai aplikasi Android driver untuk login, mengklaim SPK (scan QR di pool), melaporkan checkpoint perjalanan (sampai pabrik, selesai muat, isi BBM, sampai depo, selesai bongkar), mengunggah bukti foto/tanda tangan, dan mengirim titik GPS.

Fitur inti:

1. Import SPK dari RCM (bukan input manual)
2. Klaim SPK di pool via scan QR / kode manual
3. Checkpoint lapangan dengan validasi geofence (radius 200 m dari titik referensi)
4. Upload bukti foto & tanda tangan per checkpoint
5. Tracking GPS batch dari HP driver
6. Alur pengisian BBM dengan approval dispatcher
7. **Force-close request** — driver minta bantuan dispatcher menutup SPK saat CO tracking belum lengkap di pool
8. Override rute & pembatalan SPK dengan approval SPV
9. Dashboard monitoring real-time, laporan ritase, performa driver
10. Master data titik lokasi & rute (CRUD + import/export CSV)
11. Manajemen driver & pengguna (dispatcher/admin/SPV)
12. Audit log semua aksi dispatcher/admin
13. Sub-alur khusus **Water Tanker** (rute PABRIK → PABRIK, tanpa POOL/DEPO konvensional)

## Aturan emas arsitektur

> Project ini berjalan di atas MS SQL Server yang **sudah dipakai produksi** (database `driverhub`, berbagi server dengan `RCM_HGS_DUMMY`).

- Modul `DriverHub` **hanya** boleh menulis ke tabel ber-prefix `drv_`
- Baca data RCM (`RCM_HGS_DUMMY`) melalui koneksi terpisah bernama `rcm` — **read-only**, tidak pernah INSERT/UPDATE/DELETE ke sana kecuali writeback satu kolom spesifik (`status_co_tracking`) yang memang menjadi kontrak integrasi
- Modul existing (ERP/WMS lama) tidak mengakses tabel `drv_*` secara langsung

```
Web Browser (Dispatcher)        Android App (Driver)
        │ session cookie                │ HTTPS + Bearer token
        ▼                                ▼
   Web Controllers                  API Controllers
   /driver-hub/*                    /api/v1/driver-hub/*
        │                                │
        └──────────► Services ◄──────────┘
                         │
                         ▼
                   Models (drv_*)
                         │
              ┌──────────┴──────────┐
              ▼                     ▼
     driverhub DB (R/W)     RCM_HGS_DUMMY (read-only,
     tabel drv_*            koneksi alias `rcm`)
```

## Dua entry point

| Entry Point | Prefix URL | Auth | Pengguna |
|---|---|---|---|
| **Web Panel** | `/driver-hub/*` | Session guard `drvhub_web` | Dispatcher, Admin, Super Admin, SPV |
| **REST API** | `/api/v1/driver-hub/*` | Bearer token (middleware `drvhub.dev-auth`, alias untuk `DevTokenAuth`) | Driver (Android app) |

Auth API saat ini pakai token custom (kolom `auth_token` di `drv_users`), bukan Laravel Sanctum — lihat chapter [01 — Autentikasi](01-autentikasi.md) untuk detail dan rencana migrasi.

## Struktur folder modul

```
app/Modules/DriverHub/
├── Config/driver_hub.php            ← feature flag, TTL SPK, toggle geofence
├── Console/                         ← Artisan commands (lihat chapter 11)
├── Database/Migrations/             ← semua migration drv_*
├── Http/
│   ├── Controllers/Api/V1/          ← AuthController, LookupController, SpkController
│   └── Controllers/Web/             ← 15 controller (dashboard, trips, master, driver, user, laporan, audit, close-request, dst.)
├── Models/                          ← 13 model Eloquent
├── Providers/DriverHubServiceProvider.php
├── Resources/views/                 ← Blade templates dispatcher panel
├── Routes/api.php                   ← prefix /api/v1/driver-hub
├── Routes/web.php                   ← prefix /driver-hub
└── Services/                        ← use-case layer (lihat tiap chapter alur)
```

## Tabel database (prefix `drv_`)

| Tabel | Model | Isi |
|---|---|---|
| `drv_users` | User | Akun driver, dispatcher, admin, SPV, super_admin |
| `drv_tr_longlat` | Longlat | Master titik lokasi (POOL / PABRIK / DEPO / SPBU) |
| `drv_ms_route` | Route | Master rute — urutan s/d 6 titik longlat per kode kendaraan |
| `drv_tr_spk_h` | Spk | Header SPK (work order) — snapshot data RCM + status trip |
| `drv_tr_spk_d` | SpkItem | Detail item produk per SPK |
| `drv_tr_spk_meta` | SpkMeta | QR token, kode manual, pool, timestamp accept/close |
| `drv_tr_spk_event` | SpkEvent | Log checkpoint lapangan (scan_open, loaded, arrived_depo, dst.) |
| `drv_tr_spk_proof` | SpkProof | Bukti foto/tanda tangan per event, hash SHA-256 |
| `drv_tr_spk_bbm` | SpkBbm | Catatan pengisian BBM + status approval dispatcher |
| `drv_tr_spk_tracking` | SpkTracking | Titik GPS batch dari Foreground Service Android |
| `drv_tr_spk_route_override` | SpkRouteOverride | Pengajuan ganti titik rute per-SPK + approval SPV |
| `drv_tr_spk_close_request` | SpkCloseRequest | **(baru)** Permintaan force-close dari driver |
| `drv_audit_logs` | AuditLog | Log aksi dispatcher/admin (before/after JSON) |

## Alur SPK singkat (ringkasan seluruh chapter)

```
[Dispatcher] Import dari RCM ────────────► SPK issued
      │                                        (chapter 02)
      ▼
[Driver] Scan QR di pool ───────────────► accepted
      │                                        (chapter 03)
      ▼
[Driver] arrived_pabrik → loaded → [SPBU opsional] → arrived_depo → unloaded
      │                                        (chapter 03, 04 water tanker, 05 BBM)
      ▼
[Driver] Scan close di pool ────────────► closed
      │        (kalau CO tracking belum lengkap → chapter 06 Force-Close Request)
      ▼
[Dispatcher] Approve/reject BBM, review dashboard & laporan (chapter 05, 08)
```

State mesin SPK: `issued → accepted → in_progress → closed`, dengan cabang samping `expired` dan `cancelled` (lihat chapter 07 untuk pembatalan).

## Konfigurasi kunci

```env
DRIVER_HUB_ENABLED=true
DRIVERHUB_ENFORCE_GEOFENCE=true
```

- `DriverHubServiceProvider` melewati registrasi route & view kalau `DRIVER_HUB_ENABLED=false` — modul existing tetap berjalan normal walau Driver_Hub dimatikan.
- Radius geofence default 200 m, bisa dimatikan untuk testing lewat `driver_hub.enforce_geofence`.

## Daftar chapter

| # | Chapter | Isi |
|---|---|---|
| 00 | Ringkasan & Arsitektur (chapter ini) | Gambaran umum, struktur modul, aturan database |
| 01 | [Autentikasi](01-autentikasi.md) | Login web dispatcher & login API driver |
| 02 | [Alur Import SPK dari RCM](02-alur-import-rcm.md) | Browse RCM, import, provisioning driver |
| 03 | [Siklus Hidup SPK](03-siklus-hidup-spk.md) | Scan-open → checkpoint lapangan → scan-close (rute reguler) |
| 04 | [Sub-alur Water Tanker](04-water-tanker.md) | Rute PABRIK→PABRIK, deteksi posisi otomatis |
| 05 | [Alur BBM](05-bbm.md) | Submit & approval pengisian bahan bakar |
| 06 | [Force-Close Request](06-force-close-request.md) | Fitur baru — driver minta bantuan tutup SPK |
| 07 | [Override Rute & Pembatalan SPK](07-override-rute-pembatalan.md) | Approval SPV / dispatcher off-hours |
| 08 | [Dashboard Dispatcher & Laporan](08-dashboard-laporan.md) | Monitoring real-time, ritase, performa driver |
| 09 | [Master Data](09-master-data.md) | Titik lokasi & rute |
| 10 | [Manajemen Driver & Pengguna](10-manajemen-driver-user.md) | Akun driver, dispatcher, role |
| 11 | [Audit Log & Background Jobs](11-audit-log-background-jobs.md) | Jejak aksi + scheduler |
| 12 | [Referensi API](12-referensi-api.md) | Endpoint REST lengkap untuk Android |
| 13 | [Panduan Pengguna](13-panduan-pengguna.md) | Panduan operasional harian (non-teknis) |
