<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryStatusLog extends Model
{
    protected $table = 'drvhub_delivery_status_logs';

    public $timestamps = false;

    protected $fillable = [
        'delivery_id', 'changed_by', 'from_status', 'to_status', 'reason', 'changed_at',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
