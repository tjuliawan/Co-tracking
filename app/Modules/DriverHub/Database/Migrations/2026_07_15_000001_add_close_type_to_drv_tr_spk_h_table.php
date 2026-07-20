<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda cara SPK ditutup: scan-close normal oleh driver, atau force-close
 * via persetujuan dispatcher atas SpkCloseRequest ("selesai dengan catatan").
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection('sqlsrv')->table('drv_tr_spk_h', function (Blueprint $table) {
            $table->string('drv_close_type', 20)->default('normal')->after('drv_status')
                ->comment('normal: scan-close biasa oleh driver, request: force-close via approval dispatcher (SpkCloseRequest)');
            $table->unsignedBigInteger('drv_closed_via_request_id')->nullable()->after('drv_close_type')
                ->comment('Referensi logis ke drv_tr_spk_close_request.id (tanpa FK constraint) — hanya terisi bila drv_close_type = request');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('sqlsrv')->table('drv_tr_spk_h', function (Blueprint $table) {
            $table->dropColumn(['drv_close_type', 'drv_closed_via_request_id']);
        });
    }
};
