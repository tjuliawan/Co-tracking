<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah kolom untuk sistem approval berbasis waktu pada route override.
 *
 * drv_approved_by_role  — siapa yang approve: 'spv' | 'dispatcher_offhours'
 * drv_spv_review_needed — 1 jika di-approve dispatcher di luar jam kerja, perlu review SPV
 * drv_spv_reviewed_at   — kapan SPV menandai sudah direview
 * drv_spv_reviewed_by   — nama SPV yang mereview
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sqlsrv')->table('drv_tr_spk_route_override', function (Blueprint $table) {
            $table->string('drv_approved_by_role', 30)->nullable()->after('drv_approved_by');
            $table->tinyInteger('drv_spv_review_needed')->default(0)->after('drv_approved_by_role');
            $table->dateTime('drv_spv_reviewed_at')->nullable()->after('drv_spv_review_needed');
            $table->string('drv_spv_reviewed_by', 100)->nullable()->after('drv_spv_reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::connection('sqlsrv')->table('drv_tr_spk_route_override', function (Blueprint $table) {
            $table->dropColumn([
                'drv_approved_by_role',
                'drv_spv_review_needed',
                'drv_spv_reviewed_at',
                'drv_spv_reviewed_by',
            ]);
        });
    }
};
