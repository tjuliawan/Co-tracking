# Master Data (Titik Lokasi & Rute)

Master data adalah fondasi geofencing dan auto-deteksi rute (chapter [02](02-alur-import-rcm.md) & [04](04-water-tanker.md)) — data ini disiapkan sekali, dipakai berulang setiap import SPK.

## Master Titik (`Longlat`, tabel `drv_tr_longlat`)

Daftar semua tempat fisik (POOL, PABRIK, DEPO, SPBU) beserta koordinat GPS-nya. Dipakai untuk:

- Validasi geofence (radius 200 m) saat driver konfirmasi checkpoint
- Penanda peta di aplikasi driver

Controller: `MasterLonglatController`, menu `/driver-hub/master/longlat`.

| Method | Path | Aksi |
|---|---|---|
| GET | `master/longlat` | Daftar |
| GET | `master/longlat/create` / POST `master/longlat` | Tambah |
| GET | `master/longlat/{id}/edit` / PUT `master/longlat/{id}` | Ubah |
| DELETE | `master/longlat/{id}` | Hapus |
| GET | `master/longlat/template` | Unduh template CSV |
| GET | `master/longlat/export` | Ekspor data existing ke CSV |
| GET/POST | `master/longlat/import` | Form & proses import CSV massal |

Detail penting:

- **Kode** boleh dikosongkan (auto-generate, mis. `POOL001`) atau diisi manual — sistem validasi bahwa prefix kode cocok dengan jenis titik yang dipilih.
- **Jenis** — POOL / PABRIK / DEPO / SPBU (`Longlat::isFuelStop()` mengenali SPBU khusus untuk logika BBM di chapter 05).
- **Latitude & Longitude** adalah field paling kritikal — koordinat yang meleset membuat driver **tidak pernah bisa** menyelesaikan checkpoint di lokasi itu (geofence selalu menolak). Cara mengambil koordinat akurat: buka Google Maps, cari lokasi persis (gerbang utama), klik kanan pada titik untuk menyalin `latitude, longitude`.
- Import/export CSV lewat `MasterImportService` — UPSERT berdasarkan kunci alami, auto-generate kode jika kosong, dedup berdasarkan jenis+nama.

## Master Rute (`Route`, tabel `drv_ms_route`)

Urutan hingga 6 titik (`ms_point_1` … `ms_point_6`, masing-masing merujuk ke `Longlat`) per **kode kendaraan** (`route_vhcl_code`). Rute inilah yang dibaca **posisional** saat auto-deteksi Pool/From/Dest di form import (chapter 02) dan saat resolve geofence tiap event (chapter 03/04).

Controller: `MasterRouteController`, menu `/driver-hub/master/route` — pola CRUD + import/export CSV sama seperti Master Titik.

| Field | Keterangan |
|---|---|
| Kode kendaraan | **Harus sama persis** dengan kode yang muncul di data RCM / pesan error saat import gagal |
| Titik 1–6 | Urutan titik yang dilewati. Pola umum rute reguler: `POOL → PABRIK → SPBU → DEPO → POOL`. SPBU boleh diabaikan jika memang tidak dilewati. Untuk pola water tanker lihat chapter [04](04-water-tanker.md) |

Helper model: `Route::pointsSequence()` (array titik non-null berurutan), `Route::hasFuelStop()`, `Route::fuelStops()`.

## Alur setup rute baru (kasus umum di lapangan)

Muncul saat import SPK gagal dengan pesan "Rute kendaraan belum dikonfigurasi":

1. Pastikan **semua titik** yang akan dilewati sudah ada di Master Titik dengan koordinat terverifikasi.
2. Buat/lengkapi **Master Rute** dengan kode kendaraan yang sama persis dengan yang tercantum di form/pesan error, isi urutan titik 1–6.
3. Kembali ke halaman Import RCM, buka baris SPK yang sama — field akan otomatis terisi.

> **Tip operasional:** lakukan audit Master Rute & Master Titik secara berkala (mis. akhir bulan). Sebelum kontrak rute baru berjalan, minta daftar kode kendaraan baru dari tim RCM dan setup lebih dulu supaya hari pertama operasional tidak terganggu.

## Import/Export CSV (`MasterImportService`)

Berlaku untuk Master Titik maupun Master Rute:

1. Unduh **template** CSV kosong (tombol Template) untuk memastikan urutan kolom benar.
2. Isi data secara massal di Excel/spreadsheet.
3. Upload lewat form **Import** — sistem melakukan UPSERT (baris dengan kunci alami yang sudah ada akan diperbarui, bukan diduplikasi), dan auto-generate kode untuk baris tanpa kode eksplisit.
4. Gunakan **Export** untuk mengunduh data existing sebagai cadangan sebelum melakukan perubahan massal.
