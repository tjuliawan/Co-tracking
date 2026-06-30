<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sqlsrv')->table('drv_tr_spk_h', function (Blueprint $table) {
            $table->string('drv_win', 5)->nullable()->after('drv_rcm_status');
        });
    }

    public function down(): void
    {
        Schema::connection('sqlsrv')->table('drv_tr_spk_h', function (Blueprint $table) {
            $table->dropColumn('drv_win');
        });
    }
};
