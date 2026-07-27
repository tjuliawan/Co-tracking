<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tim lapangan komplain alur "olah" (isi Driver/Vehicle/Helper/dll) baru
 * bisa terjadi SETELAH baris ditempatkan ke format — jadi tiap baris harus
 * ditempatkan dulu (drag) baru bisa diisi, satu-satu. Maunya dibalik:
 * boleh diisi dulu sebelum tahu mau ditempatkan ke format mana.
 *
 * `drv_format_code` sebelumnya NOT NULL — jadi secara skema mustahil ada
 * baris "sudah diisi tapi belum ditempatkan". Migration ini membuatnya
 * nullable: `CoplanAssignment` sekarang punya 2 keadaan — "Direncanakan"
 * (drv_format_code = NULL, sudah diisi) dan "Ditempatkan" (drv_format_code
 * terisi). Lihat CoPlanningController::bulkPlan()/pullToFormat()/unplace().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drv_tr_coplan_assignment', function (Blueprint $t) {
            $t->string('drv_format_code', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Baris "Direncanakan" (format_code null) akan gagal di-rollback
        // kalau ada datanya — sengaja tidak auto-hapus/isi paksa, biar
        // operator sadar & putuskan manual kalau memang mau rollback.
        Schema::table('drv_tr_coplan_assignment', function (Blueprint $t) {
            $t->string('drv_format_code', 30)->nullable(false)->change();
        });
    }
};
