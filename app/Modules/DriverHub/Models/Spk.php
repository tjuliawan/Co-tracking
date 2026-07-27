<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

use App\Modules\DriverHub\Traits\FilterByArea;

class Spk extends Model
{
    use FilterByArea;

    protected $table = 'drv_tr_spk_h';

    // Status mengikuti sequence diagram single trip:
    //   issued → accepted → in_progress → closed
    //   side: expired, cancelled
    public const STATUS_ISSUED      = 'issued';
    public const STATUS_ACCEPTED    = 'accepted';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_CLOSED      = 'closed';
    public const STATUS_EXPIRED     = 'expired';
    public const STATUS_CANCELLED   = 'cancelled';

    // Status proses pengajuan pembatalan (drv_cancel_status)
    public const CANCEL_PENDING  = 'pending';
    public const CANCEL_APPROVED = 'approved';
    public const CANCEL_REJECTED = 'rejected';

    // Cara SPK ditutup (drv_close_type)
    public const CLOSE_TYPE_NORMAL  = 'normal';
    public const CLOSE_TYPE_REQUEST = 'request';

    const CREATED_AT = 'rec_datecreated';
    const UPDATED_AT = 'rec_dateupdated';

    protected $fillable = [
        'drv_spk_code', 'drv_co_code', 'drv_tr_dn_finalcode',
        'drv_spk_date', 'drv_dn_date', 'drv_date_start', 'drv_date_end',
        'drv_driver_id', 'drv_rcm_drv_id', 'drv_helper_code',
        'drv_vehicle_code', 'drv_typetruck', 'drv_subtypetruck',
        'drv_tankerno', 'drv_segelisi', 'drv_segelkosong',
        'drv_from_code', 'drv_dest_code', 'drv_route_vhcl_code',
        'drv_km_start', 'drv_km_end',
        'drv_bbm_qty', 'drv_bbm_value', 'drv_bbm_total',
        'drv_uj_value', 'drv_uj_code', 'drv_uj_status',
        'drv_total_distance', 'drv_dn_product_qty',
        'drv_rcm_status', 'drv_rcm_synced_at', 'drv_win',
        'drv_status', 'drv_note', 'drv_nomor_rekening',
        'drv_cancel_by', 'drv_cancel_reason',
        'drv_cancel_status', 'drv_cancel_approved_by', 'drv_cancel_reject_reason',
        'drv_cancel_requested_at', 'drv_cancel_actioned_at',
        'rec_areacode', 'rec_comcode',
        'rec_usercreated', 'rec_userupdated', 'rec_status',
        'drv_wajib_bbm',
        'drv_close_type', 'drv_closed_via_request_id',
    ];

    /**
     * Global scope: semua query Spk otomatis filter rec_status = 1 (soft-delete).
     * Gunakan ->withoutGlobalScope('rec_status') untuk bypass (mis. admin view).
     */
    protected static function booted(): void
    {
        static::addGlobalScope('rec_status', function (Builder $builder) {
            $builder->where('drv_tr_spk_h.rec_status', 1);
        });
    }

