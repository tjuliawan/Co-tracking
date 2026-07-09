# SPK CO Tracking — Workflow, Risk & Gap Analysis

> Dibuat: 2026-07-03  
> Scope: DriverHub module — alur SPK dari RCM hingga closed, termasuk water tanker.

---

## 1. AKTOR & SISTEM

| Aktor / Sistem | Peran |
|---|---|
| **Dispatcher** | Browse SPK dari RCM, import, set pool/from/dest/driver, pantau real-time |
| **SPV** | Approve/reject route override & pembatalan SPK |
| **Driver** | Scan-open, konfirmasi event lapangan, upload bukti, scan-close |
| **RCM** (`tr_kp_order_DN`) | Sumber master SPK — read-only dari CO Tracking |
| **CO Tracking API** | Backend Laravel — validasi, persistensi, geofence |
| **Android App** | Handheld driver — UI state machine + GPS + kamera |

---

## 2. MAIN WORKFLOW

```
╔══════════════════════════════════════════════════════════════════════════╗
║  FASE 1: PRE-IMPORT (Dispatcher — Web Panel)                            ║
╟──────────────────────────────────────────────────────────────────────────╢
║                                                                          ║
║  RCM (tr_kp_order_DN)                                                    ║
║       │                                                                  ║
║       ▼  GET /dispatcher/trips/rcm/browse                                ║
║  Dispatcher melihat list SPK RCM                                         ║
║  Filter: status_co_tracking = NULL (belum pernah masuk CO Tracking)      ║
║       │                                                                  ║
║       ▼  Klik "Import SPK"                                               ║
║  Form import — auto-detect positional:                                   ║
║    pool  ← route.point1 (apapun tipenya)                                 ║
║    from  ← route.point2                                                  ║
║    dest  ← route.point3+ (pertama yang bukan SPBU/pool/from)             ║
║    driver← kporderdn_Driver_code → mapping rcm_drv_id                   ║
║       │                                                                  ║
║       ▼  POST /dispatcher/trips/rcm/import                               ║
║  ImportSpkFromRcmService:                                                ║
║    ✓ Resolve driver → User                                               ║
║    ✓ Validate pool (GPS wajib ada)                                       ║
║    ✓ Resolve from/dest (no codedesc restriction)                         ║
║    ✓ from ≠ dest guard                                                   ║
║    → INSERT drv_tr_spk_h  (status = 'issued')                           ║
║    → INSERT drv_tr_spk_meta (qr_token, manual_code, pool, expiry)        ║
║    → RCM writeback: status_co_tracking = 0 [fire-and-forget]            ║
║                                                                          ║
╟──────────────────────────────────────────────────────────────────────────╢
║  FASE 2: SCAN OPEN (Driver — di Pool)                                    ║
╟──────────────────────────────────────────────────────────────────────────╢
║                                                                          ║
║  Driver:                                                                 ║
║    - Scan QR (qr_token) ATAU ketik manual_code                           ║
║    → POST /spk/scan-open                                                 ║
║                                                                          ║
║  ScanOpenSpkService:                                                     ║
║    ✓ Lookup meta by qr_token/manual_code                                 ║
║    ✓ Cek belum expired (drv_expires_at)                                  ║
║    ✓ Status == 'issued'                                                  ║
║    ✓ Driver = suggested_driver_id ATAU allow_reassign = true             ║
║    ✓ Geofence 200m dari pool_dest_code                                   ║
║    → UPDATE drv_tr_spk_h: status = 'accepted', drv_date_start = now     ║
║    → UPDATE drv_tr_spk_meta: accepted_at, accept_lat, accept_lng         ║
║    → INSERT drv_tr_spk_event: event = 'scan_open'                        ║
║                                                                          ║
║  Android: load SPK detail → tampilkan state machine step berikutnya      ║
║                                                                          ║
╟──────────────────────────────────────────────────────────────────────────╢
║  FASE 3A: FIELD EVENTS — CABANG A (Tanpa SPBU)                           ║
╟──────────────────────────────────────────────────────────────────────────╢
║                                                                          ║
║  [scan_open]                                                             ║
║       │                                                                  ║
║       │  scanPointIsOrigin = false (pool ≠ from)                        ║
║       ▼                                                                  ║
║  [arrived_pabrik] — 200m dari drv_from_code                             ║
║       │                                                                  ║
║       ▼                                                                  ║
║  [loaded] — 200m dari drv_from_code                                      ║
║    Wajib: surat_jalan_no + foto                                          ║
║    Status → 'in_progress'                                                ║
║       │                                                                  ║
║       ▼                                                                  ║
║  [arrived_depo] — 200m dari drv_dest_code                               ║
║    Prereq: surat_jalan_no + foto sudah ada di event 'loaded'             ║
║       │                                                                  ║
║       ▼                                                                  ║
║  [unloaded] — 200m dari drv_dest_code                                    ║
║    Wajib: tanda_terima_no + foto                                         ║
║       │                                                                  ║
║       ▼                                                                  ║
║  [scan_close] ← FASE 4                                                  ║
║                                                                          ║
╟──────────────────────────────────────────────────────────────────────────╢
║  FASE 3B: FIELD EVENTS — CABANG B (SPBU sebelum tujuan)                 ║
╟──────────────────────────────────────────────────────────────────────────╢
║                                                                          ║
║  ... [loaded]                                                            ║
║       ▼                                                                  ║
║  [arrived_spbu] — 200m dari SPBU di route (isFuelStop=true)             ║
║       ▼                                                                  ║
║  [FILL BBM] — POST /spk/{code}/bbm                                       ║
║    spbu_code harus ada di route.fuelStops                                ║
║    status approval: 'pending' (dispatcher review)                        ║
║       ▼                                                                  ║
║  [left_spbu] — 200m dari SPBU                                            ║
║    Prereq: minimal 1 BBM record submitted                                ║
║       ▼                                                                  ║
║  [arrived_depo] → [unloaded] → [scan_close] ← sama dengan Cabang A     ║
║                                                                          ║
╟──────────────────────────────────────────────────────────────────────────╢
║  FASE 3C: FIELD EVENTS — CABANG C (SPBU setelah tujuan)                 ║
║  → Water Tanker: PABRIK_A → PABRIK_B (dest) → SPBU → PABRIK_A (pool)   ║
╟──────────────────────────────────────────────────────────────────────────╢
║                                                                          ║
║  scan_open                                                               ║
║       │  scanPointIsOrigin = TRUE (pool == from = PABRIK_A)             ║
║       ▼  Skip arrived_pabrik!                                            ║
║  [loaded] — driver sudah di PABRIK_A, langsung muat                     ║
║       ▼                                                                  ║
║  [arrived_depo] — 200m dari drv_dest_code (PABRIK_B)                   ║
║       ▼                                                                  ║
║  [unloaded] + tanda_terima_no + foto                                     ║
║       ▼                                                                  ║
║  [arrived_spbu] — 200m dari SPBU (setelah bongkar)                      ║
║       ▼                                                                  ║
║  [FILL BBM] → [left_spbu]                                                ║
║       ▼                                                                  ║
║  [scan_close] di PABRIK_A (pool)                                         ║
║                                                                          ║
╟──────────────────────────────────────────────────────────────────────────╢
║  FASE 4: SCAN CLOSE (Driver — kembali ke Pool)                           ║
╟──────────────────────────────────────────────────────────────────────────╢
║                                                                          ║
║  Driver scan QR / ketik code di pool                                     ║
║    → POST /spk/{code}/scan-close                                         ║
║                                                                          ║
║  ScanCloseSpkService:                                                    ║
║    ✓ Status == 'in_progress'                                             ║
║    ✓ Last event:                                                         ║
║         Cabang A/B → 'unloaded'                                          ║
║         Cabang C   → 'left_spbu'                                         ║
║         Tanpa dest → 'loaded'                                            ║
║    ✓ Cek tanda_terima + foto di event 'unloaded' (jika hasDest)          ║
║    ✓ Geofence 200m dari pool_dest_code                                   ║
║    → UPDATE drv_tr_spk_h: status = 'closed', drv_date_end = now         ║
║    → UPDATE drv_tr_spk_meta: closed_at, close_lat, close_lng             ║
║    → INSERT drv_tr_spk_event: event = 'scan_close'                       ║
║    → RCM writeback: status_co_tracking = 1 [fire-and-forget]            ║
║                                                                          ║
╟──────────────────────────────────────────────────────────────────────────╢
║  FASE 5: POST-TRIP (Dispatcher / SPV — Web Panel)                        ║
╟──────────────────────────────────────────────────────────────────────────╢
║                                                                          ║
║  Dispatcher:                                                             ║
║    - Lihat detail SPK closed (timeline events, bukti foto)               ║
║    - Review & approve/reject BBM (jika ada)                              ║
║    - Kasir RCM cek status_co_tracking = 1 sebelum proses transaksi       ║
║    ⚠ Laporan ritase BELUM TERSEDIA                                       ║
║                                                                          ║
╚══════════════════════════════════════════════════════════════════════════╝
```

