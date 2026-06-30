<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpkItem extends Model
{
    protected $table = 'drv_tr_spk_d';

    const CREATED_AT = 'rec_datecreated';
    const UPDATED_AT = 'rec_dateupdated';

    protected $fillable = [
        'drv_spk_id', 'drv_spk_code',
        'drv_product_code', 'drv_product_desc',
        'drv_qty_plan', 'drv_qty_sent', 'drv_qty_confirm',
        'drv_dntype_code', 'drv_note',
        'rec_areacode', 'rec_comcode',
        'rec_usercreated', 'rec_userupdated',
    ];

    protected $casts = [
        'drv_qty_plan'    => 'decimal:2',
        'drv_qty_sent'    => 'decimal:2',
        'drv_qty_confirm' => 'decimal:2',
    ];

    public function spk(): BelongsTo
    {
        return $this->belongsTo(Spk::class, 'drv_spk_id');
    }
}
