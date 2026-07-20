<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 1 baris hasil olahan data mentah CO Planning jadi format kerja (mis.
 * "GY Caringin", nanti: TIV/TUA/dst). Semua format berbagi kolom yang sama —
 * dibedakan lewat drv_format_code, bukan tabel terpisah per format.
 */
class CoplanAssignment extends Model
{
    protected $table = 'drv_tr_coplan_assignment';

    const CREATED_AT = 'rec_datecreated';
    const UPDATED_AT = 'rec_dateupdated';

    /** Daftar format yang sudah didukung UI-nya. Tambah entri di sini kalau ada format baru. */
    public const FORMATS = [
        'gy_caringin'             => 'GY Caringin',
        'sps'                     => 'SPS',
        'tiv_mks'                 => 'TIV MKS',
        'vit_w26_up'              => 'VIT W26 Up',
        'tua_w26_up'              => 'TUA W26 up',
        'tank_crg_w28_up'         => 'Tank CRG W28 Up',
        'tank_chr_w28_up'         => 'Tank CHR W28 Up',
        'tank_stl_chr_crg_w28_up' => 'Tank STL, CHR, CRG - W28 Up',
    ];

    protected $fillable = [
        'drv_coplan_d_id', 'drv_format_code',
        'drv_co', 'drv_date', 'drv_product', 'drv_from', 'drv_to', 'drv_qty',
        'drv_client_code', 'drv_client_name',
        'drv_route_vehicle_code', 'drv_route_vehicle_name',
        'drv_vehicle_code', 'drv_vehicle_name',
        'drv_driver_code', 'drv_driver_name',
        'drv_helper_code', 'drv_helper_name',
        'drv_window', 'drv_week',
        'rec_status', 'rec_areacode', 'rec_comcode',
        'rec_usercreated', 'rec_userupdated',
    ];

    protected $casts = [
        'drv_qty'    => 'decimal:2',
        'rec_status' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('rec_status', function (Builder $builder) {
            $builder->where('drv_tr_coplan_assignment.rec_status', 1);
        });
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(CoplanImportDetail::class, 'drv_coplan_d_id');
    }
}
