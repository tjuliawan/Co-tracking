# Referensi API (Mobile Driver)

> **Audience:** developer Android. Chapter ini menggantikan `docs/API.md` lama yang sudah tidak sesuai implementasi (dokumen lama memakai istilah `work-orders`/`delivery` yang tidak lagi dipakai kode saat ini — endpoint aktual berbasis `/spk`).

**Base path:** `/api/v1/driver-hub`
**Content-Type:** `application/json` (kecuali endpoint upload file, `multipart/form-data`)
**Auth:** header `Authorization: Bearer <token>` untuk semua endpoint protected (lihat chapter [01](01-autentikasi.md))

## 0. Konvensi

### Amplop respons standar

```json
{ "success": true, "data": { ... }, "message": "...", "errors": null }
```

Gagal:

```json
{ "success": false, "data": null, "message": "Pesan error", "errors": { "field": ["..."] } }
```

Validation error Laravel bawaan (HTTP 422) mengikuti bentuk `{ "message": "...", "errors": { "field": [...] } }` — Android perlu menangani kedua bentuk.

### Rate limit

| Grup | Limit |
|---|---|
| Public lookup (`companies`, `branches`) | 60 request/menit/IP |
| `auth/register`, `auth/login` | 10 request/menit/IP |
| Semua endpoint protected | 120 request/menit/user |

## 1. Lookup (public)

| Method | Path | Query | Deskripsi |
|---|---|---|---|
| GET | `/companies` | – | Daftar company aktif dari RCM (`ms_company`) |
| GET | `/branches` | `company_code` (wajib) | Daftar cabang aktif milik company tsb (`ms_cabang`) |

```json
// GET /companies
{ "success": true, "data": [{ "company_code": "HGS", "company_desc": "HGS Group" }] }

// GET /branches?company_code=HGS
{ "success": true, "data": [{ "cab_code": "JKT01", "cab_desc": "Jakarta Pusat", "cab_compcode": "HGS", "cab_add_city": "Jakarta" }] }
```

## 2. Cek Update Aplikasi (public)

Dicek di splash screen Android, **sebelum** login. Detail lengkap fitur ini (upload rilis, alur download+install, konfigurasi build) ada di chapter [14](14-rilis-apk-in-app-update.md).

| Method | Path | Deskripsi |
|---|---|---|
| GET | `/app-version` | Ambil data rilis APK terbaru yang terdaftar (dibandingkan Android terhadap `BuildConfig.VERSION_CODE`) |

```json
// GET /app-version — ada rilis terdaftar
// apk_url = persis "Download URL" yang diisi admin saat upload rilis (chapter 14)
// — file APK-nya di-host di luar Driver_Hub (server statis sendiri/cloud storage),
// bukan disimpan oleh aplikasi ini.
{ "success": true, "data": {
  "version_code": 3, "version_name": "1.2.0",
  "apk_url": "https://cdn-kamu.com/releases/coatracking-v3-1.2.0.apk",
  "release_notes": "Perbaikan bug scanner kamera, tambah fitur X.",
  "force_update": false
} }

// GET /app-version — belum ada rilis terdaftar sama sekali
{ "success": true, "data": null, "message": "Belum ada rilis APK terdaftar." }
```

## 3. Auth

### `POST /auth/register` (public)

```json
{
  "company_code": "HGS",
  "rec_areacode": "JKT01",
  "usr_loginname": "driver5",
  "usr_loginemail": "driver5@hgs.co.id",
  "password": "rahasia123",
  "password_confirmation": "rahasia123"
}
```

Validasi: cabang harus aktif dan benar-benar milik company yang dikirim. Akun langsung dibuat `rec_status=1`, role `driver` — **tidak** ada tahap pending untuk driver (beda dengan register dispatcher di web).

Response 201: `{ "data": { "id": 9, "usr_loginname": "driver5" } }`

### `POST /auth/login` (public)

```json
{ "usr_loginname": "driver1", "password": "password" }
```

> Driver **tidak perlu** kirim company/branch saat login — area diambil dari `rec_areacode` yang tersimpan di akun.

Response 200:
```json
{
  "success": true,
  "data": {
    "token": "01J5W2K3...ULID+random16",
    "user": {
      "id": 5, "usr_loginname": "driver1", "usr_loginemail": "budi@hgs.co.id",
      "usr_rolecode": "driver", "rec_status": 1,
      "rec_areacode": "JKT01", "rec_comcode": "Jakarta Pusat",
      "usr_fullname": "Budi Setiawan", "is_password_expired": false
    }
  },
  "message": "Login sukses."
}
```

Error: `401` username/password salah · `403` akun nonaktif atau bukan role driver.

