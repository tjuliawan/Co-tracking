<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection('sqlsrv')->table('drv_tr_spk_h', function (Blueprint $table) {
            $table->tinyInteger('drv_wajib_bbm')->default(0)->after('drv_status')->comment('0: Bisa lewati SPBU, 1: Wajib isi BBM di titik SPBU');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('sqlsrv')->table('drv_tr_spk_h', function (Blueprint $table) {
            $table->dropColumn('drv_wajib_bbm');
        });
    }
};
