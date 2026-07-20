# Panduan Pengguna (Operasional Harian)

> Chapter ini ditulis untuk **dispatcher** dan **driver** — dua orang yang memakai sistem CO-Tracking / Driver_Hub setiap hari. Tidak perlu paham komputer atau sistemnya, cukup ikuti langkah sesuai peran Anda. (Diadaptasi & diperbarui dari `docs/PANDUAN-PENGGUNAAN.md`, dengan tambahan fitur Force-Close Request dan toggle wajib BBM.)

## 1. Gambaran Umum

> Dispatcher di kantor menerima daftar pengiriman dari sistem RCM, memilih satu, mengecek kelengkapan data (driver, rute, titik tujuan), lalu **menerbitkan SPK**. SPK langsung muncul di HP driver yang ditugaskan begitu driver **scan QR** di pool.
>
> Driver datang ke pool, scan QR untuk memulai trip, menyetir ke pabrik, geser tombol tiap sampai di satu titik, upload foto bukti saat muat/bongkar, dan kembali scan QR di pool untuk menutup trip.
>
> Dispatcher melihat semua langkah itu di dashboard secara real-time, lengkap dengan jam dan jaraknya.

```mermaid
flowchart LR
    A([1. Dispatcher<br/>Buat SPK]) --> B([2. Driver Scan QR<br/>di Pool])
    B --> C([3. Sampai Pabrik<br/>Geser Tombol])
    C --> D([4. Selesai Muat<br/>Foto Surat Jalan])
    D --> E{5. Mampir<br/>SPBU?}
    E -- Ya --> F([6. Isi Form BBM<br/>Tunggu Persetujuan])
    E -- Tidak --> G([7. Sampai Depo<br/>Geser Tombol])
    F --> G
    G --> H([8. Selesai Bongkar<br/>Foto Tanda Terima])
    H --> I([9. Kembali ke Pool<br/>Scan QR Selesai])
```

> **Aturan utama:** sistem akan **menolak** geseran tombol kalau GPS driver lebih dari **200 meter** dari titik yang seharusnya. Geser tombol hanya saat truk benar-benar sudah sampai.

## 2. Istilah yang Sering Dipakai

| Kata | Artinya |
|---|---|
| **SPK** | Surat tugas pengiriman. Satu SPK = satu trip. |
| **Pool** | Tempat parkir truk (markas berangkat & kembali). |
| **Pabrik** | Tempat ambil muatan. |
| **Depo** | Tempat menurunkan muatan (tujuan akhir). |
| **SPBU** | Tempat isi BBM kalau memang dilewati. |
| **Geofence** | Radius 200 m di sekeliling titik target — harus di dalamnya supaya tombol bisa digeser. |
| **Scan QR** | Membuka kamera HP, arahkan ke kode QR yang ditampilkan/dicetak dispatcher. |
| **Bukti** | Foto surat jalan (pabrik) atau tanda terima (depo). |
| **Approve BBM** | Persetujuan dispatcher atas pengisian BBM yang dicatat driver. |
| **Wajib BBM** | Toggle per-SPK — kalau nonaktif, driver boleh lewati SPBU tanpa isi BBM. |
| **Close Request** | Permintaan driver ke dispatcher untuk menutup SPK saat checkpoint belum lengkap di pool. |
| **RCM** | Sistem asal data pengiriman — Driver_Hub menariknya otomatis, dispatcher tidak input ulang. |

## 3. Panduan untuk Driver (HP Android)

### 3.1 Persiapan pertama kali

1. Buka aplikasi, izinkan akses **Lokasi** (saat aplikasi digunakan/selalu), **Kamera**, **Notifikasi**.
2. Pastikan **GPS menyala**, mode Akurasi Tinggi.
3. Login pakai username & password yang dibacakan dispatcher.

### 3.2 Halaman awal

