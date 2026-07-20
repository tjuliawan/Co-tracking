<?php

namespace App\Modules\DriverHub\Http\Resources;

use App\Modules\DriverHub\Models\Spk;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Spk
 */
class SpkResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'              => $this->id,
            'drv_spk_code'    => $this->drv_spk_code,
            'drv_dn_code'     => $this->drv_tr_dn_finalcode,
            'drv_tr_dn_finalcode' => $this->drv_tr_dn_finalcode,
            'drv_spk_date'    => optional($this->drv_spk_date)->toIso8601String(),
            'drv_date_start'  => optional($this->drv_date_start)->toIso8601String(),
            'drv_date_end'    => optional($this->drv_date_end)->toIso8601String(),
            'drv_vehicle_code'=> $this->drv_vehicle_code,
            'drv_status'           => $this->drv_status,
            'drv_close_type'       => $this->drv_close_type,
            'drv_cancel_reason'    => $this->drv_cancel_reason,
            'drv_wajib_bbm'        => (bool) $this->drv_wajib_bbm,
            'drv_note'             => $this->drv_note,
            'drv_nomor_rekening'   => $this->drv_nomor_rekening,
            'rec_areacode'    => $this->rec_areacode,
            'rec_comcode'     => $this->rec_comcode,

            // Snapshot RCM (di-refresh dispatcher dari tr_kp_order_DN).
            'rcm_snapshot' => [
                'driver_code'      => $this->drv_rcm_drv_id,
                'helper_code'      => $this->drv_helper_code,
                'typetruck'        => $this->drv_typetruck,
                'subtypetruck'     => $this->drv_subtypetruck,
                'tankerno'         => $this->drv_tankerno,
                'segel_isi'        => $this->drv_segelisi,
                'segel_kosong'     => $this->drv_segelkosong,
                'uj_code'          => $this->drv_uj_code,
                'uj_value'         => $this->drv_uj_value !== null ? (float) $this->drv_uj_value : null,
                'uj_status'        => $this->drv_uj_status,
                'total_distance'   => $this->drv_total_distance !== null ? (float) $this->drv_total_distance : null,
                'dn_product_qty'   => $this->drv_dn_product_qty !== null ? (float) $this->drv_dn_product_qty : null,
                'rcm_status'       => $this->drv_rcm_status,
                'dn_date'          => optional($this->drv_dn_date)->toIso8601String(),
                'synced_at'        => optional($this->drv_rcm_synced_at)->toIso8601String(),
            ],

            'driver' => $this->whenLoaded('driver', fn () => [
                'id'             => $this->driver->id,
                'usr_loginname'  => $this->driver->usr_loginname,
                'usr_loginemail' => $this->driver->usr_loginemail,
            ]),

            'from' => $this->whenLoaded('fromLonglat', fn () => $this->presentLonglat($this->fromLonglat)),
            'dest' => $this->whenLoaded('destLonglat', fn () => $this->presentLonglat($this->destLonglat)),

            'route' => $this->whenLoaded('route', fn () => $this->presentRoute()),

            'meta' => $this->whenLoaded('meta', fn () => $this->presentMeta()),

            'events' => $this->whenLoaded('events', fn () => $this->events->map(fn ($e) => [
                'id'                  => $e->id,
                'event'               => $e->drv_event,
                'dest_code'           => $e->drv_dest_code,
                'latitude'            => (float) $e->drv_latitude,
                'longitude'           => (float) $e->drv_longitude,
                'distance_m'          => (float) $e->drv_distance_m,
                'surat_jalan_no'      => $e->drv_surat_jalan_no,
                'tanda_terima_no'     => $e->drv_tanda_terima_no,
                'qty_full'            => $e->drv_qty_full !== null ? (float) $e->drv_qty_full : null,
                'qty_empty'           => $e->drv_qty_empty !== null ? (float) $e->drv_qty_empty : null,
                'actor_loginname'     => $e->drv_actor_loginname,
                'note'                => $e->drv_note,
                'created_at'          => optional($e->rec_datecreated)->toIso8601String(),
            ])->values()),

            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($it) => [
                'id'               => $it->id,
                'drv_product_code' => $it->drv_product_code,
                'drv_product_desc' => $it->drv_product_desc,
                'drv_qty_plan'     => (float) $it->drv_qty_plan,
                'drv_qty_sent'     => (float) $it->drv_qty_sent,
                'drv_qty_confirm'  => (float) $it->drv_qty_confirm,
                'drv_dntype_code'  => $it->drv_dntype_code,
                'drv_note'         => $it->drv_note,
            ])->values()),

            // Close request terakhir — Android pakai untuk deteksi state "Menunggu Approval Dispatcher".
            'close_request' => $this->whenLoaded('closeRequest', function () {
                $r = $this->closeRequest;
                return $r ? [
                    'id'                => $r->id,
                    'drv_status'        => $r->drv_status,
                    'drv_last_event'    => $r->drv_last_event,
                    'drv_reject_reason' => $r->drv_reject_reason,
                    'drv_approved_by'   => $r->drv_approved_by,
                    'drv_approved_at'   => optional($r->drv_approved_at)->toIso8601String(),
                ] : null;
            }),

            'bbm_logs' => $this->whenLoaded('bbmLogs', fn () => $this->bbmLogs->map(fn ($b) => [
                'id'                  => $b->id,
                'drv_spbu_code'       => $b->drv_spbu_code,
                'drv_jenis_bbm'       => $b->drv_jenis_bbm,
                'drv_liter'           => (float) $b->drv_liter,
                'drv_harga_per_liter' => (float) $b->drv_harga_per_liter,
                'drv_total'           => (float) $b->drv_total,
                'drv_km_meter'        => $b->drv_km_meter,
                'drv_approval_status' => $b->drv_approval_status,
                'drv_approved_by'     => $b->drv_approved_by,
                'drv_approved_at'     => optional($b->drv_approved_at)->toIso8601String(),
                'drv_rejection_reason'=> $b->drv_rejection_reason,
                'created_at'          => optional($b->rec_datecreated)->toIso8601String(),
            ])->values()),
        ];
    }

    private function presentLonglat($ll): ?array
    {
        if (! $ll) {
            return null;
        }
        return [
            'drv_code_longlat' => $ll->drv_code_longlat,
            'drv_codedesc'     => $ll->drv_codedesc,
            'drv_name'         => $ll->drv_name,
            'latitude'         => (float) $ll->drv_latitude,
            'longitude'        => (float) $ll->drv_longitude,
            'address'          => $ll->drv_address,
            // Back-compat aliases (Android lama mungkin baca drv_dest_*):
            'drv_dest_code'    => $ll->drv_code_longlat,
            'drv_dest_desc'    => $ll->drv_name,
        ];
    }

    private function presentRoute(): ?array
    {
        $r = $this->route;
        if (! $r) {
            return null;
        }

        // Gunakan effective points agar approved override tersubstitusi.
        // Driver app dan geofence keduanya akan melihat titik yang sama.
        $effectivePoints = $this->resource->effectiveRoutePoints();

        $points    = [];
        $fuelStops = [];
        foreach ($effectivePoints as $i => $ll) {
            $present  = $this->presentLonglat($ll);
            $points[] = [
                'index'   => $i,
                'longlat' => $present,
            ];
            if ($ll && $ll->drv_codedesc === \App\Modules\DriverHub\Models\Longlat::CODEDESC_SPBU) {
                $fuelStops[] = $present;
            }
        }

        return [
            'route_vhcl_code'  => $r->route_vhcl_code,
            'drv_route_desc'   => $r->drv_route_desc,
            'points'           => $points,
            'has_fuel_stop'    => count($fuelStops) > 0,
            'fuel_stops'       => $fuelStops,
            'spbu_after_depo'  => $this->resource->routeSpbuAfterDepo(),
        ];
    }

    private function presentMeta(): ?array
    {
        $m = $this->meta;
        if (! $m) {
            return null;
        }
        return [
            'qr_token'                => $m->drv_qr_token,
            'manual_code'             => $m->drv_manual_code,
            'expires_at'              => optional($m->drv_expires_at)->toIso8601String(),
            'allow_reassign'          => (bool) $m->drv_allow_reassign,
            'suggested_driver_id'     => $m->drv_suggested_driver_id,
            'suggested_vehicle_code'  => $m->drv_suggested_vehicle_code,
            'pool'                    => $this->presentLonglat($m->relationLoaded('pool') ? $m->pool : $m->pool),
            // true = titik scan awal sama dengan titik muat (mis. rute water tanker PABRIK→PABRIK).
            // Android pakai ini untuk skip step 'arrived_pabrik' karena driver sudah di sana.
            'scan_point_is_origin'    => !empty($m->drv_pool_dest_code)
                                            && $m->drv_pool_dest_code === $this->drv_from_code,
            'accepted_at'             => optional($m->drv_accepted_at)->toIso8601String(),
            'accept_lat'              => $m->drv_accept_lat !== null ? (float) $m->drv_accept_lat : null,
            'accept_lng'              => $m->drv_accept_lng !== null ? (float) $m->drv_accept_lng : null,
            'closed_at'               => optional($m->drv_closed_at)->toIso8601String(),
            'close_lat'               => $m->drv_close_lat !== null ? (float) $m->drv_close_lat : null,
            'close_lng'               => $m->drv_close_lng !== null ? (float) $m->drv_close_lng : null,
        ];
    }
}
