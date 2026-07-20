<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rebuild drv_tr_coplan_import_h & _d supaya kolom audit (rec_usercreated/
 * rec_userupdated/rec_datecreated/rec_dateupdated) ada di DEPAN (setelah id),
 * bukan di tengah/akhir — biar rapi kalau tabel dibuka langsung di SSMS/Azure
 * Data Studio. SQL Server tidak punya "ALTER TABLE ... MODIFY COLUMN ...
 * AFTER" seperti MySQL — satu-satunya cara pindah kolom adalah rebuild
 * tabel: bikin tabel baru dengan urutan yang benar, copy semua baris
 * (preserve id asli via IDENTITY_INSERT), baru drop yang lama. FK dari
 * drv_tr_coplan_import_d (ke _h) dan drv_tr_coplan_assignment (ke _d)
 * di-drop dulu sebelum rebuild, lalu dibuat ulang menunjuk ke tabel baru.
 *
 * Sekalian nambah drv_period_start/drv_period_end di _h — dispatcher pilih
 * periode (biasanya 1 minggu, tapi bebas custom) sebelum import Excel.
 *
 * Row count sebelum migration ini dibuat: _h=1, _d=136, assignment=21 —
 * semua id & isi dipastikan sama persis setelah rebuild (dicek manual).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drv_tr_coplan_assignment', function (Blueprint $t) {
            $t->dropForeign('fk_coplan_assign_d');
        });
        Schema::table('drv_tr_coplan_import_d', function (Blueprint $t) {
            $t->dropForeign('fk_coplan_d_h');
            $t->dropIndex('ix_coplan_d_h');
        });

        Schema::rename('drv_tr_coplan_import_h', 'drv_tr_coplan_import_h_old');
        Schema::rename('drv_tr_coplan_import_d', 'drv_tr_coplan_import_d_old');

        Schema::create('drv_tr_coplan_import_h', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('rec_usercreated', 60)->nullable();
            $t->string('rec_userupdated', 60)->nullable();
            $t->dateTime('rec_datecreated')->useCurrent();
            $t->dateTime('rec_dateupdated')->useCurrent();
            $t->string('drv_batch_code', 40)->unique();
            $t->string('drv_file_name', 255)->nullable();
            $t->date('drv_period_start')->nullable();
            $t->date('drv_period_end')->nullable();
            $t->integer('drv_total_rows')->default(0);
            $t->tinyInteger('rec_status')->default(1);
            $t->string('rec_areacode', 50);
            $t->string('rec_comcode', 100);
        });

        Schema::create('drv_tr_coplan_import_d', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->dateTime('rec_datecreated')->useCurrent();
            $t->string('drv_coplan_h_id', 40);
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
            $t->string('drv_keterangan', 255)->nullable();
            $t->string('rec_areacode', 50);
            $t->string('rec_comcode', 100);

            $t->index('drv_coplan_h_id', 'ix_coplan_d_h');
            $t->foreign('drv_coplan_h_id', 'fk_coplan_d_h')
                ->references('drv_batch_code')->on('drv_tr_coplan_import_h')
                ->cascadeOnDelete();
        });

        // SET IDENTITY_INSERT + INSERT + OFF WAJIB 1 statement/batch yang
        // sama (bukan 3 DB::statement() terpisah) — kalau dipisah, driver
        // ODBC ini bisa "lupa" IDENTITY_INSERT sudah ON pas INSERT jalan
        // (pernah gagal beneran: "Cannot insert explicit value for identity
        // column ... when IDENTITY_INSERT is set to OFF"). Untungnya DDL di
        // SQL Server transaksional — migration yang gagal tadi otomatis
        // ke-rollback bersih, tidak ada data yang hilang.
        DB::unprepared('
            SET IDENTITY_INSERT drv_tr_coplan_import_h ON;
            INSERT INTO drv_tr_coplan_import_h
                (id, rec_usercreated, rec_userupdated, rec_datecreated, rec_dateupdated,
                 drv_batch_code, drv_file_name, drv_period_start, drv_period_end,
                 drv_total_rows, rec_status, rec_areacode, rec_comcode)
            SELECT id, rec_usercreated, rec_userupdated, rec_datecreated, rec_dateupdated,
                   drv_batch_code, drv_file_name, NULL, NULL,
                   drv_total_rows, rec_status, rec_areacode, rec_comcode
            FROM drv_tr_coplan_import_h_old;
            SET IDENTITY_INSERT drv_tr_coplan_import_h OFF;
        ');

        DB::unprepared('
            SET IDENTITY_INSERT drv_tr_coplan_import_d ON;
            INSERT INTO drv_tr_coplan_import_d
                (id, rec_datecreated, drv_coplan_h_id, drv_source_name, drv_dest_name,
                 drv_planned_pickup, drv_order_id, drv_shipment_id, drv_planned_window,
                 drv_material_desc, drv_order_type, drv_truck_type, drv_planned_qty,
                 drv_no_pol, drv_lokasi, drv_keterangan, rec_areacode, rec_comcode)
            SELECT id, rec_datecreated, drv_coplan_h_id, drv_source_name, drv_dest_name,
                   drv_planned_pickup, drv_order_id, drv_shipment_id, drv_planned_window,
                   drv_material_desc, drv_order_type, drv_truck_type, drv_planned_qty,
                   drv_no_pol, drv_lokasi, drv_keterangan, rec_areacode, rec_comcode
            FROM drv_tr_coplan_import_d_old;
            SET IDENTITY_INSERT drv_tr_coplan_import_d OFF;
        ');

        Schema::dropIfExists('drv_tr_coplan_import_d_old');
        Schema::dropIfExists('drv_tr_coplan_import_h_old');

        Schema::table('drv_tr_coplan_assignment', function (Blueprint $t) {
            $t->foreign('drv_coplan_d_id', 'fk_coplan_assign_d')
                ->references('id')->on('drv_tr_coplan_import_d')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('drv_tr_coplan_assignment', function (Blueprint $t) {
            $t->dropForeign('fk_coplan_assign_d');
        });
        Schema::table('drv_tr_coplan_import_d', function (Blueprint $t) {
            $t->dropForeign('fk_coplan_d_h');
            $t->dropIndex('ix_coplan_d_h');
        });

        Schema::rename('drv_tr_coplan_import_h', 'drv_tr_coplan_import_h_new');
        Schema::rename('drv_tr_coplan_import_d', 'drv_tr_coplan_import_d_new');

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
            $t->string('drv_coplan_h_id', 40);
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
            $t->string('drv_keterangan', 255)->nullable();
            $t->string('rec_areacode', 50);
            $t->string('rec_comcode', 100);
            $t->dateTime('rec_datecreated')->useCurrent();

            $t->index('drv_coplan_h_id', 'ix_coplan_d_h');
            $t->foreign('drv_coplan_h_id', 'fk_coplan_d_h')
                ->references('drv_batch_code')->on('drv_tr_coplan_import_h')
                ->cascadeOnDelete();
        });

        DB::unprepared('
            SET IDENTITY_INSERT drv_tr_coplan_import_h ON;
            INSERT INTO drv_tr_coplan_import_h
                (id, drv_batch_code, drv_file_name, drv_total_rows, rec_status,
                 rec_areacode, rec_comcode, rec_usercreated, rec_userupdated,
                 rec_datecreated, rec_dateupdated)
            SELECT id, drv_batch_code, drv_file_name, drv_total_rows, rec_status,
                   rec_areacode, rec_comcode, rec_usercreated, rec_userupdated,
                   rec_datecreated, rec_dateupdated
            FROM drv_tr_coplan_import_h_new;
            SET IDENTITY_INSERT drv_tr_coplan_import_h OFF;
        ');

        DB::unprepared('
            SET IDENTITY_INSERT drv_tr_coplan_import_d ON;
            INSERT INTO drv_tr_coplan_import_d
                (id, drv_coplan_h_id, drv_source_name, drv_dest_name, drv_planned_pickup,
                 drv_order_id, drv_shipment_id, drv_planned_window, drv_material_desc,
                 drv_order_type, drv_truck_type, drv_planned_qty, drv_no_pol, drv_lokasi,
                 drv_keterangan, rec_areacode, rec_comcode, rec_datecreated)
            SELECT id, drv_coplan_h_id, drv_source_name, drv_dest_name, drv_planned_pickup,
                   drv_order_id, drv_shipment_id, drv_planned_window, drv_material_desc,
                   drv_order_type, drv_truck_type, drv_planned_qty, drv_no_pol, drv_lokasi,
                   drv_keterangan, rec_areacode, rec_comcode, rec_datecreated
            FROM drv_tr_coplan_import_d_new;
            SET IDENTITY_INSERT drv_tr_coplan_import_d OFF;
        ');

        Schema::dropIfExists('drv_tr_coplan_import_d_new');
        Schema::dropIfExists('drv_tr_coplan_import_h_new');

        Schema::table('drv_tr_coplan_assignment', function (Blueprint $t) {
            $t->foreign('drv_coplan_d_id', 'fk_coplan_assign_d')
                ->references('id')->on('drv_tr_coplan_import_d')->cascadeOnDelete();
        });
    }
};
