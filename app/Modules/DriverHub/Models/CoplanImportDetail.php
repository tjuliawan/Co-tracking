<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 1 baris data mentah dari Excel CO Planning. Kolom disimpan apa adanya
 * (tanpa pencocokan ke master data), baris ini immutable setelah dibuat —
 * jadi tidak ada rec_dateupdated/rec_userupdated di sini.
 */
class CoplanImportDetail extends Model
{
    protected $table = 'drv_tr_coplan_import_d';

    const CREATED_AT = 'rec_datecreated';
    const UPDATED_AT = null;

    protected $fillable = [
        'drv_coplan_h_id',
        'drv_source_name', 'drv_dest_name', 'drv_planned_pickup',
        'drv_order_id', 'drv_shipment_id', 'drv_planned_window',
        'drv_material_desc', 'drv_order_type', 'drv_truck_type',
        'drv_planned_qty', 'drv_no_pol', 'drv_lokasi', 'drv_keterangan',
        'rec_areacode', 'rec_comcode',
    ];

    protected $casts = [
        'drv_planned_qty' => 'decimal:2',
    ];

    public function header(): BelongsTo
    {
        return $this->belongsTo(CoplanImportHeader::class, 'drv_coplan_h_id', 'drv_batch_code');
    }

    public function assignment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CoplanAssignment::class, 'drv_coplan_d_id');
    }
}
