<?php

namespace App\Modules\DriverHub\Models;

use App\Modules\DriverHub\Models\SpkProof;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpkEvent extends Model
{
    protected $table = 'drv_tr_spk_event';

    // Nilai valid drv_event — dipakai di Android (checkpoint list) dan backend (validasi)
    public const EVENT_SCAN_OPEN      = 'scan_open';      // scan QR di pool → mulai trip
    public const EVENT_ARRIVED_PABRIK = 'arrived_pabrik'; // tiba di pabrik
    public const EVENT_LOADED         = 'loaded';          // selesai muat + surat jalan
    public const EVENT_ARRIVED_SPBU   = 'arrived_spbu';   // tiba di SPBU → kunci "Keluar SPBU"
    public const EVENT_LEFT_SPBU      = 'left_spbu';      // keluar SPBU → unlock setelah BBM di-submit
    public const EVENT_ARRIVED_DEPO   = 'arrived_depo';   // tiba di depo
    public const EVENT_UNLOADED       = 'unloaded';       // selesai bongkar + POD
    public const EVENT_SCAN_CLOSE     = 'scan_close';     // scan QR di pool → trip selesai

    const CREATED_AT = 'rec_datecreated';
    public const UPDATED_AT = null;

    protected $fillable = [
        'drv_spk_code', 'drv_event', 'drv_dest_code',
        'drv_latitude', 'drv_longitude', 'drv_distance_m',
        'drv_surat_jalan_no', 'drv_tanda_terima_no',
        'drv_qty_full', 'drv_qty_empty',
        'drv_actor_loginname', 'drv_note',
        'rec_areacode', 'rec_comcode',
    ];

    protected $casts = [
        'drv_latitude'   => 'decimal:7',
        'drv_longitude'  => 'decimal:7',
        'drv_distance_m' => 'decimal:2',
        'drv_qty_full'   => 'decimal:2',
        'drv_qty_empty'  => 'decimal:2',
    ];

    public function spk(): BelongsTo
    {
        return $this->belongsTo(Spk::class, 'drv_spk_code', 'drv_spk_code');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Longlat::class, 'drv_dest_code', 'drv_code_longlat');
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(SpkProof::class, 'drv_event_id');
    }
}
