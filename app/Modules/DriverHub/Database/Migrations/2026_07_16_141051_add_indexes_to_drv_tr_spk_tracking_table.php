<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel drv_tr_spk_tracking (breadcrumb GPS) sebelumnya tidak punya index
 * sama sekali selain primary key — foreignId()->constrained() TIDAK otomatis
 * membuat index di SQL Server. Akibatnya setiap query `WHERE spk_id = ?`
 * (halaman detail SPK + endpoint live-map yang di-poll berulang,
 * DispatcherTripController::trackingDataJson) melakukan full table scan.
 *
 * Index composite (spk_id, recorded_at) menutupi kedua pola query yang ada:
 * filter by spk_id lalu order by recorded_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drv_tr_spk_tracking', function (Blueprint $table) {
            $table->index(['spk_id', 'recorded_at'], 'idx_spk_tracking_spk_recorded');
        });
    }

    public function down(): void
    {
        Schema::table('drv_tr_spk_tracking', function (Blueprint $table) {
            $table->dropIndex('idx_spk_tracking_spk_recorded');
        });
    }
};