### `GET /auth/me` (protected) — payload `data` sama seperti `user` di atas.

### `POST /auth/logout` (protected) — set `auth_token = null` di server. Android wajib hapus token lokal juga.

### `POST /auth/update-password` (protected)

```json
{ "new_password": "passwordBaru123" }
```

## 4. SPK

Semua endpoint di bawah **protected**.

### `GET /spk` — daftar SPK milik driver login

Query opsional: `status` (`issued`/`accepted`/`in_progress`/`closed`/`expired`/`cancelled`). **Tanpa** query `status`, SPK berstatus `issued` **disembunyikan** — driver baru "melihat" SPK setelah scan-open. Diurutkan `drv_spk_date DESC`, limit 100.

### `GET /spk/{code}` — detail SPK

Termasuk relasi lengkap: `driver`, `items`, `meta.pool`, `fromLonglat`/`destLonglat`, `route` (dengan effective points), `routeOverrides`, `events` (urut waktu), `bbmLogs`, **`closeRequest`** (permintaan force-close terbaru, jika ada).

Bentuk objek SPK (`SpkResource`, field kunci):

```json
{
  "id": 12,
  "drv_spk_code": "SPK-...",
  "drv_tr_dn_finalcode": "DN-...",
  "drv_status": "in_progress",
  "drv_wajib_bbm": true,
  "drv_nomor_rekening": null,
  "rcm_snapshot": { "driver_code": "...", "typetruck": "...", "uj_value": 150000, "...": "..." },
  "driver": { "id": 5, "usr_loginname": "driver1" },
  "from": { "drv_code_longlat": "PABRIK01", "drv_codedesc": "PABRIK", "latitude": -6.23, "longitude": 107.01 },
  "dest": { "drv_code_longlat": "DEPO01", "...": "..." },
  "route": {
    "route_vhcl_code": "JKT-CBTG",
    "points": [{ "index": 0, "longlat": { "...": "..." } }],
    "has_fuel_stop": true,
    "fuel_stops": [{ "...": "..." }],
    "spbu_after_depo": false
  },
  "meta": {
    "qr_token": "01J5...", "manual_code": "47218390",
    "expires_at": "2026-07-13T16:00:00+07:00",
    "allow_reassign": false,
    "scan_point_is_origin": false,
    "pool": { "...": "..." }
  },
  "events": [{ "event": "loaded", "surat_jalan_no": "SJ-001", "distance_m": 45.2, "created_at": "..." }],
  "items": [{ "drv_product_code": "AMDK19", "drv_qty_plan": 30, "...": "..." }],
  "close_request": { "id": 3, "drv_status": "pending", "drv_last_event": "arrived_depo", "...": "..." },
  "bbm_logs": [{ "drv_spbu_code": "SPBU01", "drv_liter": 40, "drv_approval_status": "pending", "...": "..." }]
}
```

> `scan_point_is_origin` di `meta` = true berarti titik scan sama dengan titik muat (rute water tanker) — Android skip step "Sampai Pabrik". Lihat chapter [04](04-water-tanker.md).

### `POST /spk/scan-open` — klaim SPK di pool

```json
{ "qr_token": "01J5...", "manual_code": null, "latitude": -6.183, "longitude": 106.945, "vehicle_code": null }
```

`qr_token` **atau** `manual_code` minimal salah satu wajib. Response 200, `idempotent: true` kalau driver sama scan ulang SPK yang sudah diklaim. Lihat detail state machine di chapter [03](03-siklus-hidup-spk.md) §1.

### `POST /spk/{code}/event` — konfirmasi checkpoint lapangan

```json
{
  "event": "loaded",
  "latitude": -6.232, "longitude": 107.012,
  "note": null,
  "surat_jalan_no": "SJ-001/V/26",
  "tanda_terima_no": null,
  "qty_full": 30, "qty_empty": 0
}
```

`event` ∈ `arrived_pabrik, loaded, arrived_spbu, left_spbu, arrived_depo, unloaded` (scan_open/scan_close punya endpoint sendiri). `surat_jalan_no` wajib untuk `loaded`, `tanda_terima_no` wajib untuk `unloaded`. Urutan & prasyarat lengkap: chapter [03](03-siklus-hidup-spk.md) §2.

Response sukses menyertakan `distance_m` (jarak driver ke titik referensi) dan `idempotent` (true kalau event yang sama sudah tercatat sebelumnya — bukan error).

### `POST /spk/{code}/event/{eventId}/proof` — upload bukti (multipart)

```
file: <image jpg/jpeg/png/webp, maks 8MB>
type: photo | signature
```

