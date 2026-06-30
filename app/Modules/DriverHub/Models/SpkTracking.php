<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpkTracking extends Model
{
    protected $table = 'drv_tr_spk_tracking';

    protected $fillable = [
        'spk_id',
        'lat',
        'lng',
        'accuracy',
        'speed',
        'recorded_at',
    ];

    protected $casts = [
        'lat' => 'float',
        'lng' => 'float',
        'accuracy' => 'float',
        'speed' => 'float',
        'recorded_at' => 'datetime',
    ];

    public function spk(): BelongsTo
    {
        return $this->belongsTo(Spk::class, 'spk_id');
    }
}
