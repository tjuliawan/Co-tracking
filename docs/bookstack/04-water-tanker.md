# Sub-alur Water Tanker

Water Tanker (kendaraan tangki air) memakai rute yang bentuknya berbeda dari trip reguler, sehingga sistem punya logika deteksi khusus. Chapter ini merangkum flag-flag kunci, skenario lapangan, dan dashboard khusus water tanker.

## Perbedaan vs rute reguler

| | Rute Reguler | Rute Water Tanker |
|---|---|---|
| Bentuk | `POOL → PABRIK (muat) → [SPBU?] → DEPO (bongkar) → POOL` | `PABRIK_A (scan=muat) → [SPBU?] → PABRIK_B (bongkar) → PABRIK_A (kembali)` |
| Titik scan buka/tutup | POOL | PABRIK (titik muat itu sendiri) |
| Titik muat | PABRIK | Sama dengan titik scan |
| Titik bongkar | DEPO | PABRIK lain (bukan DEPO) |
| Step `arrived_pabrik` | Wajib | **Di-skip** — driver sudah berada di titik muat saat scan-open |

## 4 flag runtime yang menentukan flow

| Flag | Cara hitung | Makna |
|---|---|---|
| `scan_point_is_origin` | `pool_dest_code == drv_from_code` | Driver sudah di titik muat saat scan-open → skip `arrived_pabrik` |
| `has_dest` | `drv_dest_code != null` | Ada titik bongkar → `unloaded` wajib sebelum scan-close |
| `has_fuel_stop` | Ada SPBU di rute efektif | Ada/tidaknya stop SPBU |
| `spbu_after_dest` | Posisi SPBU > posisi `drv_dest_code` di rute | SPBU setelah tujuan bongkar |

> **Prinsip desain:** sistem membaca **urutan posisi titik** di `drv_ms_route`, bukan `drv_codedesc`. `codedesc` hanya dipakai untuk mengenali SPBU (karena SPBU selalu identik "isi BBM"); untuk asal/tujuan, posisi di rute adalah sumber kebenaran — lihat juga auto-deteksi di chapter [02](02-alur-import-rcm.md).

## Auto-deteksi saat import — contoh water tanker

Rute: `PABRIK_LIDO(1) → PABRIK_LIDO(2) → PABRIK_CIHERANG(3) → SPBU(4) → PABRIK_LIDO(5)`

| Variabel | Nilai | Cara |
|---|---|---|
| autoPool | PABRIK_LIDO | point1 |
| autoFrom | PABRIK_LIDO | point2 |
| autoDest | PABRIK_CIHERANG | point3 — bukan SPBU, berbeda dari LIDO |

## Skenario lapangan

### A — Tanpa SPBU
`scan_point_is_origin=T, has_dest=T, has_fuel=F`

```
scan_open (PABRIK_LIDO) → loaded (PABRIK_LIDO, +surat jalan +foto) → arrived_depo (PABRIK_CIHERANG)
  → unloaded (PABRIK_CIHERANG, +tanda terima +foto) → scan_close (PABRIK_LIDO)
```

### B — Dengan SPBU, SPBU setelah tujuan (kasus paling umum)
`scan_point_is_origin=T, has_dest=T, has_fuel=T, spbu_after_dest=T`

Driver bongkar dulu di tujuan, baru isi BBM dalam perjalanan pulang:

```
scan_open → loaded → arrived_depo → unloaded [+bukti] → arrived_spbu → [submit BBM] → left_spbu → scan_close
```

### B2 — Dengan SPBU, SPBU sebelum tujuan
`spbu_after_dest=F`

```
scan_open → loaded → arrived_spbu → [submit BBM] → left_spbu → arrived_depo → unloaded [+bukti] → scan_close
```

### C — Sirkular (tanpa tujuan bongkar)
`scan_point_is_origin=T, has_dest=F, has_fuel=F` — contoh: distribusi air internal, kembali ke titik asal tanpa pengiriman ke luar.

```
scan_open (PABRIK_LIDO) → loaded (+surat jalan +foto) → scan_close
```

