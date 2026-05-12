<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkOrder extends Model
{
    protected $table = 'drvhub_work_orders';

    public const STATUS_ISSUED      = 'issued';
    public const STATUS_ACCEPTED    = 'accepted';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_CLOSED      = 'closed';
    public const STATUS_EXPIRED     = 'expired';
    public const STATUS_CANCELLED   = 'cancelled';
    public const STATUS_RELEASED    = 'released';

    public $timestamps = false;

    protected $fillable = [
        'code', 'qr_token', 'manual_code', 'pool_id',
        'delivery_id', 'shuttle_trip_id',
        'route_summary', 'required_truck_type',
        'suggested_driver_id', 'suggested_truck_id', 'allow_reassign',
        'claimed_driver_id', 'claimed_truck_id',
        'status', 'issued_at', 'expires_at',
        'accepted_at', 'accept_lat', 'accept_lng',
        'closed_at', 'close_lat', 'close_lng',
        'issued_by',
    ];

    protected $casts = [
        'allow_reassign' => 'boolean',
        'issued_at' => 'datetime',
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
        'closed_at' => 'datetime',
        'accept_lat' => 'decimal:7',
        'accept_lng' => 'decimal:7',
        'close_lat' => 'decimal:7',
        'close_lng' => 'decimal:7',
    ];

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function suggestedDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'suggested_driver_id');
    }

    public function suggestedTruck(): BelongsTo
    {
        return $this->belongsTo(Truck::class, 'suggested_truck_id');
    }

    public function claimedDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_driver_id');
    }

    public function claimedTruck(): BelongsTo
    {
        return $this->belongsTo(Truck::class, 'claimed_truck_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(WorkOrderEvent::class);
    }
}
