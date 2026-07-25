# Dokumentasi Driver_Hub untuk BookStack

Folder ini berisi 15 file Markdown, masing-masing dirancang menjadi **satu Chapter** di BookStack, mendokumentasikan modul `app/Modules/DriverHub` berdasarkan alur bisnis/fitur (bukan struktur kode).

## Cara import ke BookStack

BookStack punya hierarki: **Shelf → Book → Chapter → Page**. Rekomendasi struktur:

1. Buat satu **Book** baru, misalnya **"Driver_Hub / CO-Tracking"**.
2. Untuk tiap file di folder ini, buat satu **Chapter** baru di dalam Book tersebut, judul chapter mengikuti heading `#` di baris pertama file (mis. file `03-siklus-hidup-spk.md` → chapter **"Siklus Hidup SPK (Rute Reguler)"**).
3. Di dalam tiap chapter, buat satu **Page**, lalu di editor page pilih mode **Markdown** dan paste seluruh isi file. BookStack akan merender heading, tabel, dan blok kode Mermaid (```mermaid) secara otomatis kalau plugin/pengaturan Mermaid diaktifkan — kalau tidak, diagram tetap terbaca sebagai kode blok biasa.
4. Kalau ingin memecah satu chapter jadi beberapa page (BookStack mendukung banyak page per chapter), potong file berdasarkan heading `##` — tiap `##` bisa jadi satu page terpisah, dengan heading `#` chapter tetap jadi judul chapter.
5. Urutkan chapter sesuai angka di nama file (00 → 14) supaya alur baca runtut dari arsitektur → alur bisnis → referensi teknis → panduan pengguna.

## Daftar file / chapter

| File | Judul Chapter |
|---|---|
| `00-ringkasan-arsitektur.md` | Ringkasan & Arsitektur Modul |
| `01-autentikasi.md` | Autentikasi |
| `02-alur-import-rcm.md` | Alur Import SPK dari RCM |
| `03-siklus-hidup-spk.md` | Siklus Hidup SPK (Rute Reguler) |
| `04-water-tanker.md` | Sub-alur Water Tanker |
| `05-bbm.md` | Alur BBM (Pengisian Bahan Bakar) |
| `06-force-close-request.md` | Force-Close Request ("Selesai dengan Catatan") |
| `07-override-rute-pembatalan.md` | Override Rute & Pembatalan SPK |
| `08-dashboard-laporan.md` | Dashboard Dispatcher & Laporan |
| `09-master-data.md` | Master Data (Titik Lokasi & Rute) |
| `10-manajemen-driver-user.md` | Manajemen Driver & Pengguna |
| `11-audit-log-background-jobs.md` | Audit Log & Background Jobs |
| `12-referensi-api.md` | Referensi API (Mobile Driver) |
| `13-panduan-pengguna.md` | Panduan Pengguna (Operasional Harian) |
| `14-rilis-apk-in-app-update.md` | Rilis APK Driver (In-App Update) |

## Catatan sumber

Dokumen ini disusun berdasarkan pembacaan langsung kode di `app/Modules/DriverHub/` per 2026-07-13 (branch `develop`, termasuk perubahan yang belum di-commit untuk fitur Force-Close Request dan toggle `drv_wajib_bbm`). Sebagian isi diadaptasi & diperbarui dari dokumentasi teknis lama di folder [`docs/`](../) (`02-architecture.md`, `04-workflow.md`, `WATER-TANKER-SPK-FLOW.md`, `PANDUAN-PENGGUNAAN.md`) — dokumen lama tetap ada dan bisa dijadikan referensi silang, tapi `docs/API.md` khususnya **sudah usang** (mendeskripsikan kontrak endpoint lama `/work-orders` yang tidak lagi dipakai); gunakan `12-referensi-api.md` di sini sebagai acuan API yang akurat.

Saat kode berubah lagi ke depannya, perbarui file di folder ini secara manual, atau minta bantuan re-generate dari kode terbaru.