> Validasi pakai `mimes` (ekstensi/Content-Type), bukan `image` (finfo) — karena akses lewat tunnel (Cloudflare/ngrok) + PHP built-in server kadang membuat multipart body terbaca sebagai `application/octet-stream` oleh finfo. Validasi mime lanjutan tetap dilakukan di `StoreSpkProofService`.

### `POST /spk/{code}/scan-close` — tutup SPK di pool

```json
{ "qr_token": "01J5...", "latitude": -6.183, "longitude": 106.945, "note": null, "nomor_rekening": null }
```

Jika CO tracking belum lengkap, response 422 menyertakan `"error_type": "incomplete_co_tracking"` — inilah sinyal bagi Android untuk menawarkan tombol **"Minta Approval Dispatcher"** (lihat chapter [06 — Force-Close Request](06-force-close-request.md)).

### `POST /spk/{code}/bbm` — submit pengisian BBM

```json
{ "spbu_code": "SPBU01", "jenis_bbm": "solar", "liter": 40.5, "harga_per_liter": 6800, "km_meter": 125340 }
```

`jenis_bbm` ∈ `solar, pertalite, pertamax, dex`. Harus dipanggil setelah event `arrived_spbu` dan sebelum `left_spbu`. Detail: chapter [05](05-bbm.md).

### `POST /spk/{code}/locations` — batch GPS tracking

```json
{ "points": [
  { "lat": -6.230, "lng": 107.010, "accuracy": 8.0, "speed": 12.5, "recorded_at": "2026-07-13T10:24:00+07:00" }
] }
```

Maksimum 300 titik per batch. Response: `{ "success": true, "message": "Tracking batch tersimpan." }`.

### `POST /spk/{code}/close-request` — ajukan force-close (baru)

```json
{ "reason": "Sudah sampai pool, lupa geser tombol bongkar", "latitude": -6.183, "longitude": 106.945, "nomor_rekening": null }
```

Idempoten — kalau sudah ada permintaan `pending`, request baru mengembalikan yang sudah ada, bukan membuat duplikat. Detail penuh: chapter [06](06-force-close-request.md).

### `GET /spk/{code}/close-request/status` — poll status permintaan force-close

```json
{ "success": true, "data": {
  "id": 3, "drv_spk_code": "SPK-...", "drv_status": "approved",
  "drv_last_event": "arrived_depo", "drv_reject_reason": null,
  "drv_approved_by": "dispatcher1", "drv_approved_at": "2026-07-13T15:02:00+07:00",
  "created_at": "2026-07-13T14:55:00+07:00"
} }
```

## 5. HTTP status codes

| Code | Arti |
|---|---|
| 200 | OK |
| 201 | Created (register, event, proof, bbm, close-request baru) |
| 401 | Kredensial salah |
| 403 | Akun nonaktif / bukan pemilik resource / bukan role yang sesuai |
| 404 | SPK/resource tidak ditemukan |
| 422 | Validasi gagal (lihat bentuk khusus di §0) |
| 429 | Rate limit terlampaui |
| 500 | Server error |

## 6. Ringkasan endpoint

| Method | Path | Auth | Chapter terkait |
|---|---|---|---|
| GET | `/companies` | public | [01](01-autentikasi.md) |
| GET | `/branches` | public | [01](01-autentikasi.md) |
| GET | `/app-version` | public | [14](14-rilis-apk-in-app-update.md) |
| POST | `/auth/register` | public | [01](01-autentikasi.md) |
| POST | `/auth/login` | public | [01](01-autentikasi.md) |
| POST | `/auth/logout` | bearer | [01](01-autentikasi.md) |
| GET | `/auth/me` | bearer | [01](01-autentikasi.md) |
| POST | `/auth/update-password` | bearer | [01](01-autentikasi.md) |
| GET | `/spk` | bearer | [03](03-siklus-hidup-spk.md) |
| GET | `/spk/{code}` | bearer | [03](03-siklus-hidup-spk.md) |
| POST | `/spk/scan-open` | bearer | [03](03-siklus-hidup-spk.md) |
| POST | `/spk/{code}/scan-close` | bearer | [03](03-siklus-hidup-spk.md) |
| POST | `/spk/{code}/event` | bearer | [03](03-siklus-hidup-spk.md) |
| POST | `/spk/{code}/event/{eventId}/proof` | bearer | [03](03-siklus-hidup-spk.md) |
| POST | `/spk/{code}/bbm` | bearer | [05](05-bbm.md) |
| POST | `/spk/{code}/locations` | bearer | [03](03-siklus-hidup-spk.md) |
| POST | `/spk/{code}/close-request` | bearer | [06](06-force-close-request.md) |
| GET | `/spk/{code}/close-request/status` | bearer | [06](06-force-close-request.md) |
