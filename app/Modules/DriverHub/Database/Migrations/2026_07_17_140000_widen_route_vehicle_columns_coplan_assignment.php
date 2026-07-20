<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * drv_route_vehicle_code/name awalnya disamakan dengan kolom kode RCM
 * lain (30/150 char) — ternyata RCM.ms_routevehicle.routveh_code &
 * routveh_desc itu string deskriptif panjang (mis. "Caringin-Danone-
 * TIV-Ciputat (GY 864-18 Jugrack)-HINO-GY2PU1MAqua Isi"), bukan kode
 * pendek. Terukur: max routveh_code 81 char, max routveh_desc 142 char,
 * gabungan label bisa sampai ~226 char. Perbesar ke 500 biar aman untuk
 * data RCM yang lebih panjang di masa depan juga.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drv_tr_coplan_assignment', function (Blueprint $t) {
            $t->string('drv_route_vehicle_code', 500)->nullable()->change();
            $t->string('drv_route_vehicle_name', 500)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('drv_tr_coplan_assignment', function (Blueprint $t) {
            $t->string('drv_route_vehicle_code', 30)->nullable()->change();
            $t->string('drv_route_vehicle_name', 150)->nullable()->change();
        });
    }
};
