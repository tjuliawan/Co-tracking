# 05 — Risiko, Gap & Human Error

## A. Risiko Teknis

| # | Risiko | Dampak | Status | Mitigasi |
|---|--------|--------|--------|----------|
| R1 | Driver di area sinyal jelek → tracking GPS gagal kirim | Data lokasi hilang | Ada | Buffer lokal (Room DB) + retry batch saat online. Titik disimpan dengan `recorded_at` asli, bukan waktu upload. |
| R2 | Battery drain karena GPS Foreground Service | Driver nonaktifkan app | Ada (sebagian) | Interval 30s via `FusedLocationProvider`. Belum ada adaptive interval saat device diam. |
| R3 | `auth_token` disimpan plain-text di `drv_users` | Token bocor jika DB dikompromikan | **Terbuka** | Kolom `auth_token` tidak di-hash/enkripsi. Saat migrasi ke Sanctum, token akan di-hash. Sementara: pastikan DB tidak dapat diakses langsung dari luar. |
| R4 | `DevTokenAuth` middleware permanen di codebase | Auth dev dipakai di produksi | **Terbuka** | `api_auth_enabled` flag ada di config, tapi middleware `DevTokenAuth` tetap terdaftar. Audit sebelum production deploy. |
| R5 | `DRIVERHUB_ENFORCE_GEOFENCE=false` di-set di prod | Driver bisa scan dari mana saja | **Terbuka** | Pastikan flag ini `true` di `.env` production. Tambahkan alert monitoring jika false. |
| R6 | Driver mengaktifkan mock location di Android | Data GPS palsu, scan dari rumah | **Terbuka** | Server tidak bisa verifikasi mock. Client-side: cek `Location.isMock()` API 31+ atau `isFromMockProvider()` API 18+. Perlu deteksi di app + log + penolakan. |
| R7 | Volume `drv_tr_spk_tracking` cepat membengkak | Query lambat, storage penuh | Ada (sebagian) | Index ada. Belum ada partitioning atau arsip otomatis. Target: ~2 titik/menit × 50 driver × 10 jam = ~60.000 baris/hari → ~22 juta/tahun. Rencanakan partisi atau purge. |
| R8 | Race condition import SPK bersamaan (TOCTOU) | Error 500 tidak bersih, bukan pesan user-friendly | **Ada (bug ringan)** | Lihat analisis lengkap di §B di bawah. |
| R9 | SPK kadaluarsa tidak dideteksi aktif (tidak ada scheduler) | SPK menggantung di status `issued` sampai ada yang scan | Rendah | Kadaluarsa hanya di-check saat driver scan-open. Dispatcher masih bisa lihat di dashboard. Pertimbangkan artisan schedule untuk bulk-expire. |
| R10 | Tidak ada rate limiting di API endpoint | Abuse, GPS spam | **Terbuka** | Belum ada throttle middleware di route `api.php`. Tambahkan `throttle:60,1` minimum untuk endpoint event & tracking. |
| R11 | MS SQL Server `READ COMMITTED` default isolation | Dirty read tidak terjadi, tapi phantom read mungkin | Rendah | Cukup untuk beban saat ini. Jika ada laporan data inkonsisten saat peak, pertimbangkan `SERIALIZABLE` di transaksi kritis. |
| R12 | File proof (foto/ttd) tidak ada retention policy | Storage penuh | **Terbuka** | Tidak ada cleanup otomatis. Perlu lifecycle policy di storage (lokal atau cloud). |
| R13 | `composer update` memecah dependency modul | App down | Ada | Lock versi di `composer.json`, test full sebelum deploy. |

---

## B. Analisis Race Condition: Import SPK Bersamaan

### Skenario

Dua dispatcher (atau satu dispatcher double-click tombol import) mengirim request import SPK yang sama (`kporderdn_spk = "SPK-X"`) secara bersamaan.

### Root Cause

Di `ImportSpkFromRcmService::execute()` (baris 68–72 vs baris 104):

