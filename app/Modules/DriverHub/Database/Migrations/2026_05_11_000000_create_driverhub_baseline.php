<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline DriverHub — konsolidasi seluruh schema modul Driver_Hub
 * dalam satu migration. Menggantikan 27 file migrasi historis
 * (create + rename + restructure) menjadi state akhir saja.
 *
 * Cakupan: HANYA koneksi default (driverhub). RCM_HGS_DUMMY TIDAK
 * disentuh sama sekali.
 *
 * Daftar tabel (8 total):
 *   Master internal:
 *     - drv_users         (akun aplikasi; rec_areacode/rec_comcode snapshot dari
 *                          RCM_HGS_DUMMY.ms_cabang)
 *   Master operasional (titik & rute):
 *     - drv_tr_longlat
 *     - drv_ms_route
 *   Transaksi SPK:
 *     - drv_tr_spk_h
 *     - drv_tr_spk_d
 *     - drv_tr_spk_meta
 *     - drv_tr_spk_event
 *     - drv_tr_spk_proof
 *
 * Master company & cabang TIDAK dibuat di sini — sumber kebenaran ada di
 * RCM_HGS_DUMMY.ms_company / ms_cabang (read-only). Login & register sudah
 * query langsung ke RCM.
 *
 * Catatan: legacy tables (drv_work_orders, drv_work_order_events,
 * drv_deliveries, drv_delivery_items, drv_delivery_status_logs,
 * drv_tracking_points) sudah TIDAK dibuat lagi — stack SPK adalah
 * jalur tunggal.
 */
