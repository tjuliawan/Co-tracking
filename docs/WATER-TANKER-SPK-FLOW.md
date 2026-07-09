# SPK Water Tanker — Flow & Analisis Lapangan

> Dokumen ini menjelaskan cara sistem CO Tracking membaca, memproses, dan memvalidasi
> SPK untuk unit **Water Tanker** (kendaraan tangki air), beserta analisis berbagai
> kemungkinan kondisi di lapangan.

---

## 1. Definisi & Perbedaan vs Rute Reguler

### Rute Reguler
```
POOL → PABRIK (muat) → [SPBU?] → DEPO (bongkar) → POOL
```
- Titik scan (buka/tutup): **POOL**
- Titik muat: **PABRIK**
- Titik bongkar: **DEPO**
- Driver harus pergi ke pabrik dulu sebelum muat (`arrived_pabrik`)

### Rute Water Tanker
```
PABRIK_A (scan=muat) → [SPBU?] → PABRIK_B (bongkar) → PABRIK_A (kembali)
```
- Titik scan (buka/tutup): **PABRIK** (titik muat itu sendiri)
- Titik muat: **PABRIK** (sama dengan titik scan)
- Titik bongkar: **PABRIK lain** (bukan DEPO)
- Driver **tidak** perlu `arrived_pabrik` karena sudah berada di titik muat

---

## 2. Struktur Data Water Tanker

### Table `drv_ms_route` — Template Rute
| point | Contoh | Codedesc | Keterangan |
|-------|--------|----------|------------|
| point1 | PABRIK_LIDO | PABRIK | Titik scan buka/tutup + titik muat |
| point2 | PABRIK_LIDO | PABRIK | Duplikat point1 (sering terjadi) |
| point3 | PABRIK_CIHERANG | PABRIK | Titik bongkar / tujuan pengiriman |
| point4 | SPBU_CIHERANG | SPBU | Pengisian BBM (opsional) |
| point5 | PABRIK_LIDO | PABRIK | Titik kembali |
| point6 | — | — | Kosong |

### Table `drv_tr_spk_h` — Per-SPK
| Kolom | Nilai (contoh) | Keterangan |
|-------|---------------|------------|
| `drv_from_code` | `PABRIK_LIDO` | Titik muat (auto-detect: PABRIK pertama di rute) |
| `drv_dest_code` | `PABRIK_CIHERANG` | Titik bongkar (auto-detect: PABRIK pertama ≠ asal) |
| `drv_route_vhcl_code` | `LIDO-CHRG-WT` | Kode master rute |

### Table `drv_tr_spk_meta` — Metadata
| Kolom | Nilai | Keterangan |
|-------|-------|------------|
| `drv_pool_dest_code` | `PABRIK_LIDO` | Titik scan (fallback ke point1 bila tidak ada POOL) |

---

## 3. Flag-Flag Kunci (Flags)

Sistem menghitung 4 flag saat runtime. Kombinasinya menentukan flow yang dijalankan.

| Flag | Cara Hitung | Water Tanker (Contoh) | Makna |
|------|-------------|----------------------|-------|
| `scan_point_is_origin` | `pool_dest_code == drv_from_code` | **TRUE** | Driver sudah di titik muat saat scan open → skip `arrived_pabrik` |
| `has_dest` | `drv_dest_code != null` | **TRUE** | Ada titik bongkar → `unloaded` wajib sebelum scan close |
| `has_fuel_stop` | Ada SPBU di effective route | TRUE / FALSE | Ada/tidaknya stop SPBU |
| `spbu_after_dest` | Posisi SPBU > posisi **drv_dest_code** di rute | **TRUE** (SPBU di pos 4, dest di pos 3) | SPBU setelah tujuan → Cabang C |

> **Prinsip desain:** Sistem membaca **urutan posisi titik di `drv_ms_route`**,
> bukan codedesc. `drv_codedesc` hanya dipakai untuk SPBU (karena SPBU selalu
> identik "isi BBM"). Untuk from/dest, posisi di route adalah sumber kebenaran.

---

## 4. Auto-Deteksi saat Import (Posisional)

Controller `importFromRcmForm()` membaca titik rute berdasarkan **posisi indeks**,
bukan codedesc:

```
point1  → autoPool  (titik scan buka/tutup — apapun tipenya)
point2  → autoFrom  (titik muat/origin — apapun tipenya)
point3+ → iterasi: pertama yang bukan SPBU dan berbeda dari pool & from → autoDest
```

