# Driver_Hub — Dokumentasi

> Codename / package legacy: `coatracking`. Branding resmi: **Driver_Hub**.

Sistem manajemen SPK (Surat Perintah Kerja) untuk armada truck. Terdiri dari **Web Panel** untuk dispatcher/admin dan **Mobile API** untuk driver. Fitur utama: import SPK dari RCM, assign driver, tracking posisi real-time via GPS, update status per checkpoint, monitoring dashboard, approval BBM, dan audit log.

## Konvensi penting
- **Nama aplikasi**: Driver_Hub
- **Prefix tabel DB**: semua tabel diawali `drv_` (mis. `drv_users`, `drv_tr_spk_h`)
- **Prefix lama**: docs lama menyebut `drvhub_` — sudah diganti menjadi `drv_` di seluruh codebase

## 🚨 HARD RULE — DB EXISTING

> Project ini berjalan di atas MS SQL Server yang **sudah dipakai produksi** (`driverhub` database, shared dengan `RCM_HGS_DUMMY`).
>
> **DILARANG mengubah apapun** (`ALTER`/`DROP`/`RENAME`/`INSERT`/`UPDATE`/`DELETE`/`CREATE INDEX`/`TRIGGER`/dll) pada objek database yang **TIDAK** ber-prefix `drv_`.
>
> Hanya boleh: **CREATE objek baru ber-prefix `drv_`**, dan **SELECT (read-only)** ke tabel RCM via connection `rcm`.
>
> Detail lengkap + checklist deploy: **[09-database-safety.md](09-database-safety.md)** (wajib baca).

## Stack
- **Web Panel** (Dispatcher/Admin): Laravel 11 Blade — login, monitoring dashboard, import SPK, approval BBM, manajemen driver & master data
- **Mobile API**: Laravel 11 REST API (JSON) — dipakai app Android driver untuk auth, klaim SPK, update event, upload bukti, kirim GPS batch
- **Backend**: Laravel 11 (PHP 8.2+) sebagai **Modular Monolith** — Driver_Hub adalah satu modul terisolasi di dalam Laravel app
- **Database**: Microsoft SQL Server (driver `sqlsrv`) — database `driverhub`, read-only ke `RCM_HGS_DUMMY`
- **Auth API (saat ini)**: Custom Bearer token (`auth_token` di `drv_users`) via middleware `DevTokenAuth` — rencana migrasi ke Laravel Sanctum
- **Auth Web**: Laravel session guard `drvhub_web`
- **Queue**: Database-backed queue (`QUEUE_CONNECTION=database`)

## Dua Koneksi Database
| Alias | Database | Akses |
|-------|----------|-------|
| `sqlsrv` (default) | `driverhub` | Read + Write (hanya tabel `drv_*`) |
| `rcm` | `RCM_HGS_DUMMY` | **Read-only** — company, branch, driver, order |

## Struktur dokumentasi
| File | Isi |
|------|-----|
| [01-rules.md](01-rules.md) | Aturan coding, naming, dan business rules |
| [02-architecture.md](02-architecture.md) | Arsitektur sistem (web panel + API + DB) |
| [03-erd.md](03-erd.md) | Entity Relationship Diagram (MS SQL) |
| [04-workflow.md](04-workflow.md) | Sequence diagram alur kerja utama (SPK flow) |
| [05-risks-and-gaps.md](05-risks-and-gaps.md) | Risiko, gap, asumsi, potensi human error |
| [06-roadmap.md](06-roadmap.md) | Roadmap MVP → v1 → v2 |
| [07-naming-convention.md](07-naming-convention.md) | Naming convention semua layer (Laravel, DB, API, Git) |
| [08-modular-monolith.md](08-modular-monolith.md) | Arsitektur modular monolith, isolasi modul, deploy non-disruptive |
| [09-database-safety.md](09-database-safety.md) | **HARD RULES** — dilarang ubah DB existing. Wajib baca sebelum tulis migration |
| [10-app-design.md](10-app-design.md) | Tujuan aplikasi, panel, fitur, urutan kerja |
| [API.md](API.md) | Referensi endpoint REST API untuk mobile driver |
| [PANDUAN-PENGGUNAAN.md](PANDUAN-PENGGUNAAN.md) | Panduan penggunaan web panel untuk dispatcher |

## Tabel Database (11 tabel, prefix `drv_`)

| Tabel | Isi |
|-------|-----|
| `drv_users` | Akun driver, dispatcher, admin, super_admin, spv |
| `drv_tr_longlat` | Master titik lokasi (POOL / PABRIK / DEPO / SPBU) |
| `drv_ms_route` | Master rute (sequence s/d 6 titik longlat) |
| `drv_tr_spk_h` | Header SPK (work order) |
| `drv_tr_spk_d` | Detail item produk per SPK |
| `drv_tr_spk_meta` | QR token, manual code, pool, accepted/closed timestamp |
| `drv_tr_spk_event` | Event audit trail per SPK (scan_open, loaded, arrived_depo, dst) |
| `drv_tr_spk_proof` | Bukti foto/tanda tangan per event |
| `drv_tr_spk_bbm` | Catatan pengisian BBM + approval dispatcher |
| `drv_tr_spk_tracking` | Batch titik GPS dari Foreground Service Android |
| `drv_audit_logs` | Log aksi dispatcher/admin (create, update, delete) |

## Alur SPK Singkat

```
[Dispatcher] Import dari RCM → SPK issued
   ↓
[Driver Android] Scan QR di pool → accepted
   ↓
[Driver] arrived_pabrik → loaded → [opsional: SPBU] → arrived_depo → unloaded
   ↓
[Driver] Scan close di pool → closed
   ↓
[Dispatcher] Approve/reject BBM, lihat dashboard & export
```

State mesin: `issued` → `accepted` → `in_progress` → `closed` (atau `expired` / `cancelled`)

## Fitur Yang Sudah Berjalan (v0.x)

1. **Auth Driver API**: register (validasi branch RCM), login, logout, update password
2. **Auth Dispatcher Web**: login multi-step (company → branch → user/pass), register dispatcher (pending admin approval)
3. **Import SPK dari RCM**: browse order RCM, import + generate QR + manual code, refresh snapshot
4. **Scan Open/Close**: klaim SPK di pool via QR atau manual code, validasi geofence 200m
5. **Event Checkpoint**: arrived_pabrik, loaded, arrived_spbu, left_spbu, arrived_depo, unloaded, scan_close — dengan validasi state machine & geofence
6. **Upload Bukti**: foto + tanda tangan per event, hash SHA-256
7. **GPS Batch Tracking**: driver kirim array titik GPS (Foreground Service), disimpan ke `drv_tr_spk_tracking`
8. **BBM Workflow**: driver catat isi BBM di SPBU, dispatcher approve/reject
9. **Dashboard Monitoring**: stats real-time, durasi per fase, top-8 SPK terlama, export CSV
10. **Master Data**: CRUD + import/export Excel untuk Longlat dan Route
11. **Manajemen Driver/User**: toggle status, reset password, change role
12. **Audit Log**: semua aksi dispatcher/admin tercatat dengan before/after JSON
13. **Force Close & Reassign**: dispatcher bisa force-close SPK atau reassign driver
14. **Provisioning Driver dari RCM**: buat akun driver dari data RCM atau link akun existing
