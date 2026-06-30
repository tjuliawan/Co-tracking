<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sqlsrv')->table('drv_tr_spk_h', function (Blueprint $table) {
            // Siapa yang mengajukan pembatalan dan alasannya
            $table->string('drv_cancel_by', 100)->nullable()->after('drv_note');
            $table->string('drv_cancel_reason', 500)->nullable()->after('drv_cancel_by');
            // Status proses pembatalan: pending | approved | rejected
            $table->string('drv_cancel_status', 20)->nullable()->after('drv_cancel_reason');
            // SPV yang meng-approve/reject + alasan jika ditolak
            $table->string('drv_cancel_approved_by', 100)->nullable()->after('drv_cancel_status');
            $table->string('drv_cancel_reject_reason', 500)->nullable()->after('drv_cancel_approved_by');
            // Timestamps
            $table->dateTime('drv_cancel_requested_at')->nullable()->after('drv_cancel_reject_reason');
            $table->dateTime('drv_cancel_actioned_at')->nullable()->after('drv_cancel_requested_at');
        });
    }

    public function down(): void
    {
        Schema::connection('sqlsrv')->table('drv_tr_spk_h', function (Blueprint $table) {
            $table->dropColumn([
                'drv_cancel_by',
                'drv_cancel_reason',
                'drv_cancel_status',
                'drv_cancel_approved_by',
                'drv_cancel_reject_reason',
                'drv_cancel_requested_at',
                'drv_cancel_actioned_at',
            ]);
        });
    }
};
