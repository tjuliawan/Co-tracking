# 02 — Arsitektur

> Backend pakai **Modular Monolith** — Driver_Hub adalah satu modul di dalam Laravel app yang share DB dengan modul/aplikasi lain. Detail isolasi modul: lihat [08-modular-monolith.md](08-modular-monolith.md).

## High-level

```mermaid
flowchart LR
    subgraph Web["Web Browser (Dispatcher / Admin)"]
        WB[Blade Templates\nBootstrap / HTMX AJAX]
    end

    subgraph Android["Android App (Driver)"]
        UI[Activities / Fragments]
        GPS[FusedLocationProvider\nForeground Service]
    end

    subgraph Mono["Laravel 11 (Modular Monolith)"]
        direction TB
        subgraph Core["Core / Existing Modules"]
            EX[ERP / WMS / dll\n(tabel tanpa prefix)]
        end
        subgraph DH["Module: DriverHub"]
            WEBCTRL[Web Controllers\n/driver-hub/*]
            APICTRL[API Controllers\n/api/v1/driver-hub/*]
            SVC[Services / Use Cases]
            MDL[Models drv_*]
        end
    end

    subgraph DB["MS SQL Server"]
        T1[(driverhub\ndrv_* tables)]
        T2[(RCM_HGS_DUMMY\nread-only)]
    end

    WB -->|Session Cookie| WEBCTRL
    UI -->|HTTPS + Bearer Token| APICTRL
    GPS -->|Batch GPS POST| APICTRL
    WEBCTRL --> SVC
    APICTRL --> SVC
    SVC --> MDL
    MDL --> T1
    SVC -->|read-only| T2
    Core --> T1
```

**Aturan emas**:
- Modul `DriverHub` hanya menulis ke tabel `drv_*`
- Baca `RCM_HGS_DUMMY` via connection alias `rcm` — READ ONLY
- Modul existing tidak boleh akses tabel `drv_*` langsung

## Dua Entry Point

| Entry Point | Path | Auth | Pengguna |
|-------------|------|------|----------|
| **Web Panel** | `/driver-hub/*` | Session guard `drvhub_web` | Dispatcher, Admin, Super Admin, SPV |
| **REST API** | `/api/v1/driver-hub/*` | Bearer token (`DevTokenAuth`) | Driver (Android app) |

## Layer Backend — Struktur Modul

```
app/Modules/DriverHub/
├── Config/
│   └── driver_hub.php              ← feature flag, TTL SPK, geofence toggle
├── Console/
│   └── SmokeSpkCommand.php         ← php artisan drvhub:smoke-spk
├── Database/
│   ├── Migrations/                 ← semua file migration drv_*
│   └── Seeders/
│       ├── DriverHubDemoSeeder.php
│       └── DriverHubMasterSeeder.php
├── Http/
│   ├── Controllers/
│   │   ├── Api/V1/
│   │   │   ├── AuthController.php
│   │   │   ├── LookupController.php
│   │   │   └── SpkController.php
│   │   └── Web/
│   │       ├── AuthController.php
│   │       ├── DispatcherDashboardController.php
│   │       ├── DispatcherTripController.php
│   │       ├── MasterLonglatController.php
│   │       ├── MasterRouteController.php
│   │       ├── DriverManagementController.php
│   │       ├── UserManagementController.php
│   │       ├── AuditLogController.php
│   │       └── ProfileController.php
│   ├── Middleware/
│   │   ├── DevTokenAuth.php        ← Bearer token auth (sementara, rencana → Sanctum)
│   │   └── EnsureWebUser.php       ← Guard web panel
│   ├── Requests/                   ← FormRequest validasi
│   └── Resources/
│       └── SpkResource.php         ← JSON response format untuk API
├── Models/
│   ├── User.php                    ← drv_users
│   ├── Spk.php                     ← drv_tr_spk_h
│   ├── SpkItem.php                 ← drv_tr_spk_d
│   ├── SpkMeta.php                 ← drv_tr_spk_meta
│   ├── SpkEvent.php                ← drv_tr_spk_event
│   ├── SpkProof.php                ← drv_tr_spk_proof
│   ├── SpkBbm.php                  ← drv_tr_spk_bbm
│   ├── SpkTracking.php             ← drv_tr_spk_tracking
│   ├── Longlat.php                 ← drv_tr_longlat
│   ├── Route.php                   ← drv_ms_route
│   └── AuditLog.php                ← drv_audit_logs
├── Providers/
│   └── DriverHubServiceProvider.php
├── Routes/
│   ├── api.php                     ← prefix /api/v1/driver-hub
│   └── web.php                     ← prefix /driver-hub
├── Resources/views/                ← Blade templates
└── Services/
    ├── ImportSpkFromRcmService.php
    ├── ScanOpenSpkService.php
    ├── ScanCloseSpkService.php
    ├── SpkEventService.php
    ├── SpkBbmService.php
    ├── StoreSpkProofService.php
    ├── DriverProvisioningService.php
    ├── RcmSpkBrowserService.php
    ├── MasterImportService.php
    └── MasterDataService.php
```