---

## 3. ROUTE OVERRIDE WORKFLOW

```
Dispatcher                    SPV                       Driver (Android)
    │                          │                              │
    ├─[Request override]        │                              │
    │  point_pos, new_code,     │                              │
    │  reason                   │                              │
    │→ drv_override_status      │                              │
    │  = 'pending'              │                              │
    │                          │                              │
    │            ┌─────────────┤                              │
    │            │ SPV lihat    │                              │
    │            │ pending list │                              │
    │            │              │                              │
    │            ├─[Approve]────┤                              │
    │            │  atau         │                              │
    │            ├─[Reject]─────┤                              │
    │                          │                              │
    │                          │            Saat driver buka  │
    │                          │            detail SPK lagi:  │
    │                          │              GET /spk/{code} │
    │                          │                     ▼        │
    │                          │            effectiveRoutePoints()
    │                          │            substitusi titik  │
    │                          │            yang di-override  │
    │                          │                     ▼        │
    │                          │            route.points      │
    │                          │            (sudah berubah)   │
    │                          │                     ▼        │
    │                          │            Peta tampilkan    │
    │                          │            semua titik baru  │
    │                          │            ⚠ Driver TIDAK    │
    │                          │            dapat notifikasi  │
```

---

## 4. STATUS SPK STATE MACHINE

