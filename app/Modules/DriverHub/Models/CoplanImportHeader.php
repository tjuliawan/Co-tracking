<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Header 1 aktivitas import Excel CO Planning. Murni alat olah data mentah
 * client — TIDAK terhubung ke SPK/drv_tr_spk_h sama sekali.
 */
class CoplanImportHeader extends Model
{
    protected $table = 'drv_tr_coplan_import_h';

    const CREATED_AT = 'rec_datecreated';
    const UPDATED_AT = 'rec_dateupdated';

    /** Format mentahan yang dikenali — dideteksi otomatis saat import, lihat CoPlanningImportService. */
    public const FORMAT_TUA = 'tua';
    public const FORMAT_TIV = 'tiv';

    protected $fillable = [
        'drv_batch_code', 'drv_source_format', 'drv_file_name', 'drv_total_rows',
        'drv_period_start', 'drv_period_end',
        'rec_status', 'rec_areacode', 'rec_comcode',
        'rec_usercreated', 'rec_userupdated',
    ];

    protected $casts = [
        'drv_total_rows'   => 'integer',
        'rec_status'       => 'boolean',
        'drv_period_start' => 'date',
        'drv_period_end'   => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('rec_status', function (Builder $builder) {
            $builder->where('drv_tr_coplan_import_h.rec_status', 1);
        });
    }

    /**
     * FK anak (drv_coplan_h_id) menunjuk ke drv_batch_code (natural key),
     * bukan id — konsisten dengan pola drv_tr_spk_meta/event/proof yang
     * juga mereferensikan header via drv_spk_code.
     */
    public function details(): HasMany
    {
        return $this->hasMany(CoplanImportDetail::class, 'drv_coplan_h_id', 'drv_batch_code');
    }
}
