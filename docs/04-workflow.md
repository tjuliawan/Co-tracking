# 04 — Workflow

> Semua alur di bawah mengacu pada **implementasi aktual** di codebase saat ini.
> State machine diimplementasikan di `SpkEventService.php` dan `ScanOpenSpkService.php`.

## 1. State Machine SPK

```mermaid
stateDiagram-v2
    [*] --> issued: Dispatcher import dari RCM
    issued --> accepted: Driver scan-open di pool
    accepted --> in_progress: Event 'loaded' pertama
    in_progress --> closed: Driver scan-close di pool
    issued --> expired: expires_at lewat (deteksi saat scan-open)
    issued --> cancelled: Dispatcher batalkan
    closed --> [*]
    expired --> [*]
    cancelled --> [*]
```

Transisi dikontrol oleh:
- `ScanOpenSpkService` → `issued` → `accepted`
- `SpkEventService` (event `loaded`) → `accepted` → `in_progress`
- `ScanCloseSpkService` → `in_progress` → `closed`

---

## 2. Login Driver (API)

```mermaid
sequenceDiagram
    actor Driver
    participant App as Android App
    participant API as Laravel API
    participant RCM as RCM_HGS_DUMMY (read-only)
    participant DB as driverhub DB

    Driver->>App: Buka app, pilih company → branch
    App->>API: GET /api/v1/driver-hub/companies
    API->>RCM: SELECT ms_company
    RCM-->>API: list company
    App->>API: GET /api/v1/driver-hub/branches?company_code=X
    API->>RCM: SELECT ms_cabang WHERE cab_comcode=X
    RCM-->>API: list branch

    Driver->>App: Isi username + password, submit
    App->>API: POST /api/v1/driver-hub/auth/login
    API->>DB: SELECT drv_users WHERE usr_loginname + rec_areacode
    DB-->>API: user row
    API->>API: bcrypt verify + cek rec_status=1 + cek role=driver
    alt Valid
        API->>DB: UPDATE drv_users SET auth_token = random token
        API-->>App: 200 {token, user}
        App->>App: Simpan token di SharedPreferences
    else Invalid
        API-->>App: 422 {errors}
    end
```

---

## 3. Register Driver Baru

```mermaid
sequenceDiagram
    actor Driver
    participant App as Android App
    participant API as Laravel API
    participant RCM as RCM_HGS_DUMMY

    Driver->>App: Isi form (company, branch, nama, username, email, password)
    App->>API: POST /api/v1/driver-hub/auth/register
    API->>RCM: Validasi cab_code EXISTS di ms_cabang
    alt Branch valid
        API->>API: Buat drv_users rec_status=1 (langsung aktif)
        API-->>App: 201 {token, user}
    else Branch tidak valid
        API-->>App: 422 {errors}
    end
```

---

## 4. Import SPK dari RCM (Web Panel)

```mermaid
sequenceDiagram
    actor Dispatcher
    participant Web as Web Panel
    participant API as Laravel (web route)
    participant RCM as RCM_HGS_DUMMY
    participant DB as driverhub DB

    Dispatcher->>Web: GET /driver-hub/trips/rcm (browse order)
    Web->>RCM: SELECT tr_kp_order_DN (status aktif, belum di-import)
    RCM-->>Web: list order + driver + route

    Dispatcher->>Web: Klik Import, isi form (pool, from, dest, driver, expires_at)
    Web->>API: POST /driver-hub/trips/rcm/import
    API->>API: ImportSpkFromRcmService.execute()

    Note over API: Cek duplikat (drv_spk_code sudah ada?)
    API->>DB: SELECT EXISTS drv_tr_spk_h WHERE drv_spk_code = ?
    alt Sudah ada
        API-->>Web: 422 "SPK sudah pernah di-import"
    else Belum ada
        API->>DB: BEGIN TRANSACTION
        API->>DB: INSERT drv_tr_spk_h (status=issued, snapshot RCM)
        API->>DB: INSERT drv_tr_spk_meta (qr_token, manual_code, expires_at, pool)
        API->>DB: INSERT drv_tr_spk_d (items produk)
        API->>DB: COMMIT
        API-->>Web: redirect ke detail SPK
    end
```