```
                ┌─────────┐
                │ issued  │  ← Setelah import dari RCM
                └────┬────┘
                     │ scan_open (driver, GPS pool)
                     ▼
                ┌──────────┐
                │ accepted │  ← Driver sudah klaim
                └────┬─────┘
                     │ loaded (GPS from, + surat jalan + foto)
                     ▼
               ┌────────────┐
               │ in_progress│  ← Perjalanan aktif
               └────┬───────┘
                    │ scan_close (GPS pool, + validasi prereq)
                    ▼
                ┌────────┐
                │ closed │  ← Selesai ✓
                └────────┘

    Jalur darurat (kapan saja sebelum closed):
        → expired   : drv_expires_at terlewat sebelum scan_open
        → cancelled : SPV approve pembatalan
```

---

## 5. RISK MATRIX

| ID | Risiko | Prob | Impact | Skor | Status |
|---|---|---|---|---|---|
| **R01** | GPS tidak akurat dalam gedung pabrik / area tertutup | 🔴 Tinggi | 🔴 Tinggi | **9** | Mitigasi: server validasi 200m, tapi false-reject tetap mungkin |
| **R02** | Driver tidak tahu SPK baru di-assign (tidak ada push notif) | 🔴 Tinggi | 🟡 Sedang | **6** | ❌ Belum ada FCM/push notification |
| **R03** | Driver tidak tahu route di-override SPV | 🟡 Sedang | 🔴 Tinggi | **6** | ❌ Harus buka detail SPK manual untuk melihat perubahan |
| **R04** | RCM down saat import SPK | 🟡 Sedang | 🔴 Tinggi | **6** | Mitigasi: UI error + retry manual |
| **R05** | Proof upload gagal SETELAH event confirmed | 🟡 Sedang | 🟡 Sedang | **4** | Event sukses tapi foto tidak ada → audit gap saat scan_close |
| **R06** | RCM writeback gagal (status_co_tracking tidak update) | 🟢 Rendah | 🟡 Sedang | **3** | Mitigasi: fire-and-forget + Artisan resync (belum terjadwal) |
| **R07** | SPK expired sebelum driver sempat scan_open | 🟡 Sedang | 🟡 Sedang | **4** | Default TTL 8 jam; tidak ada warning menjelang expired |
| **R08** | Concurrent import SPK yang sama oleh 2 dispatcher | 🟢 Rendah | 🔴 Tinggi | **3** | ✅ Handled: unique constraint + QueryException catch |
| **R09** | Route master data salah urutan titik | 🟡 Sedang | 🔴 Tinggi | **6** | Positional detection: point2=from, point3+=dest. Kalau salah input di master route, from/dest salah |
| **R10** | SPK aktif (in_progress) tapi driver HP mati/hilang | 🟢 Rendah | 🔴 Tinggi | **3** | Perlu dispatcher force-close manual (sudah ada endpoint) |
| **R11** | BBM approval dispatcher terlambat, driver tertahan di SPBU | 🟡 Sedang | 🟡 Sedang | **4** | left_spbu tidak butuh approval; hanya butuh BBM di-submit |
| **R12** | Geofence OS-level delay (5–15 menit) | 🔴 Tinggi | 🟢 Rendah | **3** | Android masih enable swipe; server tetap validasi Haversine |
| **R13** | `ScanCloseSpkService` menggunakan `find(drv_spk_code)` | 🟡 Sedang | 🔴 Tinggi | **6** | **BUG POTENSIAL**: `find()` pakai PK (`id`), bukan `drv_spk_code`. Harus pakai `where()->first()` |
| **R14** | `SpkBbmService::assertSpbuInRoute` tidak pakai effectiveRoutePoints | 🟢 Rendah | 🟡 Sedang | **2** | Jika SPBU di-override ke titik lain, BBM validation pakai route lama |
| **R15** | Android offline (tidak ada sinyal) saat event lapangan | 🟡 Sedang | 🔴 Tinggi | **6** | ❌ Tidak ada offline queue; event gagal hilang |

