<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soft-delete via rec_status di drv_tr_spk_h.
 *
 *   rec_status = 1  → aktif  (default)
 *   rec_status = 0  → terhapus (soft-deleted, tidak muncul di dashboard/listing)
 *
 * Semua query Spk model otomatis di-filter WHERE rec_status = 1
 * via global scope yang terdaftar di Spk::booted().
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::table('drv_tr_spk_h', function (Blueprint $t) {
            // Letakkan setelah kolom-kolom audit yang sudah ada.
            $t->tinyInteger('rec_status')->default(1)->after('rec_userupdated');
        });

        // Baris yang sudah ada (jika ada) dianggap aktif.
        \Illuminate\Support\Facades\DB::statement(
            "UPDATE drv_tr_spk_h SET rec_status = 1 WHERE rec_status IS NULL"
        );
    }

    public function down(): void
    {
        Schema::table('drv_tr_spk_h', function (Blueprint $t) {
            $t->dropColumn('rec_status');
        });
    }
};