- **SPK Aktif** — tugas yang sudah dimulai (scan QR).
- **Riwayat** — tugas selesai/dibatalkan.

> SPK baru **tidak muncul** sebelum driver scan QR di pool — langsung scan saja begitu dispatcher konfirmasi SPK sudah terbit.

### 3.3 Memulai trip — scan QR di pool

Buka aplikasi → **Scan SPK** → arahkan kamera ke QR. Kalau gagal, biasanya karena: belum di area pool (>200 m), GPS belum dapat sinyal, atau SPK sudah dipakai driver lain.

### 3.4 Membaca halaman detail SPK

- **Peta** — titik biru = posisi Anda, hijau = pabrik, merah = depo, lingkaran = area 200 m.
- **Langkah berikutnya** — instruksi aksi saat ini.
- **Jarak ke target** — jangan geser tombol kalau masih jauh.
- **Banner hijau "✓ Anda di lokasi"** + getar HP — tanda sudah boleh geser.

### 3.5 Langkah-langkah di lapangan

**A. Sampai di Pabrik** — geser "MASUK PABRIK" setelah banner hijau muncul.

**B. Selesai Muat (Keluar Pabrik)** — geser tombol, isi **Nomor Surat Jalan**, jumlah muatan, **foto wajib**, kirim.

**C. Mampir SPBU** (hanya muncul kalau rute lewat SPBU **dan** wajib BBM aktif untuk SPK ini) — geser "MASUK SPBU", isi form (jenis BBM, liter, harga/liter, KM), kirim, **tunggu approval dispatcher**, baru geser "KELUAR SPBU".

**D. Sampai di Depo** — sama seperti pabrik.

**E. Selesai Bongkar (Keluar Depo)** — geser tombol, isi **Nomor Tanda Terima**, jumlah diterima, **foto wajib**, kirim.

**F. Kembali ke Pool — Scan QR Selesai** — tap **Scan QR — SELESAI**. Trip pindah dari Aktif ke Riwayat.

### 3.6 Kalau CO Tracking Belum Selesai saat Sampai Pool (Fitur Baru)

Kadang Anda sudah sampai pool tapi lupa geser satu tombol di lapangan (misalnya lupa "Selesai Bongkar"). Sistem akan menolak scan QR selesai dengan pesan bahwa checkpoint belum lengkap.

1. Aplikasi akan menawarkan tombol **"Minta Approval Dispatcher"**.
2. Tap tombol itu, isi alasan singkat kalau diminta (contoh: "Lupa geser tombol bongkar, tapi barang sudah turun semua").
3. Aplikasi mengirim posisi GPS Anda + checkpoint terakhir yang tercatat ke dispatcher.
4. **Tunggu** — status akan berubah otomatis jadi "Menunggu Approval Dispatcher" di layar SPK Anda.
5. Kalau **disetujui**, SPK otomatis pindah ke Riwayat sebagai selesai.
6. Kalau **ditolak**, akan muncul alasan penolakan dari dispatcher — hubungi dispatcher langsung untuk klarifikasi (biasanya berarti Anda perlu benar-benar menyelesaikan checkpoint yang tertinggal, mis. kembali ke depo untuk memfoto bukti bongkar).

> Fitur ini untuk situasi darurat/lupa — bukan pengganti kebiasaan menggeser tombol tepat waktu di tiap titik. Pakai secukupnya.

### 3.7 Tips praktis

- Selalu lihat angka jarak sebelum menggeser — kalau masih jauh, jangan dipaksa.
- HP getar = sudah di lokasi. Belum getar → GPS belum mengunci.
- Foto bukti harus terbaca jelas, tidak miring, nyalakan flash bila perlu.
- Di dalam gedung/atap baja GPS sering melompat 50–100 m — geser di area gerbang/terbuka.
- Sinyal lemah → pindah ke tempat sinyal stabil sebelum geser/upload.
- Lupa password → telepon dispatcher, jangan coba berkali-kali (akun bisa terkunci sementara).