**Contoh rute:** `PABRIK_LIDO(1) → PABRIK_LIDO(2) → PABRIK_CIHERANG(3) → SPBU(4) → PABRIK_LIDO(5)`

| Variable | Nilai | Cara |
|----------|-------|------|
| autoPool | PABRIK_LIDO | point1 |
| autoFrom | PABRIK_LIDO | point2 |
| autoDest | PABRIK_CIHERANG | point3: bukan SPBU, berbeda dari LIDO ✓ |

**Contoh rute reguler:** `POOL(1) → PABRIK(2) → SPBU(3) → DEPO(4) → POOL(5)`

| Variable | Nilai | Cara |
|----------|-------|------|
| autoPool | POOL | point1 |
| autoFrom | PABRIK | point2 |
| autoDest | DEPO | point4: SPBU di-skip, DEPO berbeda dari pool/from ✓ |

---

## 5. State Machine — Flow per Skenario

### Skenario A — Water Tanker Tanpa SPBU
> Rute: `PABRIK_LIDO → PABRIK_CIHERANG → PABRIK_LIDO`
> Flags: `scan_point_is_origin=T, has_dest=T, has_fuel=F`

```
[Dispatcher] Import SPK
      ↓
[Driver] Scan QR di PABRIK_LIDO
      ↓ event: scan_open (geofence: PABRIK_LIDO ±200m)
      ↓ status: issued → accepted
      ↓
[Driver] Selesai isi tangki (di PABRIK_LIDO)
      ↓ event: loaded (geofence: PABRIK_LIDO ±200m)
      ↓ wajib: surat jalan + foto
      ↓ status: accepted → in_progress
      ↓
[Driver] Tiba di PABRIK_CIHERANG
      ↓ event: arrived_depo (geofence: PABRIK_CIHERANG ±200m)
      ↓
[Driver] Selesai bongkar di PABRIK_CIHERANG
      ↓ event: unloaded (geofence: PABRIK_CIHERANG ±200m)
      ↓ wajib: tanda terima + foto
      ↓
[Driver] Kembali ke PABRIK_LIDO, scan QR
      ↓ event: scan_close (geofence: PABRIK_LIDO ±200m)
      ↓ status: in_progress → closed
      ↓
[RCM] status_co_tracking = 1 (writeback otomatis)
```

---

### Skenario B — Water Tanker Dengan SPBU, SPBU Setelah Tujuan (Kasus Screenshot)
> Rute: `PABRIK_LIDO(1) → PABRIK_LIDO(2) → PABRIK_CIHERANG(3) → SPBU(4) → PABRIK_LIDO(5)`
> Flags: `scan_point_is_origin=T, has_dest=T, has_fuel=T, spbu_after_dest=T → Cabang C`

Sistem membaca posisi: SPBU di index 4, tujuan (Ciherang) di index 3 → SPBU *setelah* tujuan.
Driver bongkar di Ciherang **dulu**, baru isi BBM di SPBU dalam perjalanan pulang.

```
scan_open (PABRIK_LIDO)
      ↓
loaded (PABRIK_LIDO) — isi tangki selesai
      ↓
arrived_depo (PABRIK_CIHERANG) — tiba di tujuan
      ↓
unloaded (PABRIK_CIHERANG) — wajib tanda terima + foto
      ↓
arrived_spbu (SPBU_CIHERANG) — isi BBM dalam perjalanan pulang
      ↓
left_spbu (SPBU_CIHERANG) — wajib submit form BBM
      ↓
scan_close (PABRIK_LIDO)
```

### Skenario B2 — Water Tanker Dengan SPBU, SPBU Sebelum Tujuan
> Rute: `PABRIK_LIDO(1) → PABRIK_LIDO(2) → SPBU(3) → PABRIK_CIHERANG(4) → PABRIK_LIDO(5)`
> Flags: `scan_point_is_origin=T, has_dest=T, has_fuel=T, spbu_after_dest=F → Cabang B`

```
scan_open (PABRIK_LIDO)
      ↓
loaded (PABRIK_LIDO)
      ↓
arrived_spbu (SPBU) — isi BBM sebelum ke tujuan
      ↓
left_spbu (SPBU)
      ↓
arrived_depo (PABRIK_CIHERANG)
      ↓
unloaded (PABRIK_CIHERANG)
      ↓
scan_close (PABRIK_LIDO)
```

---

