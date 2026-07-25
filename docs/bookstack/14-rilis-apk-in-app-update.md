# Rilis APK Driver (In-App Update)

> **Status:** fitur produksi — DB, API, halaman dispatcher, dan alur Android (cek → download → install) sudah lengkap dan sudah diverifikasi lewat testing backend + unit test parsing JSON. Belum pernah dipakai untuk rilis APK sungguhan (tabel `drv_app_versions` masih kosong per 2026-07-24) — chapter ini juga berfungsi sebagai panduan langkah pertama.
>
> **Perubahan desain (2026-07-24):** desain awal upload file APK langsung lewat form web (multipart) — ternyata gagal di server ini dengan error **"The POST data is too large"** karena `upload_max_filesize`/`post_max_size` PHP di server jauh lebih kecil (2MB/8MB) dari ukuran APK asli. Diganti jadi field **Download URL**: admin host file APK-nya sendiri di tempat lain (statis di server sendiri lewat FTP, cloud storage, dsb), form web cuma menyimpan link-nya — sama seperti pendekatan yang sudah terbukti jalan di project sebelumnya. Migration `2026_07_24_090000_apk_path_to_download_url_app_versions` me-rename `drv_apk_path` → `drv_download_url`.
>
> **Domain produksi:** `https://cotracking.tirtagroup.co.id` — sudah di-hardcode sebagai `API_BASE_URL` untuk build `release` Android (lihat [Konfigurasi sisi APK](#konfigurasi-sisi-apk-android)).
>
> **Bug infra yang sempat ketemu & sudah diperbaiki (2026-07-24):** `public/storage` di server ini ternyata bukan symlink hidup ke `storage/app/public`, melainkan folder statis hasil copy sekali waktu — file baru yang ditaruh di `storage/app/public/` (termasuk APK rilis) tidak akan pernah muncul di URL publik sampai symlink-nya diperbaiki (`php artisan storage:link` setelah folder lama dihapus). Sudah diverifikasi live-sync sekarang.

## Latar belakang masalah

APK driver didistribusikan **sideload** (di luar Play Store), jadi tidak ada mekanisme Google Play In-App Update. Sebelum fitur ini ada, setiap kali ada perbaikan bug atau backend berubah, driver harus **uninstall lalu install ulang APK secara manual** — merepotkan tim IT (harus kirim file APK satu-satu ke tiap driver) dan berisiko driver lupa/menunda update sampai bug lama masih dipakai di lapangan.

Fitur ini membangun mekanisme update sendiri di atas backend Driver_Hub: dispatcher/admin upload APK baru + catatan rilis lewat panel web, Android mengecek versi terbaru setiap kali dibuka (splash screen), lalu **download dan install APK baru langsung di dalam aplikasi** — tanpa uninstall, asal APK ditandatangani dengan keystore yang sama (lihat [Catatan penting soal signing](#catatan-penting-soal-signing-apk)).

## Model data

### Tabel `drv_app_versions` (model `AppVersion`)

Append-only — tidak pernah diedit, hanya ditambah (rilis baru) atau dihapus (`destroy`).

| Kolom | Tipe | Keterangan |
|---|---|---|
| `drv_version_code` | unsignedInteger, **unique** | Harus sama persis dengan `versionCode` di `Coatracking/app/build.gradle.kts`, dan **lebih besar** dari rilis sebelumnya — ini yang dibandingkan Android untuk tahu ada versi baru |
| `drv_version_name` | varchar(20) | Nama versi yang ditampilkan ke driver, mis. `1.2.0` — bebas format, tidak divalidasi terhadap `versionName` |
| `drv_download_url` | varchar(500) | **URL lengkap** tempat file APK di-host — bukan file yang diupload/disimpan oleh aplikasi ini (lihat catatan perubahan desain di atas). Divalidasi harus URL valid dan berakhiran `.apk` |
| `drv_release_notes` | text, nullable | **Ini field pengumuman/changelog** — ditampilkan apa adanya ke driver di dialog update Android. Isi dengan bahasa yang dimengerti driver (bukan istilah teknis), mis. "Perbaikan bug scanner kamera saat scan SPK, tambah info cuaca di halaman utama." |
| `drv_force_update` | boolean, default false | Kalau `true`, driver **tidak bisa lanjut pakai app** sampai update dipasang (dialog tidak bisa ditutup/di-skip, tombol back diblokir) |
| `rec_usercreated` | varchar(60) | Admin yang upload |
| `rec_datecreated` | datetime | Auto `CURRENT_TIMESTAMP` |

Migration: `2026_07_13_120000_create_drv_app_versions_table.php` (buat tabel, kolom awalnya bernama `drv_apk_path`), lalu `2026_07_24_090000_apk_path_to_download_url_app_versions.php` (rename ke `drv_download_url` + lebarin ke 500 char).

Model `AppVersion` (`app/Modules/DriverHub/Models/AppVersion.php`):
- `AppVersion::latest()` → row dengan `drv_version_code` tertinggi (dipakai endpoint API)
- `$version->apkUrl()` → langsung `return $this->drv_download_url` (dulu lewat `Storage::disk('public')->url(...)` waktu masih upload file, sekarang tidak perlu lagi)
- Cast `'drv_version_code' => 'integer'` **penting** — tanpa ini, driver SQL Server mengembalikan kolom sebagai string PHP, membuat response API mengirim `"version_code":"3"` (berkutip) alih-alih `3`. Bug ini sempat ada dan sudah diperbaiki; walau Moshi di sisi Android ternyata cukup toleran terhadap angka berkutip (diverifikasi lewat unit test), cast ini tetap dipertahankan supaya tipe data konsisten dengan makna kolomnya.

## Alur end-to-end

```mermaid
sequenceDiagram
    actor Admin as Admin/Super Admin
    participant Host as Hosting APK (server sendiri/cloud storage)
    participant Web as Web Panel
    actor Driver
    participant App as Android App (Splash)
    participant API as Laravel API

    Admin->>Host: Upload file APK (FTP/cloud storage) — DI LUAR aplikasi ini
    Host-->>Admin: Link download langsung ke .apk
    Admin->>Web: Buka "Rilis APK Driver", isi\n(version_code, version_name, download_url, release_notes, force_update?)
    Web->>Web: Validasi (version_code unik, url valid & berakhiran .apk)
    Web->>Web: Simpan row drv_app_versions

    Driver->>App: Buka aplikasi (splash screen)
    App->>API: GET /app-version (paralel dgn animasi splash, tidak nambah waktu tunggu)
    API-->>App: version_code, version_name, apk_url, release_notes, force_update

    alt version_code server > BuildConfig.VERSION_CODE terpasang
        App->>App: Tampilkan dialog "Update Tersedia" + release_notes
        Driver->>App: Tap "Update Sekarang"
        App->>API: Download APK (DownloadManager) dari apk_url
        App->>App: Trigger dialog instal sistem Android (FileProvider)
        Driver->>App: Konfirmasi instal → APK ter-update IN-PLACE (data & sesi login TIDAK hilang)
    else tidak ada update / cek gagal (offline dll)
        App->>App: Lanjut ke Login/MainActivity seperti biasa (fail-safe)
    end
```

## Konfigurasi sisi Web (dispatcher/admin)

### Akses

Sidebar → **"Rilis APK Driver"** (hanya tampil untuk user `admin`/`super_admin` — cek `$me->isAdmin()`), atau langsung ke `/driver-hub/app-versions`. Non-admin yang mencoba akses akan mendapat pesan **"Hanya admin/super admin yang boleh mengelola rilis APK."** (HTTP 403).

### Langkah 0 — host file APK-nya dulu (di luar aplikasi ini)

Form web **tidak** menerima upload file APK (lihat catatan perubahan desain di atas). Sebelum isi form, APK hasil build harus sudah bisa diakses lewat URL publik langsung ke file `.apk`-nya, misal:
- Upload lewat FTP/SFTP ke folder statis yang bisa diakses lewat web di server yang sama dengan Driver_Hub, atau
- Upload ke layanan cloud storage (S3, Google Drive dengan direct-download link, dsb) yang linknya publik & langsung men-download file (bukan halaman preview).

Pastikan link-nya diakses langsung mengarah ke file (`https://.../coatracking-v3.apk`), **bukan** halaman HTML yang membungkusnya.

### Upload rilis baru

1. **Version Code** — angka, **wajib sama** dengan `versionCode` di `Coatracking/app/build.gradle.kts` untuk build APK yang akan diupload, dan **wajib lebih besar** dari version code rilis sebelumnya (kolom `unique`, ditolak kalau sama dengan yang sudah ada).
2. **Version Name** — nama versi bebas format, mis. `1.2.0`, ditampilkan ke driver di dialog update.
3. **Download URL** — tempel link langsung ke file `.apk` dari Langkah 0. Divalidasi harus URL valid (`https://...`) dan berakhiran `.apk`.
4. **Catatan Rilis** (opsional tapi sangat disarankan diisi) — **inilah pengumuman bug fix/fitur baru** yang dilihat driver. Tulis singkat & jelas, contoh:
   > "Perbaikan: scanner kamera tidak lagi error saat scan SPK pertama kali. Tambahan: notifikasi update APK ini sendiri."
5. **"Wajib update (blokir app sampai update)"** — centang kalau update ini **kritis** (mis. memperbaiki bug yang bisa merusak data tracking, atau backend sudah tidak kompatibel dengan versi lama). Kalau dicentang, driver tidak bisa memakai aplikasi sama sekali sampai update selesai dipasang — pakai dengan hati-hati, jangan dicentang untuk update kosmetik/opsional.

Setelah upload berhasil, rilis baru otomatis jadi "versi aktif terbaru" (ditandai badge di daftar riwayat, link download-nya juga ditampilkan di sana untuk verifikasi) — endpoint `GET /app-version` langsung mengembalikannya ke Android manapun yang cek setelah ini.

### Menghapus rilis

Tombol hapus di tiap baris riwayat — menghapus row database (tidak menyentuh file APK di hosting eksternal, itu tanggung jawab admin sendiri untuk dihapus kalau perlu). Kalau rilis yang dihapus adalah versi aktif terbaru, versi aktif otomatis mundur ke rilis berikutnya yang tersisa (atau kosong kalau tidak ada rilis sama sekali, endpoint publik akan balas `data: null`).

### Audit

Setiap upload (`upload_app_version`) dan hapus (`delete_app_version`) tercatat di Audit Log (chapter [11](11-audit-log-background-jobs.md)) — siapa, kapan, version code berapa.

## Konfigurasi sisi APK (Android)

`API_BASE_URL` sekarang **otomatis** beda per buildType — build `release` (lewat Generate Signed App Bundle/APK) selalu pakai domain produksi tetap `https://cotracking.tirtagroup.co.id/api/v1/driver-hub/` (hardcode di `buildTypes.release`), build `debug` (klik Run biasa) tetap pakai LAN IP dev. Tidak perlu diubah manual lagi tiap rilis.

### Izin & komponen yang sudah disiapkan (tidak perlu diubah)

`AndroidManifest.xml` sudah punya semua yang dibutuhkan:
- `<uses-permission android:name="android.permission.REQUEST_INSTALL_PACKAGES" />` — supaya app boleh memicu dialog instal APK yang didownloadnya sendiri.
- `<provider>` `FileProvider` (authority `${applicationId}.fileprovider`) — supaya APK hasil download (disimpan di storage internal app, scoped storage) bisa dibagikan ke installer sistem Android tanpa perlu izin storage tambahan.

Logika inti ada di dua file, keduanya sudah final dan tidak perlu disentuh untuk rilis rutin:
- `util/AppUpdateManager.kt` — cek versi (`checkForUpdate`), download (`DownloadManager`), trigger instal (`FileProvider` + `Intent.ACTION_VIEW`).
- `SplashScreenActivity.kt` — orkestrasi dialog (update opsional bisa di-skip "Nanti", update wajib memblokir navigasi & tombol back, retry kalau download gagal, arahkan ke Pengaturan kalau izin "install dari sumber tidak dikenal" belum diberikan).

### Catatan penting soal signing APK

**APK setiap rilis wajib ditandatangani dengan keystore yang SAMA.** Kalau signing key berbeda dari yang terpasang di HP driver, Android **menolak** update in-place — driver akan diminta uninstall dulu (kembali ke masalah awal yang fitur ini coba hilangkan, dan sesi login + data tracking offline di Room DB akan hilang). Simpan keystore rilis dengan aman dan pastikan tim yang build APK selalu pakai keystore yang sama setiap kali. Langkah setup keystore-nya ada di Bagian A pada panduan lengkap di bawah.

## Langkah lengkap: dari build di Android Studio sampai driver ter-update

### Bagian A — Sekali saja (skip kalau sudah pernah dilakukan)

**A1. Buat keystore rilis di Android Studio**

1. Menu **Build → Generate Signed App Bundle / APK…** → pilih **APK** → Next.
2. Klik **Create new…** → isi Key store path (simpan **di luar** folder project, mis. `E:\riefky\CO-Tracking\keystores\release.jks`), Password, alias `cotracking`, Key Password, Validity 25 tahun, isi Certificate seperlunya → **OK**.
3. **Simpan file `.jks` dan semua passwordnya baik-baik** (password manager/dokumen internal terkunci) — hilang berarti tidak bisa update in-place lagi selamanya untuk semua driver.

**A2. Daftarkan keystore ke project**

Buka `Coatracking/local.properties`, tambahkan (isi password sesuai yang dibuat di A1):
```properties
RELEASE_STORE_FILE=E:/riefky/CO-Tracking/keystores/release.jks
RELEASE_STORE_PASSWORD=...
RELEASE_KEY_ALIAS=cotracking
RELEASE_KEY_PASSWORD=...
```
`build.gradle.kts` sudah otomatis baca file ini (blok `signingConfigs`/`buildTypes.release`) — tidak perlu isi password manual tiap build. Verifikasi dengan:
```
./gradlew :app:signingReport
```
Kalau benar, `Variant: release` menampilkan SHA1/SHA256 (bukan error password).

### Bagian B — Setiap kali rilis versi baru

**B1. Naikkan versi di `Coatracking/app/build.gradle.kts`**
```kotlin
defaultConfig {
    versionCode = 3        // naikkan dari rilis sebelumnya
    versionName = "1.2.0"  // bebas format
}
```

**B2. Build APK signed release**

**Build → Generate Signed App Bundle / APK…** → **APK** → keystore dari Bagian A otomatis terisi → pilih **Next** → destination folder → pilih build variant **release** → **Finish**. Android Studio kasih notifikasi link ke output, biasanya:
```
Coatracking/app/release/app-release.apk
```

**B3. Taruh file APK-nya supaya bisa didownload lewat URL**

Copy `app-release.apk` ke folder berikut di server (kalau mesin dev = mesin server, tinggal copy-paste lewat File Explorer):
```
storage/app/public/app-releases/coatracking-v{versionCode}.apk
```
Folder ini sudah tersambung ke URL publik (`public/storage` di-symlink ke sini). URL hasilnya:
```
https://cotracking.tirtagroup.co.id/storage/app-releases/coatracking-v{versionCode}.apk
```
Cek link itu bisa diakses/didownload langsung dari browser sebelum lanjut ke langkah berikutnya.

**B4. Upload rilis lewat dispatcher web**

Login sebagai admin/super admin → sidebar **Rilis APK Driver** → isi:
- **Version Code** = persis sama dengan `versionCode` langkah B1
- **Version Name** = persis sama dengan `versionName` langkah B1
- **Download URL** = link dari langkah B3
- **Catatan Rilis** = pengumuman bug fix/fitur baru untuk driver, bahasa awam
- **Wajib update** = centang hanya kalau kritis

Klik **Unggah & Terbitkan**. Rilis baru langsung jadi "versi aktif terbaru" — cek link download-nya muncul benar di baris riwayat.

**B5. (Opsional tapi disarankan) Verifikasi endpoint publik**

Buka `https://cotracking.tirtagroup.co.id/api/v1/driver-hub/app-version` di browser, pastikan `version_code` dan `apk_url` sesuai yang baru diupload.

### Bagian C — Yang dialami driver (tidak perlu aksi dari admin)

1. Driver **buka/restart aplikasi** (pengecekan hanya jalan di splash screen, bukan saat app sedang terbuka).
2. App memanggil `GET /app-version`, bandingkan ke versi yang terpasang.
3. Kalau ada versi baru → dialog **"Update Tersedia"** muncul, berisi nama versi + **Catatan Rilis** dari langkah B4.
4. Driver tap **"Update Sekarang"** → APK terdownload (ada notifikasi download dari Android) → begitu selesai, **layar instal APK standar Android** muncul otomatis.
5. Driver tap **"Install"** → karena signing key sama (Bagian A), ini update **in-place** — data login & tracking offline tidak hilang, tidak perlu uninstall.
6. Kalau **"Wajib update"** dicentang di B4: dialog tidak bisa ditutup/di-skip, tombol back diblokir, dan kalau driver membatalkan instalasi sistem, dialog update muncul lagi otomatis begitu balik ke splash — driver tidak bisa masuk app dengan versi lama.

**Catatan untuk rilis pertama kali:** kalau APK yang sudah terpasang di HP driver sekarang hasil build **debug** (bukan keystore release Bagian A), rilis pertama via fitur ini kemungkinan besar tetap perlu uninstall manual satu kali (signing key beda) — baru rilis-rilis berikutnya sesama keystore release benar-benar in-place tanpa uninstall.

## Batasan yang diketahui

- **Cek update hanya di splash screen** (cold start/buka aplikasi dari awal) — kalau driver membiarkan aplikasi terbuka berjam-jam tanpa restart, mereka baru lihat prompt update di buka berikutnya. Belum ada cek berkala saat aplikasi sedang dipakai (mis. dari `MainActivity`).
- Tidak ada layar riwayat "what's new" permanen di dalam app — catatan rilis hanya tampil sekali di dialog splash saat itu, tidak bisa dilihat ulang nanti dari menu Profil/Tentang.
- Konsep "wajib update" hanya berupa flag per-rilis (`drv_force_update`), bukan "versi minimum yang didukung" terpisah — karena endpoint hanya pernah mengambil rilis **terbaru** (`AppVersion::latest()`), dalam praktiknya flag ini efektif berarti "semua orang yang bukan di versi_code tertinggi wajib update", bukan "versi X ke bawah wajib update sedangkan versi Y masih boleh".
- Update murni berdasarkan `version_code` APK — tidak ada konsep terpisah "versi kontrak backend". Kalau perubahan backend butuh APK baru, tetap harus lewat jalur naikkan `version_code` + build + upload seperti biasa (bukan mekanisme force-update independen dari APK).

## Lihat juga

- Chapter [12](12-referensi-api.md) — referensi endpoint `GET /app-version` (§2).
- Chapter [11](11-audit-log-background-jobs.md) — audit log upload/hapus rilis.
