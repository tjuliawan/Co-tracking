# Testing Checklist — CO Tracking (Web + Mobile)

Dokumen ini mencakup semua fitur yang diimplementasi. Centang setiap item setelah diverifikasi.

---

## Persiapan Sebelum Testing

### Database & Server

- [ ] `php artisan migrate` — pastikan semua migration sudah jalan
- [ ] Verifikasi kolom ada di RCM:
  ```sql
  -- Jalankan di RCM_HGS_DUMMY
  SELECT COLUMN_NAME, DATA_TYPE, COLUMN_DEFAULT
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_NAME = 'tr_kp_order_DN'
    AND COLUMN_NAME IN ('status_co_tracking')
  ```
- [ ] Verifikasi kolom ada di CO Tracking:
  ```sql
  -- Jalankan di CO Tracking (sqlsrv default)
  SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_NAME = 'drv_tr_spk_h'
    AND COLUMN_NAME IN ('drv_nomor_rekening', 'drv_win', 'rec_status', 'is_password_expired')
  ```
  > `is_password_expired` ada di tabel `drv_users`, bukan `drv_tr_spk_h`
- [ ] Laravel dev server aktif (`php artisan serve`)
- [ ] Android app ter-install di device/emulator, Base URL sudah mengarah ke server yang sama

### Akun Test yang Diperlukan

| Role | Akun | Catatan |
|------|------|---------|
| Dispatcher | Login ke web dashboard | Sudah ada |
| Driver baru | Dibuat dispatcher saat test | `is_password_expired = true` |
| Driver lama | Sudah punya password sendiri | Untuk test normal flow |

---

## A. WEB — Dispatcher Dashboard

### A1. Filter Window pada Panel "SPK Hari Ini dari RCM"

- [ ] Buka dashboard dispatcher
- [ ] Panel "SPK Hari Ini dari RCM" tampil
- [ ] Dropdown **Window** tersedia dengan pilihan 01–12
- [ ] Pilih salah satu window (misal: `03`) → klik filter/submit
- [ ] Hanya SPK dengan `kporderdn_win = '03'` yang tampil
- [ ] Badge `Win 03` muncul di subtitle panel
- [ ] Reset window (pilih kosong) → semua SPK tampil kembali
- [ ] Kombinasi filter: Date + Area + Window → hasil tersaring dengan benar

**Verifikasi DB:**
```sql
SELECT kporderdn_spk, kporderdn_win FROM tr_kp_order_DN
WHERE kporderdn_win = '03' AND rec_status = 1
```

---

### A2. Import SPK dari RCM

- [ ] Buka halaman import SPK
- [ ] Pilih SPK dari list RCM
- [ ] Submit form import
- [ ] SPK berhasil masuk ke `drv_tr_spk_h`
- [ ] `drv_nomor_rekening` terisi otomatis (dari `ms_driver.drv_no_rek` sesuai driver SPK)
- [ ] `drv_win` terisi dari `kporderdn_win`

**Verifikasi DB setelah import:**
```sql
-- CO Tracking
SELECT drv_spk_code, drv_nomor_rekening, drv_win, drv_status
FROM drv_tr_spk_h
WHERE drv_spk_code = '<kode_spk_yang_diimport>'

-- RCM: status harus berubah ke 0 setelah import
SELECT kporderdn_spk, status_co_tracking
FROM tr_kp_order_DN
WHERE kporderdn_spk = '<kode_spk_yang_diimport>'
-- Expected: status_co_tracking = 0
```

- [ ] `status_co_tracking = 0` di RCM setelah import (bukan NULL)
- [ ] Import SPK yang sama kedua kali → muncul error "sudah pernah di-import"

---

### A3. Nomor Rekening dari RCM

- [ ] Import SPK dengan driver yang punya `drv_no_rek` di RCM `ms_driver`
- [ ] `drv_nomor_rekening` di `drv_tr_spk_h` terisi dengan nilai dari `ms_driver.drv_no_rek`