### Skenario C — Water Tanker Circular (Tanpa Tujuan Bongkar)
> Rute: `PABRIK_LIDO → PABRIK_LIDO → PABRIK_LIDO` (semua kode sama)
> Flags: `scan_point_is_origin=T, has_dest=F, has_fuel=F`
> Contoh kasus: distribusi air internal, kembali ke titik asal tanpa pengiriman ke luar

```
scan_open (PABRIK_LIDO)
      ↓
loaded (PABRIK_LIDO) — selesai isi/muat
      ↓
scan_close (PABRIK_LIDO) — langsung close, tidak ada bongkar
```

Auto-deteksi `autoDest` gagal menemukan titik berbeda → `drv_dest_code = null` →
`has_dest = false` → `validLastEvent = 'loaded'` di scan close.

> **Tidak ada** wajib tanda terima, tanda terima, atau foto bongkar.

---

### Skenario D — Water Tanker dari POOL (Rute Campuran)
> Rute: `POOL_X → PABRIK_LIDO → PABRIK_CIHERANG → POOL_X`
> Flags: `scan_point_is_origin=F, has_dest=T, has_fuel=F`
> Kasus ini lebih menyerupai rute reguler, hanya saja tujuan adalah PABRIK bukan DEPO

```
scan_open (POOL_X)
      ↓
arrived_pabrik (PABRIK_LIDO) ← ada step ini karena scan_point_is_origin=FALSE
      ↓
loaded (PABRIK_LIDO)
      ↓
arrived_depo (PABRIK_CIHERANG) — geofence ke drv_dest_code karena tidak ada DEPO di rute
      ↓
unloaded (PABRIK_CIHERANG)
      ↓
scan_close (POOL_X)
```

---

### Ringkasan Matrix Skenario

| Skenario | scan_point_is_origin | has_dest | has_fuel | valid_last_event | Butuh Bukti Bongkar |
|----------|---------------------|----------|----------|-----------------|---------------------|
| A — Tanpa SPBU | TRUE | TRUE | FALSE | unloaded | Ya (tanda terima + foto) |
| B — Dengan SPBU | TRUE | TRUE | TRUE | unloaded | Ya |
| C — Circular | TRUE | FALSE | FALSE | loaded | Tidak |
| D — Dari POOL | FALSE | TRUE | FALSE | unloaded | Ya |
| D+SPBU | FALSE | TRUE | TRUE | unloaded | Ya |

---

## 6. Geofence per Event

Radius validasi: **200 meter** dari titik referensi.

| Event | Titik Referensi | Cara Resolve |
|-------|----------------|--------------|
| `scan_open` | Pool/Scan Point | `drv_pool_dest_code` → `drv_tr_longlat` |
| `arrived_pabrik` | Titik Muat | PABRIK pertama di effective route |
| `loaded` | Titik Muat | PABRIK pertama di effective route |
| `arrived_spbu` | SPBU | SPBU pertama di effective route |
| `left_spbu` | SPBU | SPBU pertama di effective route |
| `arrived_depo` | Titik Bongkar | DEPO di route; jika tidak ada → `drv_dest_code` langsung |
| `unloaded` | Titik Bongkar | Sama seperti `arrived_depo` |
| `scan_close` | Pool/Scan Point | `drv_pool_dest_code` → `drv_tr_longlat` |

> **Untuk water tanker** `arrived_depo` dan `unloaded` menggunakan fallback ke
> `drv_dest_code` karena tidak ada titik codedesc `DEPO` dalam rute.

---

## 7. Analisis Kemungkinan Masalah di Lapangan

### 7.1 SPBU Posisinya Ditentukan dari Urutan Route ✅ Sudah Diperbaiki

**Sebelumnya:** `routeSpbuAfterDepo()` hanya mencari codedesc DEPO, sehingga untuk
water tanker (tanpa DEPO), selalu mengembalikan `false` → SPBU selalu diprioritaskan
sebelum tujuan meski secara rute fisik SPBU muncul setelah.

**Sekarang:** `routeSpbuAfterDepo()` membandingkan posisi SPBU vs posisi `drv_dest_code`
(bukan codedesc DEPO). Berlaku untuk semua tipe rute.

| Rute | Posisi SPBU | Posisi Dest | Cabang |
|------|-------------|-------------|--------|
| PABRIK→PABRIK(dest)→SPBU→kembali | 4 | 3 | C ✓ (bongkar dulu, SPBU pulang) |
| PABRIK→SPBU→PABRIK(dest)→kembali | 3 | 4 | B ✓ (SPBU dulu, baru bongkar) |
| POOL→PABRIK→DEPO(dest)→SPBU→POOL | 4 | 3 | C ✓ (reguler tetap benar) |
| POOL→PABRIK→SPBU→DEPO(dest)→POOL | 3 | 4 | B ✓ (reguler tetap benar) |

