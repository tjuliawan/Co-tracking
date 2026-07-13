<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Permintaan force-close SPK dari driver yang CO tracking-nya belum selesai.
 *
 * @property int         $id
 * @property string      $drv_spk_code
 * @property int|null    $drv_driver_id
 * @property string|null $drv_reason       alasan dari driver
 * @property string|null $drv_last_event   event terakhir yang ada sebelum request dibuat
 * @property string      $drv_status       pending | approved | rejected
 * @property float|null  $drv_latitude
 * @property float|null  $drv_longitude
 * @property string|null $drv_nomor_rekening
 * @property string|null $drv_reject_reason
 * @property string|null $drv_approved_by
 * @property \Carbon\Carbon|null $drv_approved_at
 */
class SpkCloseRequest extends Model
{
    protected $table = 'drv_tr_spk_close_request';

    const CREATED_AT = 'rec_datecreated';
    const UPDATED_AT = 'rec_dateupdated';

    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'drv_spk_code', 'drv_driver_id', 'drv_reason', 'drv_last_event',
        'drv_status', 'drv_latitude', 'drv_longitude', 'drv_nomor_rekening',
        'drv_reject_reason', 'drv_approved_by', 'drv_approved_at',
        'rec_usercreated', 'rec_userupdated',
    ];

    protected $casts = [
        'drv_approved_at' => 'datetime',
    ];

    public function spk(): BelongsTo
    {
        return $this->belongsTo(Spk::class, 'drv_spk_code', 'drv_spk_code');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'drv_driver_id');
    }

    public function isPending(): bool
    {
        return $this->drv_status === self::STATUS_PENDING;
    }
}