## 4. Panduan untuk Dispatcher (Web di Komputer)

### 4.1 Login & halaman utama

Buka `/driver-hub/login` → pilih **Company** → **Cabang** → username & password. Dashboard menampilkan jumlah SPK per status, daftar SPK berjalan, dan menu samping (chapter [08](08-dashboard-laporan.md)).

### 4.2 Membuat SPK — Import dari RCM

Lihat alur lengkap & kasus khusus di chapter [02 — Alur Import RCM](02-alur-import-rcm.md). Ringkas: **Import SPK dari RCM** → pilih order → sistem auto-isi Pool/Pabrik/Depo/Driver/item → periksa → **Import SPK**.

Field **"Izinkan ganti driver"** dan tombol **"Provision dari RCM"** hanya relevan kalau driver yang disarankan RCM belum sesuai/belum punya akun.

### 4.3 Toggle Wajib BBM (Fitur Baru)

Di halaman detail SPK, ada saklar **"Wajib Isi BBM di SPBU"**:

- **Aktif** — driver wajib mengisi form BBM di titik SPBU sebelum bisa lanjut.
- **Nonaktif** — driver boleh melewati SPBU tanpa isi BBM (berguna kalau tangki masih cukup atau SPBU di rute sedang tutup).

Gunakan sesuai kebijakan operasional cabang Anda — perubahan toggle langsung memengaruhi validasi di HP driver saat itu juga.

### 4.4 Daftar & Detail SPK

**Daftar SPK** menampilkan semua SPK cabang Anda dengan filter status/cabang/pencarian. **Detail SPK** menunjukkan riwayat event lengkap (jam + jarak dari titik referensi), bukti foto, form BBM (dengan tombol Setujui/Tolak), QR SPK, dan tombol **Refresh dari RCM** (hanya untuk SPK yang belum di-scan).

### 4.5 Menyetujui / Menolak BBM

Buka Detail SPK → tab BBM → periksa jenis/liter/harga/total/KM → **Setujui** atau **Tolak + alasan**. Usahakan merespons dalam ≤15 menit karena driver menunggu di SPBU (chapter [05](05-bbm.md)).

### 4.6 Permintaan Close SPK dari Driver (Fitur Baru)

Menu **Permintaan Close SPK** (badge pending di sidebar) menampilkan daftar driver yang mengajukan force-close karena checkpoint belum lengkap di pool.

1. Buka menu, lihat daftar **Pending**.
2. Untuk tiap baris, periksa: **alasan** dari driver, **checkpoint terakhir** yang tercatat, dan **posisi GPS** saat pengajuan (harus masuk akal — dekat pool).
3. Kalau wajar → **Setujui** → SPK otomatis ditutup, tercatat sebagai event `scan_close` atas nama Anda.
4. Kalau meragukan (mis. checkpoint yang hilang penting — foto bukti bongkar belum ada) → **Tolak + isi alasan** → driver akan melihat alasan penolakan dan perlu melengkapi checkpoint yang kurang.

Detail teknis & aturan lengkap: chapter [06 — Force-Close Request](06-force-close-request.md).

### 4.7 Override Rute & Pembatalan SPK

Kalau titik tujuan berubah di lapangan atau geofence terus menolak driver yang sudah sampai, ajukan **Override Rute** dari detail SPK — akan melalui approval SPV (atau dispatcher sendiri di luar jam kerja 07:00–20:00, dengan review ulang SPV keesokan harinya). Untuk pembatalan SPK total, gunakan **Cancel Request**. Detail: chapter [07](07-override-rute-pembatalan.md).

### 4.8 Tracking real-time & laporan

Menu **Tracking Durasi** menampilkan SPK aktif + durasi per fase — indikator fase terlama membantu mengidentifikasi truk yang *stuck*. Laporan Ritase dan Performa Driver ada di menu **Laporan**. Detail: chapter [08](08-dashboard-laporan.md).

