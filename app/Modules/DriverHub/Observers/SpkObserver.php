<?php

namespace App\Modules\DriverHub\Observers;

use App\Modules\DriverHub\Models\DriverInOutControl;
use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkEvent;

/**
 * Sinkron drv_inout_controll.last_spk/last_spk_status setiap kali status
 * SPK berubah, dan auto-checkout (register_status=OUT) begitu SPK closed.
 *
 * Sengaja SKIP status 'issued': drv_driver_id sudah keisi sejak SPK dibuat
 * (sebelum scan-open), jadi kalau ikut disinkron, SPK baru yang dibuat
 * dispatcher untuk driver yang masih in_progress di SPK lain akan
 * menimpa last_spk_status driver itu jadi 'issued' — padahal dia masih
 * aktif kerja. Lihat 03-siklus-hidup-spk / SpkController::index yang juga
 * memperlakukan 'issued' sebagai belum "milik" driver secara app-facing.
 *
 * Hanya fire untuk model event (save()/update() pada instance Eloquent).
 * ExpireSpkCommand pakai bulk Builder::update() yang TIDAK memicu observer
 * ini — expired SPK sengaja tidak ikut auto-checkout di iterasi ini.
 */
class SpkObserver
{
    public function saved(Spk $spk): void
    {
        if (empty($spk->drv_driver_id)) {
            return;
        }

        if (! $spk->wasRecentlyCreated && ! $spk->wasChanged(['drv_status', 'drv_driver_id'])) {
            return;
        }

        if ($spk->drv_status === Spk::STATUS_ISSUED) {
            return;
        }

        $statusCode = DriverInOutControl::codeForSpkStatus($spk->drv_status);
        if ($statusCode === null) {
            return;
        }

        $control = DriverInOutControl::query()->firstOrCreate(
            ['driver_id' => $spk->drv_driver_id],
            ['register_status' => DriverInOutControl::REGISTER_OUT],
        );

        $control->last_spk        = $spk->drv_spk_code;
        $control->last_spk_status = $statusCode;

        if ($spk->drv_status === Spk::STATUS_CLOSED) {
            $control->register_status = DriverInOutControl::REGISTER_OUT;
            // Sengaja simpan wall-clock WIB langsung (bukan UTC seperti
            // kolom timestamp lain di sistem ini) — permintaan eksplisit
            // supaya drv_inout_controll.checkout_at gampang dibaca manual
            // dari DB tanpa perlu konversi. Makanya TIDAK pakai ->wib() lagi
            // saat DITAMPILKAN di dashboard Absensi Driver untuk kolom ini.
            $control->checkout_at = now()->wib();

            $lastCloseEvent = SpkEvent::query()
                ->where('drv_spk_code', $spk->drv_spk_code)
                ->where('drv_event', SpkEvent::EVENT_SCAN_CLOSE)
                ->latest('rec_datecreated')
                ->first();

            if ($lastCloseEvent) {
                $control->checkout_lat = $lastCloseEvent->drv_latitude;
                $control->checkout_lng = $lastCloseEvent->drv_longitude;
            }
        }

        $control->save();
    }
}
