<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CO Planning — alat olah data mentah client (import Excel) untuk bantu
 * dispatcher menyusun perencanaan (assign driver dll). TIDAK terhubung ke
 * drv_tr_spk_h/SPK sama sekali — murni penyimpanan & tampilan data mentah
 * apa adanya, tanpa pencocokan ke master data manapun.
 *
 * Pola header/detail sama seperti drv_tr_spk_h/drv_tr_spk_d: 1 baris header
 * per aktivitas import, N baris detail per baris Excel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drv_tr_coplan_import_h', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('drv_batch_code', 40)->unique();
            $t->string('drv_file_name', 255)->nullable();
            $t->integer('drv_total_rows')->default(0);
            $t->tinyInteger('rec_status')->default(1);
            $t->string('rec_areacode', 50);
            $t->string('rec_comcode', 100);
            $t->string('rec_usercreated', 60)->nullable();
            $t->string('rec_userupdated', 60)->nullable();
            $t->dateTime('rec_datecreated')->useCurrent();
            $t->dateTime('rec_dateupdated')->useCurrent();
        });

        Schema::create('drv_tr_coplan_import_d', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('drv_coplan_h_id', 40); // = drv_tr_coplan_import_h.drv_batch_code

            // Kolom mengikuti persis header Excel client — disimpan apa
            // adanya sebagai string, tanpa parsing/pencocokan ke master data.
            $t->string('drv_source_name', 255)->nullable();
            $t->string('drv_dest_name', 255)->nullable();
            $t->string('drv_planned_pickup', 50)->nullable();
            $t->string('drv_order_id', 50)->nullable();
            $t->string('drv_shipment_id', 50)->nullable();
            $t->string('drv_planned_window', 50)->nullable();
            $t->string('drv_material_desc', 255)->nullable();
            $t->string('drv_order_type', 50)->nullable();
            $t->string('drv_truck_type', 50)->nullable();
            $t->decimal('drv_planned_qty', 14, 2)->nullable();
            $t->string('drv_no_pol', 50)->nullable();
            $t->string('drv_lokasi', 255)->nullable();

            $t->string('rec_areacode', 50);
            $t->string('rec_comcode', 100);
            $t->dateTime('rec_datecreated')->useCurrent();

            $t->index('drv_coplan_h_id', 'ix_coplan_d_h');
            $t->foreign('drv_coplan_h_id', 'fk_coplan_d_h')
                ->references('drv_batch_code')->on('drv_tr_coplan_import_h')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drv_tr_coplan_import_d');
        Schema::dropIfExists('drv_tr_coplan_import_h');
    }
};
