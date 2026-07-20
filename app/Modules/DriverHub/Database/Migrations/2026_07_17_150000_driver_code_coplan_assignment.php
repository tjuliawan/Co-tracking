<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Driver di format CO Planning awalnya FK ke drv_users lokal (hanya driver
 * yang sudah "diimport"/provisioned ke app). Diganti jadi pola yang sama
 * dengan Client/Route Vehicle/Vehicle/Helper — kode+nama RCM.ms_driver
 * dicache di baris ini — supaya dispatcher bisa pilih dari SEMUA driver
 * aktif di RCM, bukan cuma yang sudah py akun di app ini.
 *
 * Aman: 0 baris drv_tr_coplan_assignment yang sudah py drv_driver_id
 * terisi saat migration ini dibuat (dicek langsung sebelum jalan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drv_tr_coplan_assignment', function (Blueprint $t) {
            $t->dropForeign('fk_coplan_assign_driver');
            $t->dropColumn('drv_driver_id');
            $t->string('drv_driver_code', 30)->nullable()->after('drv_vehicle_name');
            $t->string('drv_driver_name', 150)->nullable()->after('drv_driver_code');
        });
    }

    public function down(): void
    {
        Schema::table('drv_tr_coplan_assignment', function (Blueprint $t) {
            $t->dropColumn(['drv_driver_code', 'drv_driver_name']);
            $t->unsignedBigInteger('drv_driver_id')->nullable()->after('drv_vehicle_name');
            $t->foreign('drv_driver_id', 'fk_coplan_assign_driver')
                ->references('id')->on('drv_users');
        });
    }
};
