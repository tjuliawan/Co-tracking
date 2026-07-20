# Siklus Hidup SPK (Rute Reguler)

Chapter ini menjelaskan perjalanan satu SPK dari sudut pandang **rute reguler**: `POOL → PABRIK (muat) → [SPBU opsional] → DEPO (bongkar) → POOL`. Untuk varian water tanker (PABRIK→PABRIK), lihat chapter [04](04-water-tanker.md).

## State machine

```mermaid
stateDiagram-v2
    [*] --> issued: Dispatcher import dari RCM
    issued --> accepted: Driver scan-open di pool
    accepted --> in_progress: Event 'loaded' pertama
    in_progress --> closed: Driver scan-close di pool
    issued --> expired: expires_at lewat (dideteksi saat scan-open / cron)
    issued --> cancelled: Dispatcher & SPV menyetujui pembatalan
    closed --> [*]
    expired --> [*]
    cancelled --> [*]
```

| Transisi | Dikontrol oleh |
|---|---|
| `issued → accepted` | `ScanOpenSpkService` |
| `accepted → in_progress` | `SpkEventService` (saat event `loaded` pertama tercatat) |
| `in_progress → closed` | `ScanCloseSpkService`, atau approval dispatcher via [Force-Close Request](06-force-close-request.md) |
| `issued → cancelled` | Alur pembatalan SPV — lihat [chapter 07](07-override-rute-pembatalan.md) |

## 1. Scan-Open — klaim SPK di pool

`POST /api/v1/driver-hub/spk/scan-open` (`ScanOpenSpkService`):

1. Driver scan QR (isi = `qr_token`) atau input kode manual 8 digit di pool.
2. Backend mencari `SpkMeta` berdasarkan `qr_token`/`manual_code`, lock row `Spk`.
3. Validasi: SPK belum `expired`, driver adalah `suggested_driver` **atau** `SpkMeta.drv_allow_reassign = true`.
4. Validasi geofence 200 m terhadap koordinat pool (`driver_hub.enforce_geofence`).
5. Transisi `issued → accepted`, stempel `drv_date_start` + `meta.drv_accepted_at/lat/lng`, insert `SpkEvent` (`scan_open`).
6. **Idempoten** — driver yang sama scan ulang SPK yang sudah dia klaim tetap dapat respons 200 normal (tidak error).

## 2. Checkpoint lapangan — urutan event

`SpkEventService` menjalankan state machine event dengan tiga cabang tergantung susunan rute (tanpa SPBU / SPBU sebelum depo / SPBU setelah depo), ditentukan oleh `Spk::routeSpbuAfterDepo()` dan `Route::hasFuelStop()`.

| Event diminta | Prasyarat event sebelumnya | Efek status SPK |
|---|---|---|
| `arrived_pabrik` | `scan_open` | tetap `accepted` |
| `loaded` | `arrived_pabrik` (atau langsung setelah `scan_open` jika titik scan = titik muat — lihat water tanker) | → `in_progress` |
| `arrived_spbu` | `loaded` | tetap `in_progress` |
| `left_spbu` | `arrived_spbu` **+ minimal 1 log BBM** (lihat chapter 05) | tetap `in_progress` |
| `arrived_depo` | `loaded` (tanpa SPBU) **atau** `left_spbu` (ada SPBU) | tetap `in_progress` |
| `unloaded` | `arrived_depo` | tetap `in_progress` |
| `scan_close` | `unloaded` (jika ada tujuan bongkar) | → `closed` |

Aturan tambahan:

- Semua event field/depo divalidasi **geofence 200 m** terhadap titik referensi yang di-resolve dari rute efektif SPK (`effectiveRoutePoints()` — sudah memperhitungkan approved route override, lihat chapter 07).
- Geofence SPBU **dilewati** kalau `drv_wajib_bbm = false` untuk SPK tersebut (lihat chapter 05).
- Event `loaded` **wajib** `surat_jalan_no` + minimal 1 foto sebelum boleh lanjut ke `arrived_depo`.
- Event `unloaded` **wajib** `tanda_terima_no` + minimal 1 foto.
- Retry dengan event yang sama dengan event terakhir yang sudah tercatat bersifat **idempoten** (tidak dobel insert, tidak error).

## 3. Bukti (Proof) — foto & tanda tangan

`StoreSpkProofService` menyimpan file ke `storage/app/private/spk-proofs/{spk}/{event}/…` + baris `SpkProof` (hash SHA-256, cek mime & ukuran, maksimum 8 MB). Upload dilakukan terpisah dari submit event lewat:

```
POST /api/v1/driver-hub/spk/{code}/event/{eventId}/proof
```

## 4. Tracking GPS

Foreground Service Android mengirim batch titik GPS (interval ~30 detik, dikirim per ~2 menit) ke:

```
POST /api/v1/driver-hub/spk/{code}/locations
```

Maksimum 300 titik per batch, disimpan mentah ke `drv_tr_spk_tracking`. Data ini dipakai untuk live map di halaman detail SPK dispatcher (`trackingDataJson`) dan tidak divalidasi geofence (murni logging posisi).

## 5. Scan-Close — menutup SPK di pool

`POST /api/v1/driver-hub/spk/{code}/scan-close` (`ScanCloseSpkService`):

1. Driver kembali ke pool, scan QR atau input kode.
2. Backend verifikasi kepemilikan SPK + status `in_progress`.
3. Menentukan event terakhir yang **wajib** ada lebih dulu, secara dinamis:
   - `left_spbu` — jika ada SPBU dan posisinya setelah titik bongkar
   - `unloaded` — jika ada titik bongkar (`drv_dest_code` terisi)
   - `loaded` — jika rute tidak punya titik bongkar (mis. water tanker sirkular)
4. Kalau event terakhir belum sesuai syarat → **`ValidationException` dengan key `incomplete_co_tracking`** → inilah yang memicu tombol "Minta Approval Dispatcher" di Android, mengarah ke alur **Force-Close Request** (chapter [06](06-force-close-request.md)).
5. Validasi geofence 200 m terhadap pool.
6. Transisi `in_progress → closed`, stempel `drv_date_end` + `meta.drv_closed_at`, insert `SpkEvent` (`scan_close`).
7. **Writeback fire-and-forget** ke RCM: `tr_kp_order_DN.status_co_tracking = 1`. Kalau koneksi ke RCM gagal saat ini, SPK tetap `closed` di sisi Driver_Hub — hanya warning yang dicatat di log. Pemulihan lewat Artisan command `drvhub:resync-co-tracking` (chapter [11](11-audit-log-background-jobs.md)).

## Ringkasan alur lengkap (tanpa SPBU)

```
scan_open (POOL) → arrived_pabrik → loaded [+bukti] → arrived_depo → unloaded [+bukti] → scan_close (POOL)
```

## Ringkasan alur lengkap (dengan SPBU)

```
scan_open (POOL) → arrived_pabrik → loaded [+bukti] → arrived_spbu → [submit BBM] → left_spbu
                                                                                            ↓
                                                            arrived_depo → unloaded [+bukti] → scan_close (POOL)
```

## Kadaluarsa (expired)

SPK dengan status `issued` yang lewat `SpkMeta.drv_expires_at` tanpa pernah di-scan-open otomatis dianggap `expired` — dideteksi saat percobaan scan-open, dan dibersihkan berkala oleh command `drvhub:expire-spk` (lihat chapter 11).
