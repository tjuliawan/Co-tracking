<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur selesai CO Tracking:
 *
 *  1. drv_tr_spk_h.drv_nomor_rekening (default connection)
 *     Driver mengisi nomor rekening bank saat scan_close di pool.
 *
 *  2. tr_kp_order_DN.status_co_tracking (rcm connection, RCM_HGS_DUMMY)
 *     0 = belum di-tracking via COTracking app, 1 = sudah selesai CO Tracking.
 *     Di-set ke 1 otomatis saat driver scan_close (ScanCloseSpkService).
 */
return new class extends Migration {

    public function up(): void
    {
        // ---------------------------------------------------------------
        // 1. Tambah kolom nomor_rekening ke drv_tr_spk_h
        // ---------------------------------------------------------------
        Schema::table('drv_tr_spk_h', function (Blueprint $t) {
            $t->string('drv_nomor_rekening', 50)->nullable()->after('drv_note');
        });

        // ---------------------------------------------------------------
        // 2. Tambah kolom status_co_tracking ke tr_kp_order_DN (RCM)
        //    Guard IF NOT EXISTS agar idempotent — aman dijalankan ulang.
        // ---------------------------------------------------------------
        DB::connection('rcm')->statement("
            IF NOT EXISTS (
                SELECT 1 FROM sys.columns
                WHERE  object_id = OBJECT_ID(N'dbo.tr_kp_order_DN')
                AND    name      = 'status_co_tracking'
            )
            ALTER TABLE dbo.tr_kp_order_DN
                ADD status_co_tracking TINYINT NOT NULL DEFAULT 0
        ");
    }

    public function down(): void
    {
        Schema::table('drv_tr_spk_h', function (Blueprint $t) {
            $t->dropColumn('drv_nomor_rekening');
        });
        // Intentionally NOT dropping status_co_tracking dari RCM —
        // kolom itu dimiliki sistem external dan data historis harus dijaga.
    }
};