> **Catatan race condition**: cek duplikat terjadi di luar transaksi DB. Jika 2 dispatcher submit SPK yang sama secara bersamaan, salah satu akan mendapat SQL unique constraint error (bukan pesan bersih). Lihat analisis lengkap di [05-risks-and-gaps.md §R14](05-risks-and-gaps.md).

---

## 5. Alur Trip Driver (API) — Tanpa SPBU

```mermaid
sequenceDiagram
    actor Driver
    participant App as Android App
    participant API as Laravel API
    participant DB as driverhub DB

    Note over Driver,DB: ── SCAN OPEN di Pool ──
    Driver->>App: Scan QR SPK (atau input manual code 8 char)
    App->>API: POST /spk/scan-open {qr_token|manual_code, lat, lng}
    API->>API: ScanOpenSpkService — validasi geofence 200m pool
    API->>DB: UPDATE drv_tr_spk_h status=accepted, drv_driver_id
    API->>DB: UPDATE drv_tr_spk_meta drv_accepted_at, accept_lat/lng
    API->>DB: INSERT drv_tr_spk_event event=scan_open
    API-->>App: 200 {spk dengan route, items, meta}

    Note over Driver,DB: ── Perjalanan ke Pabrik ──
    Driver->>App: Tap "Sampai Pabrik"
    App->>API: POST /spk/{code}/event {event:arrived_pabrik, lat, lng}
    API->>API: SpkEventService — validasi geofence 200m PABRIK
    API->>DB: INSERT drv_tr_spk_event event=arrived_pabrik

    Note over Driver,DB: ── Loading di Pabrik ──
    Driver->>App: Tap "Selesai Muat" + isi No. Surat Jalan
    App->>API: POST /spk/{code}/event {event:loaded, surat_jalan_no, lat, lng}
    API->>DB: INSERT drv_tr_spk_event event=loaded
    API->>DB: UPDATE drv_tr_spk_h status=in_progress
    App->>API: POST /spk/{code}/event/{id}/proof (foto muat + ttd)

    Note over Driver,DB: ── Perjalanan ke Depo ──
    Driver->>App: Tap "Sampai Depo"
    App->>API: POST /spk/{code}/event {event:arrived_depo, lat, lng}
    API->>API: validasi geofence 200m DEPO
    API->>DB: INSERT drv_tr_spk_event event=arrived_depo

    Note over Driver,DB: ── Unloading di Depo ──
    Driver->>App: Tap "Selesai Bongkar" + isi No. Tanda Terima
    App->>API: POST /spk/{code}/event {event:unloaded, tanda_terima_no, lat, lng}
    API->>DB: INSERT drv_tr_spk_event event=unloaded
    App->>API: POST /spk/{code}/event/{id}/proof (foto bongkar + ttd penerima)

    Note over Driver,DB: ── SCAN CLOSE di Pool ──
    Driver->>App: Tap "Selesai Trip" / Scan QR
    App->>API: POST /spk/{code}/scan-close {lat, lng}
    API->>API: ScanCloseSpkService — validasi geofence 200m pool
    API->>DB: UPDATE drv_tr_spk_h status=closed
    API->>DB: UPDATE drv_tr_spk_meta drv_closed_at, close_lat/lng
    API->>DB: INSERT drv_tr_spk_event event=scan_close
    API-->>App: 200 {spk ringkasan}
```

---

## 6. Alur Trip Driver — Dengan SPBU

Jika route `hasFuelStop() = true`, urutan event berubah setelah `loaded`:

```
scan_open → arrived_pabrik → loaded → arrived_spbu → [isi BBM] → left_spbu → arrived_depo → unloaded → scan_close
```

