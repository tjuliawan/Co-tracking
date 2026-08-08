<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Token QR check-in yang rotasi per pool (5 menit), di-generate dari
 * app web Absensi Driver. Lihat migration 2026_08_07_090000 untuk detail.
 *
 * `previous_token` = token sebelum rotasi terakhir, dipakai CheckinService
 * untuk grace period multi-PC (lihat migration 2026_08_07_120000 dan
 * CheckinService::GRACE_PERIOD_SECONDS).
 */
class CheckinQrToken extends Model
{
    protected $table = 'drv_checkin_qr_token';

    public const CREATED_AT = 'rec_datecreated';
    public const UPDATED_AT = 'rec_dateupdated';

    protected $fillable = ['pool_code', 'token', 'previous_token', 'expires_at'];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Longlat::class, 'pool_code', 'drv_code_longlat');
    }

    public function isValid(): bool
    {
        return $this->expires_at->isFuture();
    }
}