**Verifikasi:**
```sql
-- Cek rekening driver di RCM
SELECT Drv_Id, drv_no_rek FROM ms_driver WHERE Drv_Id = '<rcm_drv_id>'

-- Bandingkan dengan yang tersimpan di CO Tracking
SELECT drv_spk_code, drv_nomor_rekening FROM drv_tr_spk_h
WHERE drv_spk_code = '<kode_spk>'
-- Harus sama
```

- [ ] Driver tidak punya `drv_no_rek` di RCM → `drv_nomor_rekening = NULL` (tidak error)
- [ ] Dispatcher edit nomor rekening secara manual di detail SPK → nilai berubah
- [ ] Dispatcher refresh/sync RCM → `drv_nomor_rekening` TIDAK ikut ter-overwrite (tetap nilai manual)

---

### A4. Dispatcher Membuat Driver Baru

- [ ] Buka form tambah driver
- [ ] Isi data driver → submit
- [ ] Driver baru tersimpan dengan `is_password_expired = true`

**Verifikasi:**
```sql
SELECT usr_loginname, is_password_expired FROM drv_users
WHERE usr_loginname = '<loginname_driver_baru>'
-- Expected: is_password_expired = 1
```

---

### A5. Artisan Command Resync CO Tracking

- [ ] Jalankan dry-run dulu:
  ```
  php artisan drvhub:resync-co-tracking --dry-run
  ```
  Output menampilkan berapa baris yang akan diupdate (bukan 0 jika ada SPK closed)

- [ ] Jalankan resync:
  ```
  php artisan drvhub:resync-co-tracking
  ```
  Output: `Diupdate X baris → status_co_tracking = 1 (closed)`

- [ ] Verifikasi di RCM:
  ```sql
  SELECT kporderdn_spk, status_co_tracking FROM tr_kp_order_DN
  WHERE kporderdn_spk IN (
    SELECT drv_spk_code FROM drv_tr_spk_h WHERE drv_status = 'closed'
  )
  -- Semua harus = 1
  ```

- [ ] Jalankan ulang → output "0 baris diupdate" (idempotent)

---

## B. MOBILE — Android Driver App

### B1. Login & Ganti Password (Driver Baru dari Dispatcher)

- [ ] Buka app, isi `username` dan password yang diberikan dispatcher
- [ ] Login → **langsung diarahkan ke `ChangePasswordActivity`** (bukan dashboard)
- [ ] Form ganti password tampil dengan field "Password Baru" dan "Konfirmasi Password"
- [ ] Isi password tidak cocok → tombol submit disabled / muncul error
- [ ] Isi password valid → klik **Ganti Password**
- [ ] Response sukses → kembali ke `MainActivity` / halaman utama (BUKAN kembali ke ChangePassword)
- [ ] Login ulang dengan password baru → berhasil masuk langsung ke dashboard (tidak diredirect ke ChangePassword lagi)

**Verifikasi:**
```sql
SELECT usr_loginname, is_password_expired FROM drv_users
WHERE usr_loginname = '<loginname>'
-- Setelah ganti password: is_password_expired = 0
```

---

### B2. Login Normal (Driver Lama)

- [ ] Login dengan akun driver yang sudah punya password
- [ ] Langsung masuk ke halaman daftar SPK (tidak ke ChangePassword)
- [ ] Logout → session terhapus → kembali ke halaman login

---

### B3. Daftar SPK

- [ ] List SPK milik driver tampil
- [ ] SPK berstatus `issued` tidak tampil di list (hidden sampai driver scan-open)
- [ ] SPK berstatus `accepted` / `in_progress` tampil
- [ ] Tap SPK → masuk ke `DeliveryDetailActivity`

---

### B4. Scan Open di Pool

- [ ] Di `DeliveryDetailActivity`, tombol/aksi scan QR tersedia
- [ ] Scan QR token SPK yang valid → status berubah `issued → accepted`
- [ ] Driver berada di luar radius pool (>200m) → muncul error lokasi
- [ ] Driver di dalam radius pool → scan sukses
- [ ] SPK sekarang tampil di list dengan status `accepted`

---

### B5. Flow Perjalanan — Branch A (Tanpa SPBU)

SPK route: POOL → Pabrik → Depo → POOL

