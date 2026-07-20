# Dashboard Dispatcher & Laporan

## Dashboard utama (`DispatcherDashboardController`)

`GET /driver-hub/` — halaman pertama yang dilihat dispatcher setelah login. Menampilkan:

- Jumlah SPK per status (issued/accepted/in_progress/closed) hari berjalan
- Panel trip aktif, dengan "posisi terkini" yang dihitung dari event terakhir tiap SPK
- Jumlah driver sedang bertugas vs bebas
- Panel **"SPK Hari Ini"** dari RCM yang belum di-import (`RcmSpkBrowserService::todayList()`)
- Panel pending: BBM menunggu approval, route override menunggu approval, cancel request menunggu approval

### Sub-halaman & endpoint JSON

| Method | Path | Aksi |
|---|---|---|
| GET | `/driver-hub/dashboard/tracking` | Halaman penuh "Tracking Durasi SPK" — tabel durasi per fase, filter |
| GET | `/driver-hub/dashboard/tracking-data` | JSON untuk panel tracking (dipoll AJAX) |
| GET | `/driver-hub/dashboard/completed` | "SPK Selesai" — daftar closed + ringkasan durasi per fase |
| GET | `/driver-hub/dashboard/export` | Export CSV durasi tracking |
| GET | `/driver-hub/dashboard/bbm-pending-count` | JSON — badge jumlah BBM pending (dipoll sidebar) |
| GET | `/driver-hub/dashboard/window-alerts` | JSON — SPK RCM yang jendela waktunya (`drv_win`) mendekati batas tapi belum di-import |

### Tracking Durasi per Fase

Fase dihitung dinamis dari **pasangan event berurutan** (mis. "Pool → Pabrik", "Pabrik → SPBU", "SPBU → Depo"), bukan label statis — sehingga otomatis menyesuaikan rute reguler maupun water tanker. Berguna untuk:

- Mengidentifikasi truk yang *stuck* di satu fase terlalu lama
- Estimasi kapan trip akan menutup

### Window Alerts

Setiap SPK RCM punya jendela waktu pengiriman (`drv_win`). Panel ini memperingatkan dispatcher kalau ada order yang jendelanya sudah mendekati batas tapi **belum di-import** ke Driver_Hub — mencegah keterlambatan operasional akibat lupa import.

## Laporan Ritase (`RitaseReportController`)

`GET /driver-hub/laporan/ritase` (+ `GET .../export`) — laporan jumlah trip (ritase) dan total biaya BBM, dipecah per driver, dengan rentang tanggal **maksimum 31 hari**.

## Laporan Performa Driver (`DriverPerformanceController`)

`GET /driver-hub/laporan/driver-performance` — rasio SPK closed vs non-cancelled per driver dalam rentang tanggal (maksimum 90 hari), **mengecualikan** SPK water tanker. Dipakai untuk menilai kepatuhan/kedisiplinan driver menyelesaikan trip.

## SPK Selesai (Completed)

`GET /driver-hub/dashboard/completed` — daftar SPK berstatus `closed`, dipaginasi, dengan durasi per fase + ringkasan agregat. Ada tombol export untuk laporan ke manajemen.

## Ringkasan menu laporan

| Menu | Endpoint | Fokus |
|---|---|---|
| Tracking Durasi | `/dashboard/tracking` | SPK aktif — identifikasi trip stuck |
| SPK Selesai | `/dashboard/completed` | SPK closed — audit durasi historis |
| Laporan Ritase | `/laporan/ritase` | Jumlah trip + biaya BBM per driver |
| Performa Driver | `/laporan/driver-performance` | Kepatuhan penyelesaian trip per driver |
| Water Tanker Ritase | `/water-tanker/dashboard` | Ritase vs ambang isi ulang (lihat chapter [04](04-water-tanker.md)) |

Semua laporan bekerja di atas data lokal (`drv_*`), tidak query langsung ke RCM saat generate laporan — snapshot RCM sudah masuk ke `drv_tr_spk_h` saat import (chapter [02](02-alur-import-rcm.md)).