```php
// TOCTOU: cek duplikat SEBELUM transaction dimulai
if (Spk::query()->where('drv_spk_code', $rcmRow->kporderdn_spk)->exists()) {
    throw ValidationException::withMessages([...]);  // friendly error
}

// ... validasi lain (baris 74–103) ...

return DB::transaction(function () use (...) {
    $spk = Spk::create([...]);  // INSERT di sini
});
```

### Urutan kejadian saat race condition

| Waktu | Request A (Dispatcher 1) | Request B (Dispatcher 2) |
|-------|--------------------------|--------------------------|
| t=0ms | `exists()` → **false** | |
| t=1ms | | `exists()` → **false** |
| t=5ms | `DB::transaction()` → INSERT sukses | |
| t=6ms | | `DB::transaction()` → INSERT **gagal** |
| t=6ms | | ❌ `QueryException`: Violation of UNIQUE KEY constraint `uq_drv_tr_spk_h_code` |

### Dampak

- **Data tidak corrupt** — unique constraint DB (`uq_drv_tr_spk_h_code`) mencegah duplikat masuk.
- **UX buruk** — Request B melempar `Illuminate\Database\QueryException` (HTTP 500), bukan `ValidationException` (HTTP 422 dengan pesan bersih "SPK sudah di-import").
- **Kemungkinan terjadi**: rendah di normal usage, tapi bisa terjadi jika dispatcher:
  - Double-click tombol import
  - Ada 2 dispatcher yang masing-masing browse RCM dan pilih SPK yang sama
  - Auto-refresh form yang me-resubmit

### Sama halnya: QR Token & Manual Code Generation

```php
private function generateQrToken(): string {
    do {
        $token = (string) Str::ulid();
    } while (SpkMeta::query()->where('drv_qr_token', $token)->exists());
    return $token;
}
```

Loop ini juga di luar transaction. Dua concurrent import bisa generate token yang sama. Probabilitas collision ULID sangat rendah (timestamp + 80-bit random) — risiko praktis negligible, tapi secara teori ada.

### Fix yang Direkomendasikan

**Opsi 1 (minimal change)** — catch `QueryException` dan convert ke `ValidationException`:

```php
try {
    return DB::transaction(function () use (...) {
        // pindahkan cek duplikat ke DALAM transaction (masih aman karena unique constraint)
        if (Spk::query()->where('drv_spk_code', $rcmRow->kporderdn_spk)->exists()) {
            throw ValidationException::withMessages(['kporderdn_spk' => 'SPK sudah di-import.']);
        }
        $spk = Spk::create([...]);
        ...
    });
} catch (\Illuminate\Database\QueryException $e) {
    // SQLSTATE 23000 = unique constraint violation (error 2627 di SQL Server)
    if ($e->getCode() === '23000') {
        throw ValidationException::withMessages([
            'kporderdn_spk' => 'SPK ' . $rcmRow->kporderdn_spk . ' sudah di-import (race condition).',
        ]);
    }
    throw $e;
}
```

**Opsi 2 (frontend)** — disable tombol import setelah click pertama (JavaScript), tambahkan CSRF + idempotency key.

---

## C. Gap Fungsional