    protected $casts = [
        'drv_spk_date'       => 'datetime',
        'drv_dn_date'        => 'datetime',
        'drv_date_start'     => 'datetime',
        'drv_date_end'       => 'datetime',
        'drv_rcm_synced_at'  => 'datetime',
        'drv_cancel_requested_at' => 'datetime',
        'drv_cancel_actioned_at'  => 'datetime',
        'drv_bbm_qty'        => 'decimal:2',
        'drv_bbm_value'      => 'decimal:2',
        'drv_bbm_total'      => 'decimal:2',
        'drv_uj_value'       => 'decimal:2',
        'drv_total_distance' => 'decimal:2',
        'drv_dn_product_qty' => 'decimal:2',
        'drv_wajib_bbm'      => 'boolean',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'drv_driver_id');
    }

    public function fromLonglat(): BelongsTo
    {
        return $this->belongsTo(Longlat::class, 'drv_from_code', 'drv_code_longlat');
    }

    public function destLonglat(): BelongsTo
    {
        return $this->belongsTo(Longlat::class, 'drv_dest_code', 'drv_code_longlat');
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class, 'drv_route_vhcl_code', 'route_vhcl_code');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SpkItem::class, 'drv_spk_id');
    }

    public function meta(): HasOne
    {
        return $this->hasOne(SpkMeta::class, 'drv_spk_code', 'drv_spk_code');
    }

    public function events(): HasMany
    {
        return $this->hasMany(SpkEvent::class, 'drv_spk_code', 'drv_spk_code');
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(SpkProof::class, 'drv_spk_code', 'drv_spk_code');
    }

    public function bbmLogs(): HasMany
    {
        return $this->hasMany(SpkBbm::class, 'drv_spk_code', 'drv_spk_code');
    }

    /**
     * Override titik rute yang pernah diajukan untuk SPK ini.
     * Hanya yang status = 'approved' yang berlaku saat runtime.
     */
    public function routeOverrides(): HasMany
    {
        return $this->hasMany(SpkRouteOverride::class, 'drv_spk_id');
    }

    /**
     * Permintaan force-close terakhir dari driver (satu per SPK aktif).
     * Dipakai Android untuk mendeteksi status menunggu approval dispatcher.
     */
    public function closeRequest(): HasOne
    {
        return $this->hasOne(SpkCloseRequest::class, 'drv_spk_code', 'drv_spk_code')
            ->latestOfMany('rec_datecreated');
    }

    /**
     * Permintaan close yang benar-benar dipakai untuk menutup SPK ini
     * (hanya terisi bila drv_close_type = CLOSE_TYPE_REQUEST). Beda dengan
     * closeRequest() yang selalu ambil permintaan terbaru meski ditolak.
     */
    public function closedViaRequest(): BelongsTo
    {
        return $this->belongsTo(SpkCloseRequest::class, 'drv_closed_via_request_id');
    }

    /**
     * Titik rute efektif (point 1–6) dengan approved override disubstitusi.
     *
     * Ini adalah satu-satunya sumber kebenaran titik yang harus dipakai oleh:
     *   - Driver API (SpkResource) → handheld tampilkan titik benar
     *   - SpkEventService          → geofence validasi ke titik benar
     *   - Web show view            → tampilan dispatcher/SPV
     *
     * Template ms_route TIDAK diubah — override bersifat per-SPK.
     *
     * @return array<int, Longlat>  key = posisi (1–6), value = Longlat efektif
     */
    public function effectiveRoutePoints(): array
    {
        if (! $this->route) {
            return [];
        }

        $this->loadMissing([
            'route.point1', 'route.point2', 'route.point3',
            'route.point4', 'route.point5', 'route.point6',
            'routeOverrides.newPoint',
        ]);

        $approvedOverrides = $this->routeOverrides
            ->where('drv_override_status', SpkRouteOverride::STATUS_APPROVED)
            ->keyBy('drv_point_pos');

        $result = [];
        foreach ([1, 2, 3, 4, 5, 6] as $i) {
            $point = $this->route->{'point' . $i};
            if (! $point) {
                continue;
            }
            if (isset($approvedOverrides[$i]) && $approvedOverrides[$i]->newPoint) {
                $point = $approvedOverrides[$i]->newPoint;
            }
            $result[$i] = $point;
        }
        return $result;
    }

    /**
     * True jika titik SPBU muncul SETELAH titik tujuan dalam urutan route efektif.
     *
     * Posisi tujuan ditentukan dari drv_dest_code (bukan codedesc DEPO), sehingga
     * berlaku untuk semua tipe tujuan: DEPO maupun PABRIK (rute water tanker).
     *
     * Contoh Branch C: POOL→PABRIK→DEPO→SPBU→POOL  (SPBU posisi 4, tujuan posisi 3 → true)
     * Contoh Branch B: POOL→PABRIK→SPBU→DEPO→POOL  (SPBU posisi 3, tujuan posisi 4 → false)
     * Contoh WT     : PABRIK_A→PABRIK_B→SPBU→PABRIK_A (SPBU posisi 3, tujuan posisi 2 → true)
     */
    public function routeSpbuAfterDepo(): bool
    {
        $spbuPos = null;
        $destPos = null;
        
        // Kita gunakan rute asli (sebelum override) untuk menentukan struktur urutan.
        // Karena drv_dest_code (Tujuan asli) mungkin sudah di-override di effective route,
        // sehingga tidak akan cocok jika kita cari di effectiveRoutePoints().
        foreach ([1, 2, 3, 4, 5, 6] as $i) {
            $p = $this->route->{'point' . $i} ?? null;
            if (!$p) continue;

            if ($spbuPos === null && $p->isFuelStop()) {
                $spbuPos = $i;
            }
            // Posisi tujuan: cari titik yang cocok dengan drv_dest_code asli
            if ($destPos === null && !empty($this->drv_dest_code) && $p->drv_code_longlat === $this->drv_dest_code) {
                $destPos = $i;
            }
        }
        
        return $spbuPos !== null && $destPos !== null && $spbuPos > $destPos;
    }
}
