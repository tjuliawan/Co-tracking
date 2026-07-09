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
        Schema::table('drv_tr_spk_h', function (Blueprint $table) {
            $table->string('drv_co_code')->nullable()->after('drv_spk_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drv_tr_spk_h', function (Blueprint $table) {
            $table->dropColumn('drv_co_code');
        });
    }
};
