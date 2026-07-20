# Override Rute & Pembatalan SPK

Dua alur di chapter ini sama-sama butuh **persetujuan berjenjang** (SPV / dispatcher di luar jam kerja) karena mengubah kontrak SPK yang sudah diterbitkan.

## 1. Override Rute

Dipakai saat titik referensi geofence perlu diganti **untuk satu SPK saja**, tanpa mengubah template Master Rute (`drv_ms_route`) yang dipakai SPK lain. Contoh: tujuan bongkar berubah di lapangan, atau koordinat master kurang akurat sehingga geofence terus menolak driver yang sebenarnya sudah sampai.

### Model — `SpkRouteOverride` (tabel `drv_tr_spk_route_override`)

- Merepresentasikan permintaan mengganti **satu titik** (posisi 1–6) di rute SPK tertentu.
- Status: `pending` / `approved` / `rejected`.
- Role approver: `spv`, `dispatcher_offhours`, `dispatcher`.
- Jam kerja: **07:00–20:00**. `isOffHoursNow()` menentukan apakah saat ini di luar jam kerja.
- `needsSpvReview()` — menandai override yang disetujui dispatcher di luar jam kerja untuk ditinjau ulang SPV keesokan harinya.

### Aturan approval

| Kondisi | Siapa boleh approve |
|---|---|
| Dalam jam kerja (07:00–20:00) | **SPV** — approve langsung, final |
| Di luar jam kerja | **Dispatcher** boleh approve sendiri (self-approve darurat), tapi ditandai `drv_spv_review_needed = true` |
| Override yang ditandai off-hours | SPV wajib melakukan **review ulang** (`markSpvReviewed`) meski sudah berjalan |

### Efek setelah approved

`Spk::effectiveRoutePoints()` otomatis mensubstitusi titik asli dengan titik baru dari override yang approved — dipakai oleh **geofence** (`SpkEventService`) maupun **response API** (`SpkResource::presentRoute()`), jadi driver dan dispatcher selalu melihat titik yang sama tanpa perlu membuat SPK baru.

### Endpoint

| Method | Path | Aksi | Dari |
|---|---|---|---|
| POST | `/driver-hub/trips/{spk}/route-override` | Ajukan override | `DispatcherTripController::routeOverrideRequest` |
| POST | `/driver-hub/trips/{spk}/route-override/{override}/approve` | Setujui | `DispatcherTripController::routeOverrideApprove` |
| POST | `/driver-hub/trips/{spk}/route-override/{override}/reject` | Tolak | `DispatcherTripController::routeOverrideReject` |
| GET | `/driver-hub/route-overrides` | Riwayat & antrean approval semua SPK | `RouteOverrideHistoryController::index` |
| POST | `/driver-hub/route-overrides/{id}/approve` | Approve dari halaman riwayat | `RouteOverrideHistoryController::approve` |
| POST | `/driver-hub/route-overrides/{id}/reject` | Reject dari halaman riwayat | `RouteOverrideHistoryController::reject` |
| POST | `/driver-hub/route-overrides/{id}/spv-review` | Tandai sudah di-review SPV | `RouteOverrideHistoryController::markSpvReviewed` |

Halaman `route-overrides` menampilkan dua angka penting di header: **jumlah pending** dan **jumlah butuh SPV review** (dari override yang disetujui saat off-hours).

## 2. Pembatalan SPK (Cancel Request)

Berbeda dari override (mengganti satu titik), pembatalan menghentikan seluruh SPK. Field terkait ada langsung di `Spk`:

- `drv_cancel_status` — konstanta `CANCEL_PENDING` / `CANCEL_APPROVED` / `CANCEL_REJECTED`
- SPK yang pembatalannya disetujui berpindah ke status `cancelled` (lihat state machine di chapter [03](03-siklus-hidup-spk.md))

### Endpoint

| Method | Path | Aksi |
|---|---|---|
| POST | `/driver-hub/trips/{spk}/cancel-request` | Dispatcher ajukan pembatalan (+ alasan) |
| POST | `/driver-hub/trips/{spk}/cancel-approve` | SPV setujui pembatalan |
| POST | `/driver-hub/trips/{spk}/cancel-reject` | SPV tolak pembatalan |

Pola approval-nya sama seperti route override: **gate SPV**, dengan kemungkinan self-approve dispatcher di luar jam kerja untuk kasus darurat.

## 3. Emergency Override — Oper Supir / Oper Armada

Untuk kondisi darurat lapangan (driver sakit mendadak, kendaraan mogok) yang **tidak** melalui alur reassign biasa (yang diblokir begitu SPK `in_progress` — lihat chapter [03](03-siklus-hidup-spk.md)):

| Method | Path | Aksi |
|---|---|---|
| GET | `/driver-hub/trips/search-vehicles` | Cari kendaraan pengganti |
| POST | `/driver-hub/trips/{spk}/oper-supir` | Ganti driver darurat, tanpa batasan status SPK |
| POST | `/driver-hub/trips/{spk}/oper-armada` | Ganti kendaraan darurat |

Kedua aksi ini **tidak dibatasi status SPK** (berbeda dari `reassign` biasa) dan selalu tercatat di audit log dengan action `emergency_reassign_*` — lihat chapter [11](11-audit-log-background-jobs.md). Gunakan jalur ini hanya untuk situasi darurat, bukan pengganti alur reassign normal.

## Kapan pakai yang mana?

| Kebutuhan | Fitur |
|---|---|
| Titik geofence salah / tujuan berubah, SPK tetap jalan | Route Override |
| SPK batal total (belum berangkat atau dibatalkan di tengah jalan) | Cancel Request |
| Driver/kendaraan harus diganti mendadak di lapangan, SPK sudah berjalan | Oper Supir / Oper Armada |
| Driver sudah di pool, tinggal checkpoint yang belum lengkap | [Force-Close Request](06-force-close-request.md) |
