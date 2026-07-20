# Alur BBM (Pengisian Bahan Bakar)

Saat rute SPK melewati SPBU, driver mencatat pengisian BBM langsung dari HP, dan dispatcher meninjaunya sebelum driver boleh melanjutkan perjalanan.

## Komponen

| Komponen | Peran |
|---|---|
| `SpkBbm` (model, tabel `drv_tr_spk_bbm`) | Catatan pengisian: jenis BBM, liter, harga/liter, total, KM, status approval |
| `SpkBbmService` | Validasi & simpan submission driver |
| `DispatcherTripController::approveBbm` | Approve/reject dari web panel |
| `SpkEventService` | Mengunci event `left_spbu` sampai ada minimal 1 log BBM |

## Flag `drv_wajib_bbm` (baru)

Setiap SPK (`drv_tr_spk_h.drv_wajib_bbm`, default `0`) punya toggle yang menentukan apakah pengisian BBM **wajib** dilakukan di titik SPBU pada rute:

- `0` — Bisa lewati SPBU tanpa mengisi BBM (geofence & requirement BBM di-*bypass* untuk event terkait SPBU)
- `1` — Wajib isi BBM di titik SPBU

Dispatcher mengubah toggle ini per-SPK lewat:

```
POST /driver-hub/trips/{spk}/toggle-bbm
```

(`DispatcherTripController::toggleWajibBbm`, response JSON atau redirect tergantung request). `SpkEventService` membaca flag ini saat memvalidasi event `arrived_spbu`/`left_spbu` — kalau `drv_wajib_bbm=false`, geofence SPBU dilewati sehingga driver bisa lanjut ke tujuan berikutnya tanpa mampir.

## Alur submit BBM (driver)

```mermaid
sequenceDiagram
    actor Driver
    participant App as Android App
    participant API as Laravel API

    Note over Driver,API: (setelah event 'loaded')
    Driver->>App: Tap "Sampai SPBU"
    App->>API: POST /spk/{code}/event {event: arrived_spbu, lat, lng}

    Driver->>App: Tap "Catat BBM" + isi form
    App->>API: POST /spk/{code}/bbm {spbu_code, jenis_bbm, liter, harga_per_liter, km_meter?}
    API->>API: SpkBbmService — validasi SPBU ada di rute efektif, liter/harga dalam rentang wajar
    API->>API: hitung drv_total = liter × harga_per_liter, drv_approval_status = pending

    Driver->>App: Tap "Tinggalkan SPBU"
    App->>API: POST /spk/{code}/event {event: left_spbu, lat, lng}
    Note over API: Ditolak kalau belum ada minimal 1 log BBM untuk SPBU ini
```

**Field form BBM:**

| Field | Validasi |
|---|---|
| `spbu_code` | Wajib, harus ada di rute efektif SPK |
| `jenis_bbm` | Wajib — `solar`, `pertalite`, `pertamax`, `dex` |
| `liter` | Wajib, > 0, maks 9999.99 |
| `harga_per_liter` | Wajib, > 0, maks 999999.99 |
| `km_meter` | Opsional, integer ≥ 0 |

## Alur approval (dispatcher)

```mermaid
sequenceDiagram
    actor Dispatcher
    participant Web as Web Panel
    participant DB as driverhub DB

    Note over Web: Badge jumlah pending di sidebar (polling /dashboard/bbm-pending-count)
    Dispatcher->>Web: Buka detail SPK → tab BBM Logs
    Dispatcher->>Web: Klik Setujui / Tolak (+ alasan kalau tolak)
    Web->>DB: UPDATE drv_tr_spk_bbm
              SET drv_approval_status = approved|rejected,
                  drv_approved_by = loginname,
                  drv_approved_at = now(),
                  drv_rejection_reason = ? (jika reject)
```

Endpoint: `POST /driver-hub/trips/{spk}/bbm/{bbm}/decide` (`DispatcherTripController::approveBbm`).

> **SLA operasional:** driver menunggu di SPBU sampai dispatcher memutuskan — tombol "Keluar SPBU" di HP baru aktif setelah submission BBM tersimpan (status apa pun; dispatcher masih bisa reject setelahnya, tapi status `pending` sudah cukup untuk mengunlock `left_spbu`). Disarankan dispatcher merespons dalam ≤15 menit agar tidak menahan trip driver terlalu lama.

## Status approval

| Status | Arti |
|---|---|
| `pending` | Baru disubmit driver, menunggu review dispatcher |
| `approved` | Disetujui — dianggap valid untuk laporan biaya BBM |
| `rejected` | Ditolak, `drv_rejection_reason` wajib diisi — driver perlu klarifikasi/submit ulang di luar sistem sesuai SOP internal |

Total biaya BBM per driver/periode direkap di **Laporan Ritase** — lihat chapter [08](08-dashboard-laporan.md).
