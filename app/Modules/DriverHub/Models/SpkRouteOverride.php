<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Permohonan override titik rute pada sebuah SPK.
 *
 * Satu SPK bisa memiliki beberapa baris (satu per posisi titik, atau riwayat
 * permohonan sebelumnya yang ditolak). Hanya baris dengan
 * drv_override_status = 'approved' yang berlaku efektif saat driver menjalankan SPK.
 *
 * @property int         $id
 * @property int         $drv_spk_id
 * @property string      $drv_spk_code
 * @property int         $drv_point_pos        posisi titik 1–6
 * @property string|null $drv_orig_code        kode titik asli di template rute
 * @property string      $drv_new_code         kode titik pengganti
 * @property string      $drv_reason
 * @property string      $drv_requested_by
 * @property \Carbon\Carbon $drv_requested_at
 * @property string      $drv_override_status  pending | approved | rejected
 * @property string|null $drv_approved_by
 * @property string|null $drv_reject_reason
 * @property \Carbon\Carbon|null $drv_actioned_at
 * @property int         $rec_status
 */
class SpkRouteOverride extends Model
{
    protected $table = 'drv_tr_spk_route_override';

    const CREATED_AT = 'rec_datecreated';
    const UPDATED_AT = 'rec_dateupdated';

    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'drv_spk_id',
        'drv_spk_code',
        'drv_point_pos',
        'drv_orig_code',
        'drv_new_code',
        'drv_reason',
        'drv_requested_by',
        'drv_requested_at',
        'drv_override_status',
        'drv_approved_by',
        'drv_reject_reason',
        'drv_actioned_at',
        'rec_status',
    ];

    protected $casts = [
        'drv_point_pos'    => 'integer',
        'drv_requested_at' => 'datetime',
        'drv_actioned_at'  => 'datetime',
        'rec_status'       => 'integer',
    ];

    public function spk(): BelongsTo
    {
        return $this->belongsTo(Spk::class, 'drv_spk_id');
    }

    public function origPoint(): BelongsTo
    {
        return $this->belongsTo(Longlat::class, 'drv_orig_code', 'drv_code_longlat');
    }

    public function newPoint(): BelongsTo
    {
        return $this->belongsTo(Longlat::class, 'drv_new_code', 'drv_code_longlat');
    }

    public function isPending(): bool  { return $this->drv_override_status === self::STATUS_PENDING; }
    public function isApproved(): bool { return $this->drv_override_status === self::STATUS_APPROVED; }
    public function isRejected(): bool { return $this->drv_override_status === self::STATUS_REJECTED; }
}
