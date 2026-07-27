<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rekaman pengisian BBM per SPK per titik SPBU (drv_tr_spk_bbm).
 *
 * Satu SPK bisa punya lebih dari satu BBM record jika rute melewati
 * beberapa SPBU, atau jika ada pengisian darurat (is_planned = false — field
 * ini tidak ada di DB tapi bisa dibedakan dari ada/tidaknya drv_spbu_code
 * di drv_ms_route milik SPK).
 *
 * Foto struk disimpan di drv_tr_spk_proof (drv_type = 'bbm_struk') dengan
 * drv_event_id merujuk ke event arrived_spbu yang bersangkutan — tidak ada
 * duplikasi file di sini.
 *
 * Approval flow (dispatcher review di web panel):
 *   pending → approved : data BBM diterima, masuk rekonsiliasi biaya
 *   pending → rejected : dispatcher tolak, wajib isi drv_rejection_reason
 */
use App\Modules\DriverHub\Traits\FilterByArea;

class SpkBbm extends Model
{
    use FilterByArea;

    protected $table = 'drv_tr_spk_bbm';

    public const CREATED_AT = 'rec_datecreated';
    public const UPDATED_AT = 'rec_dateupdated';

    // Jenis BBM
    public const JENIS_SOLAR     = 'solar';
    public const JENIS_PERTALITE = 'pertalite';
    public const JENIS_PERTAMAX  = 'pertamax';
    public const JENIS_DEX       = 'dex';

    // Status approval
    public const APPROVAL_PENDING  = 'pending';
    public const APPROVAL_APPROVED = 'approved';
    public const APPROVAL_REJECTED = 'rejected';

    protected $fillable = [
        'drv_spk_code',
        'drv_spbu_code',
        'drv_jenis_bbm',
        'drv_liter',
        'drv_harga_per_liter',
        'drv_total',
        'drv_km_meter',
        'drv_approval_status',
        'drv_approved_by',
        'drv_approved_at',
        'drv_rejection_reason',
        'rec_areacode',
        'rec_comcode',
        'rec_usercreated',
        'rec_userupdated',
    ];

    protected $casts = [
        'drv_liter'           => 'decimal:2',
        'drv_harga_per_liter' => 'decimal:2',
        'drv_total'           => 'decimal:2',
        'drv_approved_at'     => 'datetime',
        'rec_datecreated'     => 'datetime',
        'rec_dateupdated'     => 'datetime',
    ];

    // -----------------------------------------------------------------------
    // Relations
    // -----------------------------------------------------------------------

    public function spk(): BelongsTo
    {
        return $this->belongsTo(Spk::class, 'drv_spk_code', 'drv_spk_code');
    }

    public function spbu(): BelongsTo
    {
        return $this->belongsTo(Longlat::class, 'drv_spbu_code', 'drv_code_longlat');
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    public function isPending(): bool
    {
        return $this->drv_approval_status === self::APPROVAL_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->drv_approval_status === self::APPROVAL_APPROVED;
    }
}
