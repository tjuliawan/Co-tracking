# Audit Log & Background Jobs

## Audit Log (`AuditLog`, tabel `drv_audit_logs`)

Setiap aksi penting dispatcher/admin/SPV tercatat otomatis lewat helper statis `AuditLog::log()`, yang menangkap aktor dari guard `drvhub_web` dan alamat IP. Nilai `old_values`/`new_values` disimpan sebagai JSON (before/after), memudahkan investigasi kalau ada keluhan/sengketa data.

Menu **Audit Log** (`/driver-hub/audit-logs`, `AuditLogController::index`) — read-only, bisa difilter.

Contoh action yang tercatat: import SPK, reassign, approve/reject BBM, approve/reject route override, approve/reject cancel, `emergency_reassign_*` (oper supir/armada — lihat chapter [07](07-override-rute-pembatalan.md)), toggle status akun, reset password, perubahan role, dsb.

> Gunakan Audit Log sebagai sumber kebenaran pertama saat ada pertanyaan "siapa yang mengubah apa, kapan" — jangan menebak dari tampilan data saat ini saja.

## Artisan Commands (Console)

| Command | File | Fungsi |
|---|---|---|
| `drvhub:expire-spk` | `ExpireSpkCommand` | Menandai SPK berstatus `issued` yang sudah lewat `expires_at` menjadi `expired` — pembersihan berkala (lihat chapter [03](03-siklus-hidup-spk.md)) |
| `drvhub:resync-co-tracking` | `ResyncCoTrackingStatusCommand` | Menulis ulang `status_co_tracking = 1` ke RCM untuk SPK yang sudah `closed` di Driver_Hub tapi writeback fire-and-forget-nya sempat gagal (lihat chapter [03](03-siklus-hidup-spk.md) §5 dan [04](04-water-tanker.md)) |
| — (purge tracking) | `PurgeTrackingCommand` | Membersihkan data GPS mentah (`drv_tr_spk_tracking`) yang sudah lama, untuk menjaga ukuran tabel |
| `drvhub:smoke-spk` | `SmokeSpkCommand` | Smoke test — memverifikasi alur dasar SPK berjalan setelah deploy |

### Kapan menjalankan `drvhub:resync-co-tracking` secara manual

Kalau kasir/tim RCM melaporkan sebuah DN masih berstatus "belum tracking" (`status_co_tracking = 0`) padahal driver sudah menyelesaikan trip di Driver_Hub (SPK sudah `closed`), ini tanda writeback fire-and-forget gagal (biasanya karena gangguan jaringan sesaat antara server Driver_Hub dan RCM). Jalankan:

```bash
php artisan drvhub:resync-co-tracking
```

Command ini mencari SPK `closed` yang `status_co_tracking` di RCM masih `0` dan menulis ulang nilainya. Sebaiknya dijadwalkan berkala (cron) di samping dijalankan manual saat ada laporan.

## Rekomendasi penjadwalan

Meski scheduler cron persis belum didokumentasikan di sini, pola yang disarankan untuk operasional produksi:

| Command | Frekuensi disarankan |
|---|---|
| `drvhub:expire-spk` | Tiap beberapa menit (mendekati real-time) |
| `drvhub:resync-co-tracking` | Tiap beberapa menit — safety-net untuk writeback yang gagal |
| Purge tracking | Harian/mingguan, di luar jam sibuk |

> Cek `app/Console/Kernel.php` (di luar modul, level aplikasi) untuk melihat jadwal cron aktual yang sudah dikonfigurasi.
