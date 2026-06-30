<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Master rute kendaraan — sequence titik (point_1 .. point_6).
 *
 * Kunci alami `route_vhcl_code` cocok dengan kolom
 * RCM_HGS_DUMMY.tr_kp_order_DN.kporderdn_route_vhcl_code, sehingga saat SPK
 * di-import dari RCM, header rute langsung bisa di-lookup.
 *
 * Tiap point_X mengacu ke `drv_tr_longlat.drv_code_longlat`. Konvensi MVP:
 *   - ms_point_1 = POOL berangkat
 *   - ms_point_2 = PABRIK (asal muat)
 *   - ms_point_3 = DEPO  (tujuan bongkar)  — OR —
 *   - ms_point_3 = SPBU  (isi BBM)
 *   - ms_point_4 = DEPO  (tujuan bongkar, bila ada SPBU di point_3)
 *   - ms_point_5..6 = stop tambahan
 *
 * SPBU bersifat opsional: dispatcher cukup memilih / tidak memilih titik
 * ber-codedesc=SPBU saat membangun rute. Handheld membaca drv_codedesc
 * setiap titik dari respons API route dan secara otomatis menampilkan atau
 * menyembunyikan step konfirmasi SPBU (arrived_spbu / left_spbu).
 */
class Route extends Model
{
    protected $table = 'drv_ms_route';

    public const CREATED_AT = 'rec_datecreated';
    public const UPDATED_AT = 'rec_dateupdated';

    protected $fillable = [
        'route_vhcl_code',
        'drv_route_desc',
        'ms_point_1', 'ms_point_2', 'ms_point_3',
        'ms_point_4', 'ms_point_5', 'ms_point_6',
        'rec_status',
        'rec_usercreated', 'rec_userupdated',
    ];

    protected $casts = [
        'rec_status'      => 'boolean',
        'rec_datecreated' => 'datetime',
        'rec_dateupdated' => 'datetime',
    ];

    public function point1(): BelongsTo { return $this->belongsTo(Longlat::class, 'ms_point_1', 'drv_code_longlat'); }
    public function point2(): BelongsTo { return $this->belongsTo(Longlat::class, 'ms_point_2', 'drv_code_longlat'); }
    public function point3(): BelongsTo { return $this->belongsTo(Longlat::class, 'ms_point_3', 'drv_code_longlat'); }
    public function point4(): BelongsTo { return $this->belongsTo(Longlat::class, 'ms_point_4', 'drv_code_longlat'); }
    public function point5(): BelongsTo { return $this->belongsTo(Longlat::class, 'ms_point_5', 'drv_code_longlat'); }
    public function point6(): BelongsTo { return $this->belongsTo(Longlat::class, 'ms_point_6', 'drv_code_longlat'); }

    /**
     * @return array<int, Longlat>  Sequence titik non-null, sudah resolve ke Longlat.
     */
    public function pointsSequence(): array
    {
        $this->loadMissing(['point1', 'point2', 'point3', 'point4', 'point5', 'point6']);
        return array_values(array_filter([
            $this->point1, $this->point2, $this->point3,
            $this->point4, $this->point5, $this->point6,
        ]));
    }

    /**
     * Apakah rute ini memiliki titik SPBU.
     *
     * Handheld memanggil ini (via field `has_fuel_stop` di respons API route)
     * untuk memutuskan apakah perlu menampilkan atau menyembunyikan seluruh
     * SPBU flow (arrived_spbu / form BBM / left_spbu) di checkpoint list.
     * Rute tanpa SPBU tidak akan pernah menampilkan step BBM.
     */
    public function hasFuelStop(): bool
    {
        return collect($this->pointsSequence())
            ->contains(fn(Longlat $p) => $p->isFuelStop());
    }

    /**
     * @return array<int, Longlat>  Hanya titik-titik SPBU dalam rute ini.
     */
    public function fuelStops(): array
    {
        return array_values(array_filter(
            $this->pointsSequence(),
            fn(Longlat $p) => $p->isFuelStop()
        ));
    }
}
