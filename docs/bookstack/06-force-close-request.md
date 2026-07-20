# Force-Close Request ("Selesai dengan Catatan")

> **Status:** fitur produksi — migrasi, model, controller, view dispatcher, dan implementasi Android sudah lengkap dan konsisten satu sama lain (terakhir disinkronkan: alasan driver wajib diisi di API **dan** di dialog Android).

## Latar belakang masalah

Driver kadang sudah kembali ke pool secara fisik, tapi checkpoint CO tracking di lapangan **belum lengkap** — misalnya lupa geser tombol `unloaded` di depo, atau sinyal terputus saat submit event terakhir. Karena tripcost driver mensyaratkan SPK benar-benar `closed`, driver butuh jalan keluar resmi selain scan-close normal.

Fitur **Force-Close Request** memberi driver cara resmi meminta dispatcher menutup SPK-nya, lengkap dengan alasan wajib dan bukti posisi GPS. Hasilnya **bukan** disamakan begitu saja dengan penyelesaian normal — SPK yang ditutup lewat jalur ini ditandai secara permanen sebagai "selesai dengan catatan" (`drv_close_type = request`), berbeda dari SPK yang benar-benar tuntas checkpoint-nya (`drv_close_type = normal`). Penanda ini terlihat di seluruh UI dispatcher dan ikut terbawa ke API, sehingga sistem/proses downstream (termasuk tripcost) bisa membedakan keduanya.

## Model data

### Tabel `drv_tr_spk_close_request` (model `SpkCloseRequest`)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `drv_spk_code` | varchar(40) | SPK terkait |
| `drv_driver_id` | bigint, nullable | Driver pengaju |
| `drv_reason` | varchar(500), **wajib** | Alasan yang ditulis driver — divalidasi `required` di API sejak fitur ini disinkronkan dengan dialog Android |
| `drv_last_event` | varchar(40), nullable | Checkpoint terakhir yang berhasil tercatat sebelum request diajukan |
| `drv_status` | varchar(20), default `pending` | `pending` \| `approved` \| `rejected` |
| `drv_latitude` / `drv_longitude` | decimal(10,7), nullable | Posisi GPS driver saat mengajukan |
| `drv_nomor_rekening` | varchar(50), nullable | Opsional — dibawa driver saat pengajuan |
| `drv_reject_reason` | varchar(500), nullable | Wajib diisi dispatcher saat menolak |
| `drv_approved_by` / `drv_approved_at` | varchar(60) / datetime | Aktor & waktu keputusan |

Migration: `2026_07_09_000001_create_drv_tr_spk_close_request_table.php`.

Relasi: `Spk::closeRequest()` — `hasOne` (latest-of-many), selalu mengekspos permintaan close **terbaru** untuk SPK (approved/rejected/pending, apapun statusnya) — dipakai Android untuk polling/deteksi status.

### Kolom tambahan di `drv_tr_spk_h` (tabel `Spk`)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `drv_close_type` | varchar(20), default `normal` | `normal` (scan-close asli oleh driver) atau `request` (force-close via approval dispatcher) |
| `drv_closed_via_request_id` | bigint, nullable | Referensi logis (tanpa FK constraint) ke `drv_tr_spk_close_request.id` yang benar-benar dipakai menutup SPK ini |

Migration: `2026_07_15_000001_add_close_type_to_drv_tr_spk_h_table.php`.

Relasi: `Spk::closedViaRequest()` — `belongsTo(SpkCloseRequest::class, 'drv_closed_via_request_id')`. **Beda dengan `closeRequest()`**: `closedViaRequest()` hanya terisi kalau SPK ini benar-benar ditutup lewat jalur request (jadi tidak akan "nyangkut" ke request lama yang sempat ditolak lalu SPK-nya ditutup normal via scan-close).

Kenapa perlu 2 kolom terpisah (bukan cukup derive dari relasi `closeRequest`)? Karena `closeRequest()` selalu ambil request *terbaru apapun statusnya* — kalau driver pernah diajukan lalu ditolak, kemudian menyelesaikan SPK secara normal via scan-close, query naif berbasis relasi bisa salah menyimpulkan SPK ini "selesai dengan catatan" padahal tidak. Kolom denormalized yang di-set persis saat SPK ditutup menghindari ambiguitas ini.

## Alur end-to-end