---

## 6. GAP ANALYSIS

| ID | Gap | Prioritas | Keterangan |
|---|---|---|---|
| **G01** | **Laporan Ritase** belum dibangun | 🔴 Tinggi | Dispatcher tidak bisa lihat summary harian per driver |
| **G02** | **Push notification** (FCM) tidak ada | 🔴 Tinggi | Driver tidak tahu ada SPK baru / override / BBM approved |
| **G03** | **SPBU toggle per rit** belum dibangun | 🟡 Sedang | Dispatcher tidak bisa tentukan rit mana yang singgah SPBU |
| **G04** | **Offline event queue** Android tidak ada | 🟡 Sedang | Driver di area blank-spot tidak bisa kirim event |
| **G05** | **Resync Artisan command** tidak terjadwal | 🟡 Sedang | `driverhub:resync-co-tracking` ada tapi tidak di-schedule |
| **G06** | **Warning expiry SPK** sebelum habis waktu | 🟡 Sedang | Driver tidak tahu SPK mau expired |
| **G07** | **Proof upload retry** tidak ada | 🟡 Sedang | Jika upload foto gagal, tidak ada mekanisme retry selain ulangi event (tapi idempotent) |
| **G08** | **Notifikasi ke driver** saat route override disetujui | 🟡 Sedang | Driver harus buka app manual untuk melihat perubahan |
| **G09** | **Multi-rit summary** per driver per hari tidak ada | 🟡 Sedang | Terkait G01: bagian dari laporan ritase |
| **G10** | **`ScanCloseSpkService` bug**: `find(code)` pakai PK | 🔴 Tinggi | Lihat R13 — harus fix ke `where('drv_spk_code', ...)->first()` |
| **G11** | **BBM validation** tidak pakai effectiveRoutePoints | 🟢 Rendah | Lihat R14 — edge case saat SPBU di-override |
| **G12** | **Kasir RCM SP/query** belum diupdate untuk pakai `status_co_tracking` | 🟡 Sedang | Tanggung jawab tim RCM; panduan sudah ada di plan |

---

## 7. FIX KRITIS YANG HARUS SEGERA DILAKUKAN

### Fix 1 — `ScanCloseSpkService.php` line 58–63 (BUG R13/G10)

