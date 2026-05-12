<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Truck extends Model
{
    protected $table = 'drvhub_trucks';

    protected $fillable = [
        'branch_id', 'plate_number', 'brand', 'model',
        'truck_type', 'capacity_kg', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'capacity_kg' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