return new class extends Migration {

    public function up(): void
    {
        // ===================================================================
        // 1) drv_users
        //    rec_comcode  ← RCM_HGS_DUMMY.ms_cabang.cab_desc
        //    rec_areacode ← RCM_HGS_DUMMY.ms_cabang.cab_code
        //    rcm_drv_id   ← RCM_HGS_DUMMY.ms_driver.Drv_Id
        //    usr_fullname ← RCM_HGS_DUMMY.ms_driver.Drv_FistName + Drv_LastName (snapshot)
        // ===================================================================
        Schema::create('drv_users', function (Blueprint $t) {
            $t->bigIncrements('id');

            $t->string('rec_comcode', 100);
            $t->string('rec_areacode', 50);

            $t->string('usr_loginname', 60);
            $t->string('usr_fullname', 120)->nullable();        // nama tampilan (mis. "Asep Ari")
            $t->string('rcm_drv_id', 80)->nullable();
            $t->string('usr_loginemail', 120);
            $t->string('password_hash', 255);
            $t->string('auth_token', 80)->nullable();
            $t->string('usr_rolecode', 20)->default('driver'); // super_admin|admin|dispatcher|driver
            $t->tinyInteger('rec_status')->default(1);         // 1=aktif, 0=nonaktif

            $t->dateTime('rec_datecreated')->useCurrent();
            $t->dateTime('rec_dateupdate')->useCurrent();

            $t->unique('usr_loginname', 'uq_drv_users_loginname');
            $t->unique('usr_loginemail', 'uq_drv_users_loginemail');
            $t->index('rec_areacode', 'ix_drv_users_areacode');
            $t->index('rec_comcode', 'ix_drv_users_comcode');
            $t->index(['usr_rolecode', 'rec_status'], 'ix_drv_users_role_status');
            $t->index('rcm_drv_id', 'ix_drv_users_rcm_drv_id');
        });

        // auth_token: filtered unique index (NULL diperbolehkan banyak).
        DB::statement(
            "IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'uq_drv_users_auth_token' "
            . "AND object_id = OBJECT_ID('dbo.drv_users')) "
            . "CREATE UNIQUE INDEX uq_drv_users_auth_token ON drv_users(auth_token) "
            . "WHERE auth_token IS NOT NULL"
        );

        // ===================================================================
        // 2) drv_tr_longlat — master titik (POOL/PABRIK/DEPO/…)
        //    Hasil merge drv_ms_longlat + drv_ms_destination lama.
        // ===================================================================
        Schema::create('drv_tr_longlat', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('drv_code_longlat', 20);        // natural key, mis. LL0001
            $t->string('drv_codedesc', 20)->nullable(); // POOL|PABRIK|DEPO|…
            $t->string('drv_name', 100)->nullable();    // display name
            $t->decimal('drv_latitude', 10, 7);
            $t->decimal('drv_longitude', 10, 7);
            $t->string('drv_address', 255)->nullable();

            $t->boolean('rec_status')->default(true);
            $t->string('rec_usercreated', 50)->nullable();
            $t->string('rec_userupdated', 50)->nullable();
            $t->timestamp('rec_datecreated')->useCurrent();
            $t->timestamp('rec_dateupdated')->useCurrent();

            $t->unique('drv_code_longlat', 'uq_drv_tr_longlat_code');
            $t->index('drv_codedesc', 'ix_drv_tr_longlat_codedesc');
            $t->index(['drv_latitude', 'drv_longitude'], 'ix_drv_tr_longlat_coord');
        });

        // ===================================================================
        // 3) drv_ms_route — master rute (sequence titik longlat)
        //    route_vhcl_code = RCM_HGS_DUMMY.tr_kp_order_DN.kporderdn_route_vhcl_code
        // ===================================================================
        Schema::create('drv_ms_route', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('route_vhcl_code', 200);
            $t->string('drv_route_desc', 200)->nullable();

            $t->string('ms_point_1', 20)->nullable();
            $t->string('ms_point_2', 20)->nullable();
            $t->string('ms_point_3', 20)->nullable();
            $t->string('ms_point_4', 20)->nullable();
            $t->string('ms_point_5', 20)->nullable();
            $t->string('ms_point_6', 20)->nullable();

            $t->tinyInteger('rec_status')->default(1);
            $t->string('rec_usercreated', 60)->nullable();
            $t->string('rec_userupdated', 60)->nullable();
            $t->dateTime('rec_datecreated')->useCurrent();
            $t->dateTime('rec_dateupdated')->useCurrent();

            $t->unique('route_vhcl_code', 'uq_drv_ms_route_code');

            for ($i = 1; $i <= 6; $i++) {
                $t->foreign("ms_point_{$i}", "fk_drv_ms_route_ms_point_{$i}")
                    ->references('drv_code_longlat')->on('drv_tr_longlat');
            }
        });

        // ===================================================================
        // 4) drv_tr_spk_h — header SPK (mirror minimal tr_kp_order_DN)
        // ===================================================================
        Schema::create('drv_tr_spk_h', function (Blueprint $t) {
            $t->bigIncrements('id');

            $t->string('drv_spk_code', 30);                       // = kporderdn_cocode
            $t->string('drv_tr_dn_finalcode', 30)->nullable();    // = kporderdn_DN_final_code
            $t->dateTime('drv_spk_date');
            $t->dateTime('drv_dn_date')->nullable();
            $t->dateTime('drv_date_start')->nullable();
            $t->dateTime('drv_date_end')->nullable();

            $t->unsignedBigInteger('drv_driver_id');              // → drv_users.id
            $t->string('drv_rcm_drv_id', 80)->nullable();         // snapshot kporderdn_Driver_code
            $t->string('drv_helper_code', 50)->nullable();

            $t->string('drv_vehicle_code', 30)->nullable();       // Vh_VhNoNew (nopol)
            $t->string('drv_typetruck', 50)->nullable();
            $t->string('drv_subtypetruck', 50)->nullable();
            $t->string('drv_tankerno', 50)->nullable();
            $t->string('drv_segelisi', 100)->nullable();
            $t->string('drv_segelkosong', 100)->nullable();

            // Uang jalan
            $t->decimal('drv_uj_value', 18, 2)->nullable();
            $t->string('drv_uj_code', 50)->nullable();
            $t->string('drv_uj_status', 20)->nullable();

            $t->decimal('drv_total_distance', 18, 2)->nullable();
            $t->decimal('drv_dn_product_qty', 18, 2)->nullable();

            // RCM-side status snapshot (terpisah dari drv_status lokal)
            $t->string('drv_rcm_status', 20)->nullable();
            $t->dateTime('drv_rcm_synced_at')->nullable();

            $t->string('drv_from_code', 20)->nullable();          // → drv_tr_longlat.drv_code_longlat
            $t->string('drv_dest_code', 20)->nullable();          // → drv_tr_longlat.drv_code_longlat
            $t->string('drv_route_vhcl_code', 200)->nullable();   // → drv_ms_route.route_vhcl_code

            $t->integer('drv_km_start')->nullable();
            $t->integer('drv_km_end')->nullable();

            $t->decimal('drv_bbm_qty', 12, 2)->default(0);
            $t->decimal('drv_bbm_value', 14, 2)->default(0);
            $t->decimal('drv_bbm_total', 14, 2)->default(0);

            $t->string('drv_status', 30)->default('planned');
            $t->text('drv_note')->nullable();

            $t->string('rec_areacode', 50);
            $t->string('rec_comcode', 100);
            $t->string('rec_usercreated', 60)->nullable();
            $t->string('rec_userupdated', 60)->nullable();
            $t->dateTime('rec_datecreated')->useCurrent();
            $t->dateTime('rec_dateupdated')->useCurrent();

            $t->unique('drv_spk_code', 'uq_drv_tr_spk_h_code');
            $t->index('drv_driver_id', 'ix_drv_tr_spk_h_driver');
            $t->index('drv_status', 'ix_drv_tr_spk_h_status');
            $t->index('drv_spk_date', 'ix_drv_tr_spk_h_date');
            $t->index('rec_areacode', 'ix_drv_tr_spk_h_areacode');
            $t->index('drv_route_vhcl_code', 'ix_drv_tr_spk_h_route');
            $t->index('drv_rcm_drv_id', 'ix_drv_tr_spk_h_rcm_drv_id');

            $t->foreign('drv_driver_id', 'fk_drv_tr_spk_h_driver')
                ->references('id')->on('drv_users');
            $t->foreign('drv_from_code', 'fk_drv_tr_spk_h_from')
                ->references('drv_code_longlat')->on('drv_tr_longlat');
            $t->foreign('drv_dest_code', 'fk_drv_tr_spk_h_dest')
                ->references('drv_code_longlat')->on('drv_tr_longlat');
            $t->foreign('drv_route_vhcl_code', 'fk_drv_tr_spk_h_route')
                ->references('route_vhcl_code')->on('drv_ms_route');
        });

        // ===================================================================
        // 5) drv_tr_spk_d — detail item produk per SPK
        // ===================================================================
        Schema::create('drv_tr_spk_d', function (Blueprint $t) {
            $t->bigIncrements('id');

            $t->unsignedBigInteger('drv_spk_id');            // → drv_tr_spk_h.id
            $t->string('drv_spk_code', 30);                  // denormalized
            $t->string('drv_product_code', 30);
            $t->string('drv_product_desc', 100)->nullable();
            $t->decimal('drv_qty_plan', 14, 2)->default(0);
            $t->decimal('drv_qty_sent', 14, 2)->default(0);
            $t->decimal('drv_qty_confirm', 14, 2)->default(0);
            $t->string('drv_dntype_code', 20)->nullable();
            $t->text('drv_note')->nullable();

            $t->string('rec_areacode', 50);
            $t->string('rec_comcode', 100);
            $t->string('rec_usercreated', 60)->nullable();
            $t->string('rec_userupdated', 60)->nullable();
            $t->dateTime('rec_datecreated')->useCurrent();
            $t->dateTime('rec_dateupdated')->useCurrent();

            $t->index('drv_spk_id', 'ix_drv_tr_spk_d_spk');
            $t->index('drv_spk_code', 'ix_drv_tr_spk_d_code');
            $t->index('drv_product_code', 'ix_drv_tr_spk_d_product');

            $t->foreign('drv_spk_id', 'fk_drv_tr_spk_d_spk')
                ->references('id')->on('drv_tr_spk_h')->cascadeOnDelete();
        });

        // ===================================================================
        // 6) drv_tr_spk_meta — metadata QR / scan-open / scan-close
        // ===================================================================
        Schema::create('drv_tr_spk_meta', function (Blueprint $t) {
            $t->bigIncrements('id');

            $t->string('drv_spk_code', 30);

            $t->string('drv_qr_token', 40);
            $t->string('drv_manual_code', 16);
            $t->dateTime('drv_expires_at');

            $t->boolean('drv_allow_reassign')->default(false);

            $t->string('drv_pool_dest_code', 20);  // → drv_tr_longlat.drv_code_longlat (POOL)

            $t->unsignedBigInteger('drv_suggested_driver_id')->nullable();
            $t->string('drv_suggested_vehicle_code', 30)->nullable();

            $t->dateTime('drv_accepted_at')->nullable();
            $t->decimal('drv_accept_lat', 10, 7)->nullable();
            $t->decimal('drv_accept_lng', 10, 7)->nullable();

            $t->dateTime('drv_closed_at')->nullable();
            $t->decimal('drv_close_lat', 10, 7)->nullable();
            $t->decimal('drv_close_lng', 10, 7)->nullable();

            $t->string('rec_areacode', 50);
            $t->string('rec_comcode', 100);
            $t->string('rec_usercreated', 60)->nullable();
            $t->string('rec_userupdated', 60)->nullable();
            $t->dateTime('rec_datecreated')->useCurrent();
            $t->dateTime('rec_dateupdated')->useCurrent();

            $t->unique('drv_spk_code', 'uq_drv_tr_spk_meta_code');
            $t->unique('drv_qr_token', 'uq_drv_tr_spk_meta_qr');
            $t->unique('drv_manual_code', 'uq_drv_tr_spk_meta_manual');
            $t->index('drv_pool_dest_code', 'ix_drv_tr_spk_meta_pool');
            $t->index('drv_expires_at', 'ix_drv_tr_spk_meta_expires');

            $t->foreign('drv_spk_code', 'fk_drv_tr_spk_meta_spk')
                ->references('drv_spk_code')->on('drv_tr_spk_h')->cascadeOnDelete();
            $t->foreign('drv_pool_dest_code', 'fk_drv_tr_spk_meta_pool')
                ->references('drv_code_longlat')->on('drv_tr_longlat');
        });

        // ===================================================================
        // 7) drv_tr_spk_event — audit log per transisi SPK
        // ===================================================================
        Schema::create('drv_tr_spk_event', function (Blueprint $t) {
            $t->bigIncrements('id');

            $t->string('drv_spk_code', 30);
            $t->string('drv_event', 30);
            $t->string('drv_dest_code', 20);   // → drv_tr_longlat.drv_code_longlat

            $t->decimal('drv_latitude', 10, 7);
            $t->decimal('drv_longitude', 10, 7);
            $t->decimal('drv_distance_m', 10, 2)->default(0);

            $t->string('drv_surat_jalan_no', 50)->nullable();
            $t->string('drv_tanda_terima_no', 50)->nullable();
            $t->decimal('drv_qty_full', 14, 2)->nullable();
            $t->decimal('drv_qty_empty', 14, 2)->nullable();

            $t->string('drv_actor_loginname', 60)->nullable();
            $t->text('drv_note')->nullable();

            $t->string('rec_areacode', 50);
            $t->string('rec_comcode', 100);
            $t->dateTime('rec_datecreated')->useCurrent();

            $t->index('drv_spk_code', 'ix_drv_tr_spk_event_spk');
            $t->index(['drv_spk_code', 'drv_event'], 'ix_drv_tr_spk_event_spk_event');
            $t->index('rec_datecreated', 'ix_drv_tr_spk_event_created');

            $t->foreign('drv_spk_code', 'fk_drv_tr_spk_event_spk')
                ->references('drv_spk_code')->on('drv_tr_spk_h')->cascadeOnDelete();
            $t->foreign('drv_dest_code', 'fk_drv_tr_spk_event_dest')
                ->references('drv_code_longlat')->on('drv_tr_longlat');
        });

        // ===================================================================
        // 8) drv_tr_spk_proof — bukti file (foto / tanda tangan)
        // ===================================================================
        Schema::create('drv_tr_spk_proof', function (Blueprint $t) {
            $t->bigIncrements('id');

            $t->string('drv_spk_code', 30);
            $t->unsignedBigInteger('drv_event_id')->nullable();
            $t->string('drv_type', 20);
            $t->string('drv_file_path', 255);
            $t->string('drv_mime', 80)->nullable();
            $t->unsignedBigInteger('drv_size_bytes')->nullable();
            $t->string('drv_hash_sha256', 64)->nullable();

            $t->string('rec_areacode', 50);
            $t->string('rec_comcode', 100);
            $t->string('rec_usercreated', 60)->nullable();
            $t->dateTime('rec_datecreated')->useCurrent();

            $t->index('drv_spk_code', 'ix_drv_tr_spk_proof_spk');
            $t->index('drv_event_id', 'ix_drv_tr_spk_proof_event');

            $t->foreign('drv_spk_code', 'fk_drv_tr_spk_proof_spk')
                ->references('drv_spk_code')->on('drv_tr_spk_h')->cascadeOnDelete();
            // NO ACTION — hindari multi-cascade SQL Server (event sudah cascade dari h).
            $t->foreign('drv_event_id', 'fk_drv_tr_spk_proof_event')
                ->references('id')->on('drv_tr_spk_event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drv_tr_spk_proof');
        Schema::dropIfExists('drv_tr_spk_event');
        Schema::dropIfExists('drv_tr_spk_meta');
        Schema::dropIfExists('drv_tr_spk_d');
        Schema::dropIfExists('drv_tr_spk_h');
        Schema::dropIfExists('drv_ms_route');
        Schema::dropIfExists('drv_tr_longlat');

        // drop filtered unique index sebelum drop tabel users
        DB::statement(
            "IF EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'uq_drv_users_auth_token' "
            . "AND object_id = OBJECT_ID('dbo.drv_users')) "
            . "DROP INDEX uq_drv_users_auth_token ON drv_users"
        );

        Schema::dropIfExists('drv_users');
    }
};