## Endpoint API (Mobile Driver)

Semua di bawah prefix `/api/v1/driver-hub/`. Auth via `Authorization: Bearer <token>`.

| Method | Path | Auth | Deskripsi |
|--------|------|------|-----------|
| GET | `/companies` | public | List company (dropdown login) |
| GET | `/branches?company_code=` | public | List branch per company |
| POST | `/auth/register` | public | Daftar driver baru |
| POST | `/auth/login` | public | Login → Bearer token |
| POST | `/auth/logout` | bearer | Logout, hapus token |
| GET | `/auth/me` | bearer | Info driver saat ini |
| POST | `/auth/update-password` | bearer | Ganti password |
| GET | `/spk` | bearer | List SPK driver (issued/accepted/in_progress) |
| GET | `/spk/{code}` | bearer | Detail SPK |
| POST | `/spk/scan-open` | bearer | Klaim SPK di pool (QR atau manual code) |
| POST | `/spk/{code}/scan-close` | bearer | Selesaikan SPK di pool |
| POST | `/spk/{code}/event` | bearer | Catat event (arrived/loaded/unloaded/dst) |
| POST | `/spk/{code}/event/{id}/proof` | bearer | Upload foto/tanda tangan |
| POST | `/spk/{code}/bbm` | bearer | Catat isi BBM di SPBU |
| POST | `/spk/{code}/locations` | bearer | Batch GPS tracking upload |

## Endpoint Web Panel (Dispatcher/Admin)

Base prefix `/driver-hub/`, auth via session cookie.

| Kelompok | Path | Deskripsi |
|----------|------|-----------|
| Dashboard | `GET /` | Stats real-time |
| Dashboard | `GET /dashboard/tracking` | Durasi per fase semua SPK |
| Dashboard | `GET /dashboard/completed` | SPK selesai |
| Dashboard | `GET /dashboard/export` | Export CSV |
| SPK | `GET /trips` | Daftar SPK |
| SPK | `GET /trips/{spk}` | Detail SPK |
| SPK | `POST /trips/{spk}/force-close` | Force close darurat |
| SPK | `POST /trips/{spk}/reassign` | Ganti driver |
| SPK | `POST /trips/{spk}/bbm/{id}/decide` | Approve/reject BBM |
| RCM Import | `GET /trips/rcm` | Browse order RCM |
| RCM Import | `POST /trips/rcm/import` | Import SPK dari RCM |
| Master | `GET /master/longlat` | CRUD lokasi (POOL/PABRIK/DEPO/SPBU) |
| Master | `GET /master/route` | CRUD rute |
| Driver | `GET /drivers` | Daftar driver |
| Driver | `POST /drivers/provision-from-rcm` | Buat akun driver dari RCM |
| User | `GET /users` | Manajemen dispatcher/admin |
| Audit | `GET /audit-logs` | Log aksi semua user |

## Auth — Saat Ini vs Rencana

| Layer | Saat ini | Rencana |
|-------|----------|---------|
| API Mobile | `DevTokenAuth` — kolom `auth_token` di `drv_users` | Laravel Sanctum (`personal_access_tokens`) |
| Web Panel | Session guard `drvhub_web` | Tetap session (tidak berubah) |

Config flag: `driver_hub.api_auth_enabled = false` (dev mode) → middleware `DevTokenAuth` masih aktif.

## Konfigurasi DB Laravel

```php
// config/database.php — JANGAN ubah connection existing
'sqlsrv' => [
    'driver'   => 'sqlsrv',
    'host'     => env('DB_HOST'),
    'port'     => env('DB_PORT', 1433),
    'database' => env('DB_DATABASE'),   // = driverhub
    'prefix'   => '',                   // ← TETAP KOSONG
    ...
],
'rcm' => [
    'driver'   => 'sqlsrv',
    'host'     => env('RCM_DB_HOST'),
    'database' => env('RCM_DB_DATABASE'),  // = RCM_HGS_DUMMY
    'username' => env('RCM_DB_USERNAME'),
    // READ-ONLY access
],
```

Prefix `drv_` ditulis **eksplisit** di tiap migration & model. Extension PHP wajib: `pdo_sqlsrv` + `sqlsrv`.

## Feature Flag

```env
DRIVER_HUB_ENABLED=true
DRIVERHUB_ENFORCE_GEOFENCE=true
```

`DriverHubServiceProvider` skip registrasi route & view jika flag `DRIVER_HUB_ENABLED=false` → modul existing tetap jalan walau Driver_Hub dimatikan.
