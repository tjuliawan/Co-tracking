<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Status kehadiran (check-in/out) per driver — `drv_inout_controll`.
 *
 * Satu baris per driver (upsert). register_status & last_spk_status
 * tersimpan sebagai char(1) (kode), bukan string status penuh — lihat
 * konstanta REGISTER_* dan SPK_STATUS_* di bawah untuk mapping-nya.
 */
class DriverInOutControl extends Model
{
    protected $table = 'drv_inout_controll';

    // register_status (char 1)
    public const REGISTER_IN      = '1';
    public const REGISTER_OUT     = '2';
    public const REGISTER_SKIPPED = '3'; // driver pilih "Nanti Saja" di modal checkin

    // last_spk_status (char 1) — mapping kode ke Spk::STATUS_*
    public const SPK_STATUS_ISSUED      = '1';
    public const SPK_STATUS_ACCEPTED    = '2';
    public const SPK_STATUS_IN_PROGRESS = '3';
    public const SPK_STATUS_CLOSED      = '4';
    public const SPK_STATUS_EXPIRED     = '5';
    public const SPK_STATUS_CANCELLED   = '6';

    private const SPK_STATUS_CODE_MAP = [
        Spk::STATUS_ISSUED      => self::SPK_STATUS_ISSUED,
        Spk::STATUS_ACCEPTED    => self::SPK_STATUS_ACCEPTED,
        Spk::STATUS_IN_PROGRESS => self::SPK_STATUS_IN_PROGRESS,
        Spk::STATUS_CLOSED      => self::SPK_STATUS_CLOSED,
        Spk::STATUS_EXPIRED     => self::SPK_STATUS_EXPIRED,
        Spk::STATUS_CANCELLED   => self::SPK_STATUS_CANCELLED,
    ];

    public const CREATED_AT = 'rec_datecreate';
    public const UPDATED_AT = 'rec_dateupdated';

    protected $fillable = [
        'driver_id', 'register_status', 'last_spk', 'last_spk_status',
        'checkin_at', 'checkin_lat', 'checkin_lng', 'checkin_pool_code',
        'checkout_at', 'checkout_lat', 'checkout_lng',
        'rec_usercreate', 'rec_userupdated',
    ];

    protected $casts = [
        'checkin_at'  => 'datetime',
        'checkout_at' => 'datetime',
        'checkin_lat' => 'decimal:7', 'checkin_lng' => 'decimal:7',
        'checkout_lat' => 'decimal:7', 'checkout_lng' => 'decimal:7',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function checkinPool(): BelongsTo
    {
        return $this->belongsTo(Longlat::class, 'checkin_pool_code', 'drv_code_longlat');
    }

    public function isCheckedIn(): bool
    {
        return $this->register_status === self::REGISTER_IN;
    }

    /**
     * Override supaya rec_datecreate/rec_dateupdated (auto-managed Eloquent)
     * tersimpan sebagai wall-clock WIB langsung — sama seperti checkin_at/
     * checkout_at di CheckinService & SpkObserver. Permintaan eksplisit:
     * kolom-kolom jam di tabel ini SEMUA WIB, beda dari konvensi UTC yang
     * dipakai tabel lain di sistem ini. JANGAN copy pattern ini ke model lain.
     */
    public function freshTimestamp(): Carbon
    {
        return Carbon::now()->wib();
    }

    /**
     * Konversi status Spk::STATUS_* (string) ke kode char(1) yang dipakai
     * kolom last_spk_status. Null kalau status tidak dikenali.
     */
    public static function codeForSpkStatus(string $status): ?string
    {
        return self::SPK_STATUS_CODE_MAP[$status] ?? null;
    }
}