```mermaid
sequenceDiagram
    actor Driver
    participant App as Android App
    participant API as Laravel API
    actor Dispatcher
    participant Web as Web Panel
    participant RCM as RCM_HGS_DUMMY

    Driver->>App: Scan-close di pool, tapi CO tracking belum lengkap
    App->>API: POST /spk/{code}/scan-close
    API-->>App: 422, error_type = "incomplete_co_tracking"
    App->>App: Tampilkan dialog "CO Tracking Belum Selesai"

    Driver->>App: Isi alasan (WAJIB — tombol ditolak kalau kosong) + konfirmasi
    App->>API: POST /spk/{code}/close-request {reason, latitude, longitude, nomor_rekening?}
    API->>API: Validasi reason wajib (422 kalau kosong)
    API->>API: Idempoten — kalau sudah ada request pending, kembalikan yang itu
    API->>API: Catat drv_last_event dari event SPK terakhir
    API-->>App: 201 {status: pending}

    loop Polling tiap 30 detik
        App->>API: GET /spk/{code}/close-request/status
        API-->>App: {status: pending|approved|rejected, ...}
    end

    Dispatcher->>Web: Buka menu "Permintaan Close SPK"
    Dispatcher->>Web: Review alasan, last event, posisi GPS
    alt Approve
        Web->>Web: DB transaction: force-close SPK + drv_close_type=request +\ndrv_closed_via_request_id + insert event scan_close (aktor=dispatcher)
        Web->>RCM: UPDATE status_co_tracking = 1 (fire-and-forget)
        Web-->>App: (polling berikutnya) status = approved
        App->>App: Selesai — trip dianggap tertutup
    else Reject
        Web->>Web: Wajib isi reject_reason (Spk tidak disentuh sama sekali)
        Web-->>App: (polling berikutnya) status = rejected, reject_reason
        App->>App: Tampilkan dialog penolakan — driver bisa coba scan-close ulang
    end
```

## Sisi Driver (Android)

File utama: `Coatracking/app/src/main/java/com/example/coatracking/ui/scan/ScanSpkActivity.kt`.

1. `performScanClose()` memanggil `POST spk/{code}/scan-close`. Kalau backend membalas `error_type = "incomplete_co_tracking"`, `SpkRepository.invokeSpkCall()` menangkapnya sebagai `SpkEventResult.OutOfRange(isIncompleteCoTracking = true)`.
2. `showCloseRequestDialog()` menampilkan dialog dengan `TextInputLayout` + `TextInputEditText` untuk alasan. Tombol positif **tidak** memakai `setPositiveButton { ... }` biasa (yang otomatis menutup dialog) — listener dipasang manual lewat `dialog.setOnShowListener` supaya bisa memvalidasi alasan tidak kosong dan menampilkan `inputLayout.error` tanpa menutup dialog kalau validasi gagal.
3. Setelah alasan terisi, `submitCloseRequest(lat, lng, nomorRekening, reason: String)` memanggil `SpkRepository.createCloseRequest(...)` → `POST spk/{code}/close-request`. Tipe `reason` non-nullable di seluruh rantai (`ScanSpkActivity` → `SpkRepository.createCloseRequest` → `SpkCreateCloseRequestBody`), selaras dengan validasi `required` di backend.
4. `startCloseRequestPolling()` mem-poll `GET spk/{code}/close-request/status` tiap 30 detik dan menampilkan hasil (`showRejectedDialog()` kalau ditolak, atau menutup activity dengan sukses kalau disetujui).
5. Independen dari alur di atas, `DeliveryDetailActivity` juga menampilkan status "Menunggu Persetujuan Dispatcher" kalau field `closeRequest` yang ter-embed pada `SpkDto` (dari `GET /spk/{code}`) berstatus `pending` — jadi driver tetap lihat status ini walau keluar-masuk aplikasi tanpa lewat `ScanSpkActivity`.

## Sisi Driver (API)

| Method | Path | Aksi |
|---|---|---|
| POST | `/api/v1/driver-hub/spk/{code}/close-request` | Ajukan permintaan force-close |
| GET | `/api/v1/driver-hub/spk/{code}/close-request/status` | Poll status permintaan terbaru |

**Aturan `createCloseRequest`** (`SpkController::createCloseRequest`):

- SPK harus milik driver yang login (403 jika bukan).
- SPK **tidak boleh** sudah `closed` (422).
- SPK harus berstatus `accepted` atau `in_progress` (422 jika status lain, mis. `issued`/`cancelled`/`expired`).
- **Idempoten** — jika sudah ada request berstatus `pending` untuk SPK ini, endpoint mengembalikan request yang sudah ada (bukan membuat duplikat), pesan: *"Permintaan close sudah ada dan sedang menunggu persetujuan."*
- `drv_last_event` diisi otomatis dari event SPK terakhir yang tercatat (bukan input dari driver) — jadi dispatcher tahu persis di checkpoint mana driver berhenti.
- Body: `reason` (**wajib**, maks 500 — 422 kalau kosong), `latitude`/`longitude` (wajib), `nomor_rekening` (opsional).

Respons `close_request` juga ikut ter-embed di payload detail SPK (`GET /spk/{code}`, lihat `SpkResource`) sehingga Android bisa mendeteksi status "Menunggu Approval Dispatcher" tanpa polling terpisah kalau sedang membuka detail SPK. Field `drv_close_type` pada `SpkResource` juga ikut diekspos, sehingga status "selesai dengan catatan" bisa dikonsumsi Android di masa depan tanpa perlu request tambahan.

