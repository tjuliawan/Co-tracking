<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hasil olahan data mentah CO Planning jadi format kerja (mis. "GY Caringin").
 * Dispatcher pilih baris dari drv_tr_coplan_import_d lalu lengkapi Client/Route
 * Vehicle/Vehicle/Driver/Helper/Window/Week. Semua format berbagi struktur
 * kolom yang sama — dibedakan oleh drv_format_code, bukan tabel terpisah per
 * format, supaya format baru (TIV, TUA, dst) tidak perlu migration baru.
 *
 * Client/Route Vehicle/Vehicle/Helper berasal dari RCM (koneksi terpisah,
 * tidak bisa di-join langsung) — kode & label dicache di baris ini saat
 * dibuat, pola sama seperti drv_tr_spk_h mencache data driver dari RCM.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drv_tr_coplan_assignment', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('drv_coplan_d_id');
            $t->string('drv_format_code', 30);

            $t->string('drv_co', 50)->nullable();
            $t->string('drv_date', 50)->nullable();
            $t->string('drv_product', 255)->nullable();
            $t->string('drv_from', 255)->nullable();
            $t->string('drv_to', 255)->nullable();
            $t->decimal('drv_qty', 14, 2)->nullable();

            $t->string('drv_client_code', 30)->nullable();
            $t->string('drv_client_name', 150)->nullable();

            $t->string('drv_route_vehicle_code', 30)->nullable();
            $t->string('drv_route_vehicle_name', 150)->nullable();

            $t->string('drv_vehicle_code', 30)->nullable();
            $t->string('drv_vehicle_name', 150)->nullable();

            $t->unsignedBigInteger('drv_driver_id')->nullable();

            $t->string('drv_helper_code', 30)->nullable();
            $t->string('drv_helper_name', 150)->nullable();

            $t->string('drv_window', 50)->nullable();
            $t->string('drv_week', 20)->nullable();

            $t->tinyInteger('rec_status')->default(1);
            $t->string('rec_areacode', 50);
            $t->string('rec_comcode', 100);
            $t->string('rec_usercreated', 60)->nullable();
            $t->string('rec_userupdated', 60)->nullable();
            $t->dateTime('rec_datecreated')->useCurrent();
            $t->dateTime('rec_dateupdated')->useCurrent();

            $t->index('drv_format_code', 'ix_coplan_assign_format');
            $t->foreign('drv_coplan_d_id', 'fk_coplan_assign_d')
                ->references('id')->on('drv_tr_coplan_import_d')->cascadeOnDelete();
            $t->foreign('drv_driver_id', 'fk_coplan_assign_driver')
                ->references('id')->on('drv_users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drv_tr_coplan_assignment');
    }
};