| # | Gap | Prioritas | Status |
|---|-----|-----------|--------|
| G1 | **Sanctum auth** — migrasi dari `DevTokenAuth` plain token ke Sanctum (token hashed) | Tinggi (security) | **Terbuka** — refactor besar, jadwalkan saat major release |
| G2 | **Rate limiting** di API endpoint (`throttle` middleware) | Tinggi (security) | ✅ **Selesai** — `throttle:10,1` login/register, `throttle:60,1` lookup, `throttle:120,1` protected |
| G3 | **Mock location detection** di Android app | Tinggi (integritas data) | ✅ **Selesai** — `isFromMockProvider()` di `TrackingService.kt:73` |
| G4 | **Scheduler bulk-expire SPK** — artisan command untuk mark `issued` → `expired` saat lewat `expires_at` | Sedang | ✅ **Selesai** — `drvhub:expire-spk [--dry-run]`, daftar ke `DriverHubServiceProvider` |
| G5 | **Notifikasi push (FCM)** ke driver saat ada SPK baru yang diterbitkan | Sedang | **Terbuka** — butuh integrasi Firebase; sebagai pengganti, driver dapat refresh manual |
| G6 | **Storage lifecycle** untuk file proof (foto/ttd) — retention policy / cleanup otomatis | Sedang | **Terbuka** — keputusan infrastruktur / ops |
| G7 | **Proof wajib** belum di-enforce di semua event — `loaded` dan `unloaded` sebaiknya wajib ada bukti sebelum event berikutnya | Sedang | ✅ **Selesai** — `SpkEventService::assertProofComplete` (loaded→arrived_depo), `ScanCloseSpkService` (unloaded→scan_close) |
| G8 | **Offline mode** penuh di Android — saat ini asumsi selalu online untuk listing SPK | Rendah | **Terbuka** — butuh Room caching untuk SPK list |
| G9 | **Notifikasi approval BBM** ke driver — saat ini driver tidak tahu BBM-nya diapprove/reject | Rendah | ✅ **Selesai (partial)** — status BBM ditampilkan di `DeliveryDetailActivity` saat step `arrived_spbu`; alasan penolakan muncul di `BbmFormActivity`; FCM push belum |
| G10 | **Adaptive GPS interval** — kurangi frekuensi saat kendaraan diam | Rendah | **Terbuka** — Android sensor fusion, scope besar |
| G11 | **Multi-drop / multi-leg** SPK (N drop points) — belum didukung state machine | Future | **Terbuka** — rancang ulang state machine |
| G12 | **Force close tidak membuat event log** — hanya audit_log, tidak ada entry di `drv_tr_spk_event` | Sedang | ✅ **Selesai** — `DispatcherTripController::forceClose()` kini buat entry `SpkEvent` + `AuditLog` di dalam transaction |

---

## D. Potensi Human Error

Bagian ini mendokumentasikan kesalahan operasional yang bisa dilakukan pengguna meski sistem berjalan benar.

### D1. Dispatcher — Saat Import SPK

| # | Skenario | Risiko | Mitigasi |
|---|----------|--------|----------|
| HE1 | Import SPK yang salah dari RCM (kode mirip, nomor urut berdekatan) | Trip dibuat untuk order yang tidak seharusnya | Partial — form import menampilkan preview data RCM sebelum submit |
| HE2 | Pilih POOL yang salah (mis. pool Bekasi untuk SPK Surabaya) | Driver tidak bisa scan-open karena geofence pool berbeda | Tidak ada warning otomatis. Dispatcher harus force-close dan re-import. |
| HE3 | Pilih driver yang salah / belum di-link ke RCM | SPK assigned ke driver yang tidak seharusnya | Sistem validasi driver aktif, tapi tidak validasi kesesuaian branch driver vs SPK. |
| HE4 | Pilih `from_code` atau `dest_code` yang salah | Geofence validation di titik tersebut akan gagal untuk driver | Route bisa auto-isi dari ms_route, tapi dispatcher bisa override manual dengan salah. |
| HE5 | Tidak set `expires_at` → default 8 jam | SPK kadaluarsa sebelum driver sempat ambil (shift malam, dll) | Default 8 jam dari waktu import. Dispatcher perlu sadar dan sesuaikan. |
| HE6 | Approve BBM yang nilainya tidak wajar (mis. 1000 liter) | Fraud / kerugian tidak terdeteksi | ✅ **Selesai** — `SpkBbmService` validasi: maks 1.000 liter & harga Rp 1–50.000/liter. `BbmFormActivity` juga validasi client-side. |
| HE7 | Reject BBM tanpa mengisi alasan | Driver bingung kenapa ditolak | ✅ **Selesai (pre-existing)** — `DispatcherTripController::approveBbm()` enforce `reason` wajib saat reject. |
| HE8 | Force close SPK tanpa komunikasi ke driver | Driver terus berkendara, SPK sudah closed | Partial — event log `force_closed` dibuat (✅); push notification ke driver belum (butuh FCM). |
| HE9 | Reassign driver setelah SPK in_progress | Driver lama tidak tahu, data event bercampur | ✅ **Selesai** — `DispatcherTripController::reassign()` menolak reassign saat `in_progress`. Blade juga sembunyikan tombol "Oper Supir" dan tampilkan penjelasan. |