Auto-deteksi `autoDest` gagal menemukan titik berbeda (semua titik di rute sama) → `drv_dest_code = null` → **tidak ada** validasi tanda terima/foto bongkar.

### D — Dari POOL (rute campuran)
`scan_point_is_origin=F, has_dest=T` — mirip rute reguler, hanya tujuannya PABRIK bukan DEPO. Step `arrived_pabrik` **tetap ada** karena titik scan bukan titik muat.

### Matrix ringkasan

| Skenario | scan_point_is_origin | has_dest | has_fuel | Event terakhir wajib | Butuh bukti bongkar |
|---|---|---|---|---|---|
| A — Tanpa SPBU | TRUE | TRUE | FALSE | `unloaded` | Ya |
| B — Dengan SPBU | TRUE | TRUE | TRUE | `unloaded` | Ya |
| C — Sirkular | TRUE | FALSE | FALSE | `loaded` | Tidak |
| D — Dari POOL | FALSE | TRUE | FALSE/TRUE | `unloaded` | Ya |

## Geofence per event (radius 200 m)

| Event | Titik referensi |
|---|---|
| `scan_open` / `scan_close` | `drv_pool_dest_code` → `drv_tr_longlat` |
| `arrived_pabrik` / `loaded` | PABRIK pertama di rute efektif |
| `arrived_spbu` / `left_spbu` | SPBU pertama di rute efektif |
| `arrived_depo` / `unloaded` | DEPO di rute; kalau tidak ada → fallback ke `drv_dest_code` langsung (kasus water tanker, tidak ada codedesc DEPO) |

## Kondisi lapangan yang perlu diwaspadai

| Situasi | Perilaku sistem saat ini | Mitigasi |
|---|---|---|
| Dua tujuan bongkar dalam satu trip | **Tidak didukung** — hanya 1 `drv_dest_code` per SPK | Buat 2 SPK terpisah (direkomendasikan) |
| GPS driver di luar radius 200 m (atap pabrik dsb.) | Tombol event ditolak | Dispatcher ajukan **route override** (chapter 07), atau (khusus testing) nonaktifkan `driver_hub.enforce_geofence` |
| SPBU tidak terdaftar di master rute tapi driver perlu isi BBM | Event `arrived_spbu`/`left_spbu` tidak bisa dipanggil (`has_fuel_stop=false`) | SPV/dispatcher tambahkan route override titik SPBU |
| Driver scan-close sebelum `unloaded` | Ditolak dengan pesan jelas; Android juga menyembunyikan tombol scan-close sampai `unloaded` selesai | — (proteksi ganda) |
| Writeback `status_co_tracking` ke RCM gagal (jaringan putus) | SPK tetap `closed` di Driver_Hub, RCM tidak ter-update | Jalankan `php artisan drvhub:resync-co-tracking` |
| Tujuan berubah di lapangan (mis. harus ke Ciherang B, bukan A) | Ajukan **route override** — tidak perlu bikin SPK baru | Lihat chapter [07](07-override-rute-pembatalan.md) |

## Dashboard Water Tanker

`WaterTankerDashboardController` (menu **Water Tanker Ritase**, `/driver-hub/water-tanker/dashboard`) mengelompokkan SPK berkode `WT-` per kendaraan dan menghitung **ritase sejak isi BBM terakhir** dibandingkan ambang batas spesifik rute (mis. Sentul, Ciherang, Caringin), untuk menandai status aman/peringatan/bahaya isi ulang. Ada juga halaman cetak manifest per kendaraan (`printManifest`).

## Checklist konfigurasi sebelum dispatch SPK water tanker

- [ ] Master rute terdaftar di `drv_ms_route` dengan semua titik terisi
- [ ] Titik scan (point1) punya koordinat GPS akurat
- [ ] Titik tujuan bongkar (PABRIK_B) punya koordinat GPS akurat
- [ ] SPBU (jika ada) terdaftar di master titik dengan `drv_codedesc = 'SPBU'`
- [ ] `drv_from_code` dan `drv_dest_code` di SPK terisi benar (cek di detail SPK setelah import)
- [ ] Driver sudah punya akun aktif dan ter-mapping ke `rcm_drv_id`