- [ ] Status `accepted`, last event `scan_open` → step "Masuk Pabrik" (SLIDE ke arah PABRIK)
- [ ] Konfirmasi "Masuk Pabrik" → event `arrived_pabrik` tersimpan
- [ ] Step "Keluar Pabrik (Selesai Muat)" → perlu foto bukti + `surat_jalan_no`
- [ ] Upload foto → event `loaded` tersimpan, status → `in_progress`
- [ ] Step "Masuk Depo" (langsung, tanpa SPBU) → event `arrived_depo`
- [ ] Step "Keluar Depo (Selesai Bongkar)" → perlu foto + `tanda_terima_no`
- [ ] Event `unloaded` tersimpan
- [ ] Step "Scan SPK di Pool (Selesai)" → scan QR di pool
- [ ] Scan-close berhasil → status `in_progress → closed`

**Verifikasi RCM setelah scan-close:**
```sql
SELECT kporderdn_spk, status_co_tracking FROM tr_kp_order_DN
WHERE kporderdn_spk = '<kode_spk>'
-- Expected: status_co_tracking = 1
```

---

### B6. Flow Perjalanan — Branch B (SPBU Sebelum Depo)

SPK route: POOL → Pabrik → SPBU → Depo → POOL

- [ ] Setelah `loaded` → step "Sampai di SPBU" (bukan Masuk Depo)
- [ ] Event `arrived_spbu` tersimpan
- [ ] Form BBM muncul → isi jenis BBM, liter, harga, km odometer
- [ ] Submit BBM → menunggu approval dispatcher
- [ ] Tanpa approval → step "Keluar SPBU" tersedia dengan catatan "BBM menunggu persetujuan"
- [ ] Dispatcher approve BBM di web → step berubah: catatan "BBM disetujui ✓"
- [ ] Dispatcher reject BBM → catatan alasan penolakan + opsi isi ulang form BBM
- [ ] Setelah `left_spbu` → step "Masuk Depo" → lanjut normal ke scan-close

---

### B7. Flow Perjalanan — Branch C (SPBU Setelah Depo)

SPK route: POOL → Pabrik → Depo → SPBU → POOL

- [ ] Setelah `loaded` → step "Masuk Depo" (langsung, BUKAN SPBU dulu)
- [ ] Event `arrived_depo` → `unloaded` (dengan foto + tanda terima)
- [ ] Setelah `unloaded` → step "Sampai di SPBU" (SPBU muncul setelah bongkar)
- [ ] Proses BBM sama seperti Branch B
- [ ] Setelah `left_spbu` → step "Scan SPK di Pool (Selesai)" (langsung scan-close, bukan Depo lagi)
- [ ] Scan-close berhasil → status `closed`

---

### B8. GPS Tracking (Background Service)

- [ ] SPK status `accepted` atau `in_progress` → `TrackingService` aktif (ada notifikasi di status bar)
- [ ] Buka Recent Apps → service tidak mati (foreground service)
- [ ] Tunggu ±30 detik → titik GPS tersimpan di Room DB lokal
- [ ] Tunggu ±2 menit → batch dikirim ke backend

**Verifikasi:**
```sql
SELECT TOP 10 * FROM drv_tr_spk_tracking
WHERE drv_spk_code = '<kode_spk>'
ORDER BY rec_datecreated DESC
```

- [ ] SPK status `closed` → `TrackingService` berhenti (notifikasi hilang)
- [ ] Simulasi offline: matikan koneksi → titik tetap tersimpan di Room DB lokal
- [ ] Nyalakan koneksi kembali → titik yang tertunda ter-upload saat batch berikutnya

---

### B9. Nomor Rekening di Scan-Close

- [ ] Sebelum scan-close, field "Nomor Rekening" di form sudah ter-pre-fill dari data import
- [ ] Driver bisa edit nomor rekening di form scan-close jika perlu
- [ ] Submit scan-close → `drv_nomor_rekening` tersimpan di `drv_tr_spk_h`

**Verifikasi:**
```sql
SELECT drv_spk_code, drv_nomor_rekening FROM drv_tr_spk_h
WHERE drv_spk_code = '<kode_spk>'
```