### D2. Driver — Saat Trip

| # | Skenario | Risiko | Mitigasi |
|---|----------|--------|----------|
| HE10 | Input manual code salah (8 karakter, mirip huruf/angka) | SPK tidak ditemukan, driver gagal scan | Partial — alfabet manual code sudah hilangkan I, O, 1, 0. |
| HE11 | Scan QR SPK milik driver lain yang `allow_reassign=true` | Driver mengambil SPK yang bukan miliknya | Sistem memperbolehkan jika allow_reassign=true. Driver perlu teliti. |
| HE12 | Tap "Sampai Pabrik" dari jarak > 200m (mis. macet di depan gerbang) | Event ditolak, driver tidak bisa lanjut | Geofence enforcement — driver harus masuk radius 200m. |
| HE13 | Tap "Selesai Muat" tanpa benar-benar selesai muat | Data tidak akurat (waktu loaded lebih awal dari aktual) | Tidak ada physical verification — bergantung kejujuran driver. |
| HE14 | Lupa tap event di tengah jalan (mis. lupa arrived_depo) | Driver tidak bisa tap unloaded → tidak bisa scan close | State machine ketat — driver harus ikut urutan. `txtNextStep` di Android menampilkan langkah berikutnya secara eksplisit. |
| HE15 | Catat BBM di SPBU yang salah (bukan yang ada di route) | BBM log ditolak sistem (`SpkBbmService` cek SPBU di route) | Sistem memblokir — `BbmFormActivity` hanya list SPBU dari route SPK. |
| HE16 | Isi liter/harga BBM yang salah (typo) | BBM sudah di-submit, dispatcher perlu reject + driver input ulang | ✅ **Selesai** — maks 1.000 liter & Rp 50.000/L di client dan server. Dispatcher reject → driver submit form baru; `BbmFormActivity` tampilkan alasan tolak. |
| HE17 | Upload foto buram / file rusak | Bukti tidak valid untuk audit | Tidak ada validasi kualitas gambar saat ini. |
| HE18 | Tidak scan-close setelah sampai pool | SPK tetap `in_progress` | Dispatcher bisa force-close; `drvhub:expire-spk` juga mark expired setelah TTL. |

### D3. Risiko Sistem Ganda (Dua Dispatcher Mengoperasikan SPK Sama)

| # | Skenario | Risiko | Mitigasi |
|---|----------|--------|----------|
| HE19 | Dua dispatcher buka form detail SPK yang sama bersamaan | Satu approve BBM, satu reject di waktu bersamaan | ✅ **Selesai (partial)** — `approveBbm()` cek `drv_approval_status !== pending` sebelum update; status yang sudah final tidak bisa diubah lagi. |
| HE20 | Dispatcher A reassign, Dispatcher B force-close — bersamaan | Status tidak konsisten | ✅ **Selesai** — `forceClose()` dan `reassign()` kini menerima `spk_snapshot_at` (hidden field di modal), dibandingkan dengan `updated_at` server. Jika beda → tolak dengan pesan "Data berubah, refresh dulu." |

---

## E. Asumsi Sistem

1. 1 driver = 1 device Android aktif (bukan shared device)
2. Driver hanya pegang ≤ 1 SPK `in_progress` sekaligus (state machine tidak explicitly enforce ini tapi `scan_open` hanya untuk SPK `issued`)
3. Koordinat GPS pakai WGS84 (decimal degrees)
4. Server timezone = UTC; tampilan UI dikonversi ke WIB/lokal di frontend
5. Volume target saat ini: ≤ 50 driver aktif, ≤ 200 SPK/hari
6. Geofence 200m cukup untuk semua titik (POOL, PABRIK, DEPO, SPBU) — bisa dikonfigurasi di `ScanOpenSpkService::POOL_RADIUS_METERS`
7. RCM_HGS_DUMMY adalah source of truth untuk company, branch, driver, dan order — Driver_Hub hanya membaca, tidak pernah menulis ke RCM
8. File proof disimpan di storage lokal Laravel (`storage/app/`) — belum ada CDN/cloud bucket
