<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Delivery extends Model
{
    protected $table = 'drvhub_deliveries';

    public const TYPE_SINGLE_DROP = 'single_drop';
    public const TYPE_MULTI_DROP  = 'multi_drop';
    public const TYPE_SHUTTLE     = 'shuttle';

    public const STATUS_ASSIGNED   = 'assigned';
    public const STATUS_PICKED_UP  = 'picked_up';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_DELIVERED  = 'delivered';
    public const STATUS_FAILED     = 'failed';
    public const STATUS_PARTIAL    = 'partial';

    protected $fillable = [
        'code', 'type', 'branch_id', 'driver_id', 'truck_id', 'customer_id',
        'pickup_label', 'pickup_address', 'pickup_latitude', 'pickup_longitude',
        'drop_label', 'drop_address', 'drop_latitude', 'drop_longitude',
        'status', 'notes', 'scheduled_at', 'picked_up_at', 'delivered_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'delivered_at' => 'datetime',
        'pickup_latitude' => 'decimal:7',
        'pickup_longitude' => 'decimal:7',
        'drop_latitude' => 'decimal:7',
        'drop_longitude' => 'decimal:7',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DeliveryItem::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(DeliveryStatusLog::class);
    }

    public function workOrder(): HasOne
    {
        return $this->hasOne(WorkOrder::class);
    }
}