## Sisi Dispatcher (Web)

Menu **Permintaan Close SPK** (`/driver-hub/spk-close-requests`), controller `SpkCloseRequestController`:

| Method | Path | Aksi |
|---|---|---|
| GET | `/driver-hub/spk-close-requests` | Daftar permintaan (filter status, default `pending`; tab pending/approved/rejected/all) |
| POST | `/driver-hub/spk-close-requests/{id}/approve` | Setujui — force-close SPK |
| POST | `/driver-hub/spk-close-requests/{id}/reject` | Tolak (wajib `reject_reason`) |

**Efek samping saat approve** (dalam satu DB transaction):

1. `drv_tr_spk_h.drv_status = 'closed'`, `drv_date_end = now()`, `drv_nomor_rekening` diisi dari data close request
2. `drv_tr_spk_h.drv_close_type = 'request'` dan `drv_closed_via_request_id = <id request ini>` — penanda "selesai dengan catatan"
3. `drv_tr_spk_meta.drv_closed_at` / `drv_close_lat` / `drv_close_lng` di-set dari posisi GPS yang dikirim driver saat mengajukan
4. **Insert `SpkEvent`** baru dengan `drv_event = 'scan_close'`, aktor = **dispatcher** (bukan driver) — catatan `drv_note` mencantumkan alasan dari driver, sehingga riwayat event SPK tetap punya jejak lengkap kenapa trip ditutup
5. `SpkCloseRequest.drv_status = 'approved'`, `drv_approved_by`, `drv_approved_at`
6. Di luar transaksi (fire-and-forget): `RCM.tr_kp_order_DN.status_co_tracking = 1` — kalau gagal, hanya di-log warning (pola yang sama seperti scan-close normal, lihat chapter 03 & 11)

Saat **reject**, `Spk` sama sekali tidak disentuh — hanya `SpkCloseRequest.drv_status = 'rejected'` + `drv_reject_reason`. Driver bisa mencoba lagi (scan-close ulang, atau ajukan close-request baru).

Sebagai pembanding, scan-close **normal** (`ScanCloseSpkService`, dipicu langsung oleh driver di lapangan tanpa lewat approval) secara eksplisit men-set `drv_close_type = 'normal'` — bukan sekadar mengandalkan default kolom — supaya jelas dan tahan terhadap perubahan default di masa depan.

## Distinksi "Selesai Normal" vs "Selesai dengan Catatan" di UI Dispatcher

Begitu SPK ditutup lewat force-close request yang disetujui, badge amber **"Selesai (Catatan)"** muncul otomatis di tiga tempat (satu partial reusable: `partials/close-type-badge.blade.php`, dengan varian tampilan `compact`/`light`/`dark` sesuai konteks):

| Lokasi | Varian | Isi tambahan |
|---|---|---|
| Halaman **SPK Selesai** (`/driver-hub/dashboard/completed`) | `compact` — tag kecil di bawah kode SPK | Tooltip alasan driver saat hover |
| Header hero halaman **detail SPK** | `dark` — pill di atas gradient | — |
| Card **"Alur Status"** di halaman detail SPK | `light` — pill di atas kartu putih | Box info amber terpisah: alasan driver + siapa yang approve + kapan |

Halaman **SPK Selesai** juga punya filter **"Cara Selesai"** (`Semua` / `Normal` / `Via Request (Catatan)`) via query param `close_type`, sehingga dispatcher bisa menyaring SPK yang selesainya "dengan catatan" secara terpisah.

## Kapan fitur ini dipakai vs alternatif lain

| Situasi | Mekanisme yang tepat |
|---|---|
| Driver di pool, checkpoint lapangan belum lengkap | **Force-Close Request** (chapter ini) |
| Tujuan bongkar berubah di lapangan | Route Override (chapter [07](07-override-rute-pembatalan.md)) |
| SPK perlu dibatalkan sepenuhnya (belum berangkat / batal total) | Alur Pembatalan SPK (chapter [07](07-override-rute-pembatalan.md)) |
| Driver salah ditugaskan sebelum scan-open | Reassign driver (chapter [02](02-alur-import-rcm.md) / [03](03-siklus-hidup-spk.md)) |

## Catatan tentang tripcost

Motivasi utama fitur ini: tripcost driver mensyaratkan SPK berstatus `closed`. Perhitungan/gating tripcost **belum ada** di codebase ini (di luar scope DriverHub) — bagian yang sudah disiapkan di sini hanyalah memastikan fakta "closed dengan catatan vs closed normal" tercatat solid (`drv_close_type`) dan terlihat jelas oleh dispatcher, sehingga sistem/proses tripcost di kemudian hari punya sumber kebenaran yang bisa dibaca.
