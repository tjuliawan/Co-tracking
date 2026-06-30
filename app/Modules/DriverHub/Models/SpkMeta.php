<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpkMeta extends Model
{
    protected $table = 'drv_tr_spk_meta';

    const CREATED_AT = 'rec_datecreated';
    const UPDATED_AT = 'rec_dateupdated';

    protected $fillable = [
        'drv_spk_code',
        'drv_qr_token', 'drv_manual_code', 'drv_expires_at',
        'drv_allow_reassign',
        'drv_pool_dest_code',
        'drv_suggested_driver_id', 'drv_suggested_vehicle_code',
        'drv_accepted_at', 'drv_accept_lat', 'drv_accept_lng',
        'drv_closed_at',   'drv_close_lat',  'drv_close_lng',
        'rec_areacode', 'rec_comcode',
        'rec_usercreated', 'rec_userupdated',
    ];

    protected $casts = [
        'drv_expires_at'     => 'datetime',
        'drv_accepted_at'    => 'datetime',
        'drv_closed_at'      => 'datetime',
        'drv_allow_reassign' => 'boolean',
        'drv_accept_lat'     => 'decimal:7',
        'drv_accept_lng'     => 'decimal:7',
        'drv_close_lat'      => 'decimal:7',
        'drv_close_lng'      => 'decimal:7',
    ];

    public function spk(): BelongsTo
    {
        return $this->belongsTo(Spk::class, 'drv_spk_code', 'drv_spk_code');
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Longlat::class, 'drv_pool_dest_code', 'drv_code_longlat');
    }

    public function suggestedDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'drv_suggested_driver_id');
    }

    public function isExpired(): bool
    {
        return $this->drv_expires_at !== null
            && $this->drv_expires_at->isPast()
            && $this->drv_accepted_at === null;
    }
}