---

### 7.2 Dua Tujuan Bongkar dalam Satu Trip

**Situasi:** Satu tangki air dikirim ke dua pabrik berbeda dalam satu SPK.
Contoh: Lido → Ciherang A → Ciherang B → kembali Lido.

**Perilaku sistem saat ini:** Hanya satu `drv_dest_code` per SPK. Sistem hanya
mengenal satu titik bongkar. Driver bisa input event `arrived_depo`/`unloaded`
hanya sekali.

**Alternatif yang perlu diputuskan:**
- Opsi 1: Buat **2 SPK terpisah** untuk 2 tujuan (direkomendasikan untuk data bersih)
- Opsi 2: Tambah kolom `drv_dest_code_2`, `drv_dest_code_3` di `drv_tr_spk_h`
- Opsi 3: Gunakan `drv_tr_spk_items` sebagai proxy tujuan per item produk

**Saat ini sistem tidak mendukung multi-tujuan dalam satu SPK.**

---

### 7.3 Driver di Luar Radius Geofence

**Situasi:** GPS HP driver tidak presisi (bisa meleset 50–300m), atau titik
koordinat di master longlat belum akurat.

**Perilaku sistem:** Validasi geofence 200m diaktifkan secara default.
Config: `driverhub.enforce_geofence = true`.

**Mitigasi yang tersedia:**
1. Dispatcher bisa mengajukan **route override** per-SPK untuk mengganti titik
   referensi ke koordinat yang lebih akurat tanpa mengubah template master rute
2. Admin bisa nonaktifkan geofence via `config('driverhub.enforce_geofence', false)`
   untuk testing
3. Radius bisa disesuaikan via konstanta `SpkEventService::FIELD_RADIUS_METERS`

---

### 7.4 SPBU Tidak Terdaftar di Master Rute tapi Driver Perlu Isi BBM

**Situasi:** Rute template tidak mencantumkan SPBU, tapi di lapangan driver
mengisi BBM karena kehabisan.

**Perilaku sistem saat ini:** Tanpa SPBU di rute, `has_fuel_stop = false`,
event `arrived_spbu`/`left_spbu` tidak bisa dipanggil (state machine menolak).

**Alternatif:**
- Driver lapor via catatan di event `scan_close`
- Dispatcher bisa membuat **route override** untuk menambah titik SPBU
- Atau BBM dicatat di luar sistem CO Tracking (form BBM terpisah di RCM)

---

### 7.5 Titik Muat dan Titik Bongkar di Lokasi yang Sama (Circular Sempurna)

**Situasi:** Semua titik di rute punya kode longlat yang sama.
Contoh ekstrem: internal transfer di compound pabrik yang sama.

**Perilaku sistem:** Auto-deteksi `autoDest` gagal menemukan titik berbeda →
`drv_dest_code = null` → `has_dest = false` → Skenario C (circular tanpa bukti bongkar).

**Dampak:** Tidak ada validasi tanda terima dan foto. Cocok untuk skenario
distribusi internal tanpa perlu bukti penyerahan formal.

---

### 7.6 Driver Scan Close sebelum Sampai di Titik Bongkar

**Situasi:** Driver mencoba scan close padahal belum `unloaded`.

**Perilaku sistem:**
- `ScanCloseSpkService` cek `lastEvent.drv_event`
- Jika `has_dest = true`: wajib `unloaded` sebelum scan close
- Jika tidak: throw `ValidationException` dengan pesan jelas
- **Android juga tidak menampilkan tombol scan close** sampai step `unloaded`
  selesai — double protection

---

### 7.7 Writeback RCM Gagal saat Scan Close

**Situasi:** Jaringan antara server CO Tracking dan RCM putus saat scan close.

**Perilaku sistem:** Scan close **tetap sukses** di sisi CO Tracking (main DB).
Writeback `status_co_tracking = 1` ke RCM dilakukan di luar transaction utama
(fire-and-forget). Jika gagal, hanya log warning yang dicatat.

**Dampak:** SPK tercatat closed di CO Tracking, tapi `status_co_tracking` di
`tr_kp_order_DN` tetap `0`. Kasir RCM tidak bisa proses.