---

## C. Integrasi Web ↔ Mobile

### C1. Status Real-time

- [ ] Driver scan-open di app → refresh dashboard web → status SPK berubah ke `accepted`
- [ ] Driver scan-close di app → `status_co_tracking = 1` di RCM dalam hitungan detik
- [ ] Dispatcher refresh SPK di web → data terbaru dari RCM ikut terupdate (snapshot fields)

### C2. BBM Approval

- [ ] Driver submit form BBM di app → muncul di dashboard dispatcher (belum approved)
- [ ] Dispatcher approve → driver buka app, status BBM berubah ke "disetujui"
- [ ] Dispatcher reject + alasan → driver lihat alasan di app, bisa isi ulang form

---

## D. Edge Cases

| # | Skenario | Expected Result |
|---|----------|-----------------|
| D1 | Import SPK tanpa driver punya `drv_no_rek` di RCM | Import berhasil, `drv_nomor_rekening = NULL` |
| D2 | Scan-close saat RCM down | Scan-close tetap sukses, `status_co_tracking` tidak terupdate, ada log warning |
| D3 | Import SPK saat RCM down (setelah insert lokal) | Insert lokal sukses, `status_co_tracking = 0` tidak ter-set, log warning |
| D4 | Driver coba scan-close sebelum `unloaded` | Error: "Event terakhir bukan unloaded" |
| D5 | Driver coba scan-close di luar radius pool | Error: "Anda X meter dari pool. Maksimal 200 meter" |
| D6 | Dua dispatcher import SPK yang sama bersamaan | Hanya satu yang berhasil, yang lain error "sudah pernah di-import" |
| D7 | Filter window + area + date bersamaan di dashboard | Hasil tersaring dengan benar, badge semua filter tampil |
| D8 | Driver ganti password, token session | Setelah ganti password, `is_password_expired = false`, tidak redirect ke ChangePassword lagi |
| D9 | Login dengan password lama setelah ganti password | Error "password salah" |
| D10 | `php artisan drvhub:resync-co-tracking` dijalankan berulang | Idempotent — tidak ada perubahan di run kedua |

---

## E. Query Verifikasi Cepat

```sql
-- Ringkasan status SPK di CO Tracking
SELECT drv_status, COUNT(*) as jumlah
FROM drv_tr_spk_h
GROUP BY drv_status

-- SPK yang sudah closed tapi status_co_tracking belum 1 (writeback gagal)
SELECT h.drv_spk_code, r.status_co_tracking
FROM drv_tr_spk_h h
JOIN RCM_HGS_DUMMY.dbo.tr_kp_order_DN r ON r.kporderdn_spk = h.drv_spk_code
WHERE h.drv_status = 'closed'
  AND (r.status_co_tracking IS NULL OR r.status_co_tracking != 1)

-- SPK yang di-import CO Tracking tapi status_co_tracking masih NULL (import writeback gagal)
SELECT h.drv_spk_code, h.drv_status, r.status_co_tracking
FROM drv_tr_spk_h h
JOIN RCM_HGS_DUMMY.dbo.tr_kp_order_DN r ON r.kporderdn_spk = h.drv_spk_code
WHERE r.status_co_tracking IS NULL

-- Driver dengan password expired (perlu ganti password saat login pertama)
SELECT usr_loginname, is_password_expired, rec_datecreated
FROM drv_users
WHERE is_password_expired = 1

-- GPS tracking points per SPK
SELECT drv_spk_code, COUNT(*) as titik_gps
FROM drv_tr_spk_tracking
GROUP BY drv_spk_code
ORDER BY titik_gps DESC
```

---

## Catatan Testing

> **AI Agent tidak bisa menjalankan testing ini secara otomatis** karena tidak memiliki akses ke browser live, Android emulator, atau koneksi database langsung. Yang sudah dilakukan AI: static code review (audit logika, tipe data, null safety, annotation). Testing di atas harus dijalankan manual.
>
> Jika ada item yang gagal, cantumkan kode error/screenshot dan laporkan — AI bisa bantu debug dari situ.