```mermaid
sequenceDiagram
    actor Driver
    participant App as Android App
    participant API as Laravel API

    Note over Driver,API: (setelah loaded — lihat §5)
    Driver->>App: Tap "Sampai SPBU"
    App->>API: POST /spk/{code}/event {event:arrived_spbu, lat, lng}

    Driver->>App: Tap "Catat BBM" + isi form (jenis, liter, harga/liter, km)
    App->>API: POST /spk/{code}/bbm {jenis_bbm, liter, harga_per_liter, km_meter}
    API->>API: SpkBbmService — cek SPBU di route, cek tidak duplikat
    API->>API: auto-hitung total = liter × harga/liter, status=pending

    Driver->>App: Tap "Tinggalkan SPBU"
    App->>API: POST /spk/{code}/event {event:left_spbu, lat, lng}
    Note over API: Validasi: harus ada minimal 1 BBM log untuk SPBU ini

    Note over Driver,API: (lanjut ke arrived_depo → unloaded → scan_close)
```

---

## 7. GPS Tracking (Foreground Service)

```mermaid
sequenceDiagram
    participant Svc as ForegroundService (Android)
    participant API as Laravel API

    Svc->>Svc: requestLocationUpdates interval=30s (setelah scan_open)
    loop Setiap ~2 menit (batch)
        Svc->>API: POST /spk/{code}/locations [{lat,lng,accuracy,speed,recorded_at}, ...]
        API->>API: INSERT drv_tr_spk_tracking (batch)
    end
    Note over Svc: Stop service setelah scan_close
```

---

## 8. Approval BBM (Web Panel Dispatcher)

```mermaid
sequenceDiagram
    actor Dispatcher
    participant Web as Web Panel
    participant DB as driverhub DB

    Dispatcher->>Web: Lihat detail SPK → tab BBM Logs
    Note over Web: Badge pending count di navbar (polling /dashboard/bbm-pending-count)
    Dispatcher->>Web: Klik Approve / Reject + isi alasan (jika reject)
    Web->>DB: UPDATE drv_tr_spk_bbm
              SET drv_approval_status=approved|rejected,
                  drv_approved_by=loginname,
                  drv_approved_at=now(),
                  drv_rejection_reason=? (jika reject)
```

---

## 9. Sequence Validasi Event (State Machine)

`SpkEventService` menerapkan urutan paksa:

| Event diminta | Harus ada event sebelumnya | Status SPK setelah |
|---------------|---------------------------|-------------------|
| `arrived_pabrik` | `scan_open` | `accepted` |
| `loaded` | `arrived_pabrik` | → `in_progress` |
| `arrived_spbu` | `loaded` | `in_progress` |
| `left_spbu` | `arrived_spbu` + min 1 BBM log | `in_progress` |
| `arrived_depo` | `loaded` (no SPBU) ATAU `left_spbu` (ada SPBU) | `in_progress` |
| `unloaded` | `arrived_depo` | `in_progress` |
| `scan_close` | `unloaded` | → `closed` |

Semua event field/depo divalidasi geofence 200m. Scan open/close divalidasi geofence 200m pool.

---

## 10. Force Close & Reassign (Web Panel)

```mermaid
sequenceDiagram
    actor Dispatcher
    participant Web as Web Panel
    participant DB as driverhub DB

    alt Force Close
        Dispatcher->>Web: POST /trips/{spk}/force-close
        Web->>DB: UPDATE drv_tr_spk_h status=closed, drv_date_end=now
        Web->>DB: INSERT drv_audit_logs action=force_close
    else Reassign Driver
        Dispatcher->>Web: POST /trips/{spk}/reassign {driver_id}
        Note over Web: Hanya boleh saat status=issued atau accepted
        Web->>DB: UPDATE drv_tr_spk_h drv_driver_id=new_driver
        Web->>DB: UPDATE drv_tr_spk_meta drv_suggested_driver_id=new_driver
        Web->>DB: INSERT drv_audit_logs action=reassign
    end
```

---

## 11. Login Dispatcher (Web)

Three-step login: pilih company → pilih branch → isi username/password.
- Validasi: branch harus milik company yang dipilih (dari `RCM_HGS_DUMMY.ms_cabang`)
- Penolakan: akun driver tidak bisa login ke web panel
- `rec_comcode` di-sync dengan nama branch RCM terbaru saat login