**Mitigasi:**
```bash
# Jalankan Artisan command resync untuk retry baris yang gagal
php artisan driverhub:resync-co-tracking
```

---

### 7.8 Route Override untuk Water Tanker

**Situasi:** Di lapangan, tujuan berubah. Driver harus ke Ciherang B, bukan Ciherang A.

**Mekanisme yang tersedia:**
1. SPV/Dispatcher buat **route override** di web panel
2. Override diajukan dengan titik baru (Ciherang B)
3. SPV approve → `SpkRouteOverride.drv_override_status = 'approved'`
4. `effectiveRoutePoints()` otomatis substitusi Ciherang A → Ciherang B
5. Geofence `arrived_depo`/`unloaded` otomatis menggunakan koordinat Ciherang B

**Tidak perlu buat SPK baru** — override berlaku per-SPK tanpa mengubah template master.

---

## 8. Validasi Bukti (Proof) per Skenario

| Event | Field Wajib | Wajib Foto | Kondisi |
|-------|-------------|-----------|---------|
| `loaded` | `surat_jalan_no` | Ya (≥1 foto) | Selalu untuk water tanker |
| `left_spbu` | — | Tidak (tapi form BBM wajib submit) | Hanya jika has_fuel=true |
| `unloaded` | `tanda_terima_no` | Ya (≥1 foto) | Hanya jika has_dest=true |
| `scan_close` | — | Tidak | Selalu |

> Skenario C (circular, has_dest=false): hanya `loaded` yang butuh surat jalan + foto.
> Tidak ada validasi tanda terima atau bukti bongkar.

---

## 9. Diagram Flags → Flow

```
Import SPK
    │
    ├─ scan_point_is_origin?
    │   ├─ TRUE  → setelah scan_open langsung loaded (skip arrived_pabrik)
    │   └─ FALSE → setelah scan_open perlu arrived_pabrik dulu
    │
    └─ has_dest?
        ├─ FALSE → setelah loaded langsung scan_close
        │           (Skenario C: circular/tanpa tujuan)
        │
        └─ TRUE  → has_fuel_stop?
                    ├─ FALSE → loaded → arrived_depo → unloaded → scan_close
                    │           (Skenario A)
                    │
                    └─ TRUE  → (spbu_after_depo selalu FALSE untuk water tanker)
                                loaded → arrived_spbu → left_spbu
                                       → arrived_depo → unloaded → scan_close
                                (Skenario B — SPBU "didahulukan" oleh state machine)
```

---

## 10. Checklist Konfigurasi Water Tanker

Sebelum dispatch SPK water tanker, pastikan:

- [ ] Master rute sudah terdaftar di `drv_ms_route` dengan semua titik terisi
- [ ] Titik scan (point1) memiliki koordinat GPS yang akurat
- [ ] Titik tujuan bongkar (PABRIK_B) memiliki koordinat GPS yang akurat
- [ ] Jika ada SPBU: titik SPBU terdaftar di longlat dengan `drv_codedesc = 'SPBU'`
- [ ] `drv_from_code` dan `drv_dest_code` di SPK terisi benar (cek di detail SPK setelah import)
- [ ] `scan_point_is_origin` = true di response API (bisa dicek di tab Network app)
- [ ] Driver sudah punya akun aktif dan ter-mapping ke `rcm_drv_id`

---

## 11. Limitasi Saat Ini & Roadmap

| Limitasi | Status | Solusi |
|----------|--------|--------|
| SPBU posisi ditentukan codedesc bukan urutan route | ✅ **Diperbaiki** | `routeSpbuAfterDepo()` kini pakai posisi `drv_dest_code` |
| Auto-deteksi from/dest pakai codedesc PABRIK/DEPO | ✅ **Diperbaiki** | Import form & geofence kini posisional (point2=from, iterate=dest) |
| Hanya 1 tujuan bongkar per SPK | ⚠️ Open | Opsi: SPK terpisah per tujuan, atau kolom `drv_dest_code_2` |
| Rute banyak PABRIK berbeda: hanya deteksi pertama sebagai dest | ⚠️ Open | Tambah UI dropdown "ganti tujuan" di form import |
| Writeback RCM fire-and-forget | ⚠️ Open | Artisan `driverhub:resync-co-tracking` + cron job |

---

*Dokumen ini dibuat berdasarkan analisis kode `SpkEventService`, `ScanCloseSpkService`,
`ImportSpkFromRcmService`, `DispatcherTripController`, `Spk` model, dan `DeliveryDetailActivity` (Android).*