```php
// ❌ SALAH — find() pakai primary key (id), bukan drv_spk_code
$spk = Spk::lockForUpdate()->with([...])->find($meta->drv_spk_code);

// ✅ BENAR
$spk = Spk::query()->lockForUpdate()->with([
    'events',
    'route.point1', 'route.point2', 'route.point3',
    'route.point4', 'route.point5', 'route.point6',
    'routeOverrides.newPoint',
])->where('drv_spk_code', $meta->drv_spk_code)->first();
```

### Fix 2 — `SpkBbmService.php` — pakai effectiveRoutePoints (G11)

```php
// ❌ SEKARANG — pakai route template, tidak mempertimbangkan override
$fuelCodes = array_map(fn (Longlat $p) => $p->drv_code_longlat, $spk->route->fuelStops());

// ✅ SEHARUSNYA — pakai effective points (sudah ada override)
$fuelCodes = array_map(
    fn (Longlat $p) => $p->drv_code_longlat,
    array_filter($spk->effectiveRoutePoints(), fn (Longlat $p) => $p->isFuelStop())
);
```

---

## 8. KOMPONEN STATUS CHECKLIST

### Backend (Laravel)

| Komponen | Status | Catatan |
|---|---|---|
| Import SPK dari RCM | ✅ Selesai | Positional detection, no codedesc restriction |
| Scan-open geofence | ✅ Selesai | 200m dari pool |
| Field events (A/B/C) | ✅ Selesai | 3 cabang state machine |
| Proof upload | ✅ Selesai | Photo + signature via multipart |
| SPBU BBM form | ✅ Selesai | Approval workflow |
| Scan-close | ✅ Selesai + **⚠️ Bug R13** | Harus fix `find()` |
| Route override | ✅ Selesai | Dispatcher request → SPV approve |
| Pembatalan SPK | ✅ Selesai | Request → SPV approve |
| GPS tracking batch | ✅ Selesai | Foreground service |
| RCM writeback | ✅ Selesai | Fire-and-forget |
| Laporan Ritase | ❌ Belum | **Prioritas tinggi** |
| SPBU override per rit | ❌ Belum | Rencana |
| Resync cron | ❌ Belum dijadwal | Command ada |

### Android

| Komponen | Status | Catatan |
|---|---|---|
| Auth (login/register) | ✅ Selesai | |
| List SPK + detail | ✅ Selesai | |
| Scan-open (QR + manual) | ✅ Selesai | |
| State machine 3-cabang | ✅ Fixed | Diperbaiki sesi ini |
| `scan_point_is_origin` | ✅ Fixed | Water tanker skip arrived_pabrik |
| `spbu_after_depo` (Branch C) | ✅ Fixed | Parsing + state machine |
| Route points semua tampil di peta | ✅ Fixed | Override visible |
| Label generik (bukan hardcode "depo") | ✅ Fixed | |
| GPS tracking (Foreground Service) | ✅ Selesai | |
| BBM form | ✅ Selesai | |
| Proof upload (foto + barcode scan doc) | ✅ Selesai | |
| Scan-close | ✅ Selesai | |
| Push notification | ❌ Belum | **Gap G02** |
| Offline event queue | ❌ Belum | **Gap G04** |
| Warning expiry | ❌ Belum | Gap G06 |

---

## 9. REKOMENDASI PRIORITAS

### Segera (Minggu Ini)
1. **Fix R13/G10**: `ScanCloseSpkService` — ganti `find()` → `where()->first()`
2. **Fix G11**: `SpkBbmService` — pakai `effectiveRoutePoints()` untuk validasi SPBU
3. **Jadwal resync cron** (G05): tambah `driverhub:resync-co-tracking` ke scheduler

### Jangka Pendek (2 Minggu)
4. **Laporan Ritase** (G01): controller + view + routes
5. **SPBU toggle per rit** (G03): migration + service + import form

### Jangka Menengah (1–2 Bulan)
6. **Push notification FCM** (G02): driver tahu ada SPK baru & override
7. **Offline event queue** (G04): Android menyimpan event lokal lalu sync saat online
8. **Warning expiry SPK** (G06): banner di Android H-1 jam sebelum expired
