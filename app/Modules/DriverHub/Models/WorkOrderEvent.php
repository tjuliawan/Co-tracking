<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderEvent extends Model
{
    protected $table = 'drvhub_work_order_events';

    public $timestamps = false;

    protected $fillable = [
        'work_order_id', 'event_type', 'sequence', 'location_label',
        'surat_jalan_no', 'tanda_terima_no', 'photo_url', 'signature_url',
        'qty_full', 'qty_empty', 'qty_delivered', 'qty_returned',
        'cod_amount', 'failure_reason', 'notes',
        'latitude', 'longitude', 'occurred_at', 'closed_by_admin', 'created_by',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'closed_by_admin' => 'boolean',
        'cod_amount' => 'decimal:2',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
