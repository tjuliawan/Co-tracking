# Alur Import SPK dari RCM

SPK **tidak pernah diketik manual** oleh dispatcher — semua data pengiriman datang dari sistem RCM (`RCM_HGS_DUMMY`, dibaca **read-only** lewat koneksi `rcm`). Tugas dispatcher hanya memilih, memverifikasi kelengkapan data, lalu menerbitkan.

## Komponen yang terlibat

| Komponen | Peran |
|---|---|
| `RcmSpkBrowserService` | Browser read-only atas `RCM_HGS_DUMMY.tr_kp_order_DN` — `list()` (browse berpaginasi, hanya DN yang belum final), `todayAreas()`/`todayList()` (panel "SPK Hari Ini" di dashboard), `find()`, `lookupDriverNames()` |
| `ImportSpkFromRcmService` | Eksekusi import — resolve driver/pool/from/dest/route, lalu `INSERT` transaksional ke `drv_tr_spk_h` + `drv_tr_spk_meta` + `drv_tr_spk_d` |
| `DispatcherTripController` | Endpoint web: `browseRcm`, `importFromRcmForm`, `importFromRcm`, `refreshFromRcm`, `provisionDriverFromRcm`, `linkDriverToRcm` |
| `DriverProvisioningService` | Membuat/menghubungkan akun `drv_users` dari `RCM.ms_driver` |

## Alur langkah demi langkah

```mermaid
sequenceDiagram
    actor Dispatcher
    participant Web as Web Panel
    participant RCM as RCM_HGS_DUMMY (read-only)
    participant DB as driverhub DB

    Dispatcher->>Web: GET /driver-hub/trips/rcm (browse order)
    Web->>RCM: SELECT tr_kp_order_DN (belum final / belum di-import)
    RCM-->>Web: daftar order + driver + rute

    Dispatcher->>Web: Klik salah satu baris → Form Import
    Web->>Web: Auto-isi Pool / Pabrik / Depo / Driver / item dari rute posisional

    Dispatcher->>Web: Cek & lengkapi field, klik "Import SPK"
    Web->>DB: SELECT EXISTS drv_tr_spk_h WHERE drv_spk_code = ?
    alt Sudah pernah di-import
        Web-->>Dispatcher: 422 "SPK sudah pernah di-import" → tombol "Buka SPK"
    else Belum ada
        Web->>DB: BEGIN TRANSACTION
        Web->>DB: INSERT drv_tr_spk_h (status=issued, snapshot RCM)
        Web->>DB: INSERT drv_tr_spk_meta (qr_token, manual_code, expires_at, pool)
        Web->>DB: INSERT drv_tr_spk_d (item produk)
        Web->>DB: COMMIT
        Web->>RCM: UPDATE status_co_tracking = 0 (fire-and-forget)
        Web-->>Dispatcher: Redirect ke detail SPK
    end
```

> **Catatan race condition:** pengecekan duplikat terjadi *sebelum* transaksi database, bukan di dalamnya. Jika dua dispatcher meng-import SPK yang sama nyaris bersamaan, salah satu bisa mendapat error unique-constraint mentah alih-alih pesan yang rapi — `ImportSpkFromRcmService` menangkap kondisi ini dan mengubahnya jadi pesan validasi yang jelas.

## Auto-deteksi titik rute (posisional, bukan berdasarkan kode)

Form import membaca rute `drv_ms_route` **berdasarkan posisi**, bukan `drv_codedesc`:

```
point1  → auto Pool  (titik scan buka/tutup — apa pun tipenya)
point2  → auto From  (titik muat/asal — apa pun tipenya)
point3+ → iterasi: titik pertama yang BUKAN SPBU dan berbeda dari pool & from → auto Dest
```

Contoh rute reguler `POOL(1) → PABRIK(2) → SPBU(3) → DEPO(4) → POOL(5)`:

| Variabel | Nilai | Alasan |
|---|---|---|
| Pool | POOL | point1 |
| From | PABRIK | point2 |
| Dest | DEPO | point4 — SPBU di-skip, DEPO berbeda dari pool/from |

Untuk rute water tanker (PABRIK→PABRIK, tanpa POOL), lihat chapter [04 — Water Tanker](04-water-tanker.md) untuk contoh & kasus khususnya.

## Kasus khusus di Form Import

### Driver belum punya akun di Driver_Hub

Kolom Driver kosong / muncul peringatan "Driver belum terdaftar". Solusi: klik **Provision dari RCM** — akun `drv_users` dibuat otomatis (lihat chapter [01 §3](01-autentikasi.md)).

### Ganti driver dari yang disarankan RCM

Pilih driver lain dari dropdown, **centang "Izinkan ganti driver"** (tanpa ini sistem menolak untuk mencegah kekeliruan), isi catatan alasan. SPK hanya akan muncul untuk driver pengganti.

### Rute / titik belum dikenal sistem

Field Pool/Pabrik/Depo kosong atau ada peringatan "Rute kendaraan belum dikonfigurasi" — berarti kode rute kendaraan ini baru dan belum ada di `drv_ms_route`. Urutan perbaikan:

1. Lengkapi **Master Titik** dulu (koordinat lat/long akurat — lihat chapter [09](09-master-data.md))
2. Lengkapi **Master Rute** dengan kode kendaraan yang **sama persis** dengan yang tertulis di form/error
3. Kembali ke halaman import, buka baris yang sama — field akan terisi otomatis

### Pesan error umum saat import

| Pesan | Artinya | Solusi |
|---|---|---|
| "Pool wajib diisi" | Field Pool kosong | Pilih titik POOL dari dropdown |
| "Pabrik tidak ditemukan di master titik" | Kode dari RCM belum terdaftar | Tambahkan di Master Titik |
| "Driver belum terdaftar" | Belum punya akun Driver_Hub | Provision dari RCM |
| "Driver berbeda dari RCM" | Pilih driver lain tanpa centang izin | Centang "Izinkan ganti driver" + isi catatan |
| "SPK sudah ada" | Order ini pernah di-import | Klik **Buka SPK** untuk lihat yang sudah ada |

## Refresh snapshot dari RCM

`POST /driver-hub/trips/{spk}/rcm-refresh` — menyinkronkan ulang field snapshot RCM (misal item produk berubah) ke SPK yang **sudah** di-import, tanpa menyentuh field lokal/aktual (status trip, driver, KM, BBM). Umumnya hanya relevan sebelum driver scan-open.

## Panel "SPK Hari Ini" di Dashboard

`RcmSpkBrowserService::todayList()` menyaring order RCM hari ini berdasarkan jendela waktu (`drv_win`) dan tipe CO, menampilkan mana yang **belum** di-import supaya dispatcher tidak ketinggalan — lihat juga **window alerts** di chapter [08 — Dashboard](08-dashboard-laporan.md).
