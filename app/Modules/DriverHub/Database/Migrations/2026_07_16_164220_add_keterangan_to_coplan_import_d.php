<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom "ket" (keterangan) di file Excel client belum ada tempatnya di
 * drv_tr_coplan_import_d. Additive — tabel sudah dipakai (ada data), jadi
 * tambah kolom baru saja, tidak rebuild tabel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drv_tr_coplan_import_d', function (Blueprint $t) {
            $t->string('drv_keterangan', 255)->nullable()->after('drv_lokasi');
        });
    }

    public function down(): void
    {
        Schema::table('drv_tr_coplan_import_d', function (Blueprint $t) {
            $t->dropColumn('drv_keterangan');
        });
    }
};