### 4.9 Master Data — setup sekali, pakai selamanya

**Master Titik** (koordinat POOL/PABRIK/DEPO/SPBU) dan **Master Rute** (urutan titik per kode kendaraan) — lihat chapter [09](09-master-data.md) untuk panduan lengkap termasuk cara mengambil koordinat akurat dari Google Maps.

### 4.10 Manajemen Driver — bantu driver lupa login

Menu **Manajemen Driver**: cari driver → **Reset Password** (banner kredensial muncul sekali, bacakan lewat telepon) atau **Nonaktifkan/Aktifkan Akun**. Detail: chapter [10](10-manajemen-driver-user.md).

### 4.11 Panduan Penggunaan (menu Help)

Menu **Panduan Penggunaan** di web panel (`/driver-hub/panduan`) menampilkan panduan operasional untuk staf yang belum sempat baca dokumentasi BookStack ini — bisa dicetak atau diunduh sebagai file markdown.

## 5. Kalau Ada Masalah

### Untuk Driver

| Masalah | Coba ini |
|---|---|
| Tombol geser tidak respon | Cek jarak — masih jauh? Mendekat. Cek sinyal. |
| "Anda XX m dari pabrik" | Di luar 200 m — maju ke gerbang/area terbuka. |
| "GPS tidak akurat" | Keluar ke tempat terbuka, tunggu beberapa detik. |
| Lupa password | Telepon dispatcher, minta direset. |
| CO tracking belum selesai saat scan close | Tap "Minta Approval Dispatcher" (§3.6). |
| Foto bukti gagal upload | Cek sinyal, coba lagi di tempat sinyal lebih kuat. |

### Untuk Dispatcher

| Masalah | Coba ini |
|---|---|
| SPK tidak muncul di HP driver | Pastikan driver sudah scan QR di pool. |
| Form Import error "rute tidak ada" | Lengkapi Master Titik → Master Rute (chapter 09). |
| BBM driver lama tidak di-approve | Buka detail SPK → tinjau BBM → Setujui/Tolak. |
| Ada permintaan Close SPK menumpuk | Buka menu Permintaan Close SPK, proses satu per satu (§4.6). |
| Driver di lapangan posisi GPS aneh | Cek koordinat Master Titik — kemungkinan lat/long meleset. |

## 6. Hubungi Siapa?

| Kalau Anda… | Telepon… |
|---|---|
| Driver lupa password / akun terkunci | Dispatcher cabang Anda |
| Dispatcher butuh tambah/hapus driver, atau naikkan role | Admin / Super Admin |
| Aplikasi error/crash/tidak bisa dibuka | IT |
| Ada laporan koordinat titik salah | Dispatcher (koreksi di Master Titik) |

> Selalu **telepon** untuk hal urgent — jangan andalkan chat.

## Lampiran — Checklist Harian

**Driver, sebelum berangkat:** HP terisi penuh · GPS aktif mode akurasi tinggi · sinyal data aktif · login berhasil · sudah konfirmasi SPK hari ini ke dispatcher.

**Driver, di tiap titik:** sudah masuk area target · banner hijau + getar muncul · geser tombol sesuai instruksi · isi form bukti lengkap dengan foto jelas · tunggu konfirmasi sukses sebelum jalan lagi.

**Dispatcher, pagi hari:** login web · cek dashboard untuk SPK kemarin yang belum tutup · import semua DN hari ini dari RCM · verifikasi driver/rute/titik tiap SPK · cetak/siapkan QR.

**Dispatcher, sepanjang hari:** cek Tracking Durasi tiap jam · proses BBM & Close Request pending · follow up SPK yang stuck (>2 jam di satu fase).

**Dispatcher, akhir shift:** pastikan semua SPK sudah Selesai atau tercatat alasannya · cek BBM & Close Request yang masih menggantung · logout.
