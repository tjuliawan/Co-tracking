<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel override titik rute per-SPK.
 *
 * Setiap baris merepresentasikan satu permohonan perubahan titik (point 1–6)
 * pada sebuah SPK, terlepas dari template rute master (drv_ms_route).
 * Riwayat permohonan (termasuk yang ditolak) dipertahankan selamanya —
 * hanya baris dengan override_status = 'approved' yang berlaku aktif.
 *
 * Kolom penting:
 *   drv_point_pos    = posisi titik dalam rute (1–6, sesuai ms_point_1 .. ms_point_6)
 *   drv_orig_code    = kode titik asli dari template rute
 *   drv_new_code     = kode titik pengganti yang diajukan dispatcher
 *   override_status  = 'pending' | 'approved' | 'rejected'
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sqlsrv')->create('drv_tr_spk_route_override', function (Blueprint $table) {
            $table->id();

            // Relasi ke SPK
            $table->unsignedBigInteger('drv_spk_id');
            $table->string('drv_spk_code', 50);

            // Posisi titik yang di-override (1–6)
            $table->tinyInteger('drv_point_pos')->unsigned();

            // Titik asli (dari template rute) vs titik pengganti
            $table->string('drv_orig_code', 50)->nullable();
            $table->string('drv_new_code', 50);

            // Permohonan oleh dispatcher
            $table->string('drv_reason', 500);
            $table->string('drv_requested_by', 100);
            $table->dateTime('drv_requested_at');

            // Status & keputusan SPV
            $table->string('drv_override_status', 20)->default('pending');
            $table->string('drv_approved_by', 100)->nullable();
            $table->string('drv_reject_reason', 500)->nullable();
            $table->dateTime('drv_actioned_at')->nullable();

            // Soft-delete compat
            $table->tinyInteger('rec_status')->default(1);
            $table->dateTime('rec_datecreated')->useCurrent();
            $table->dateTime('rec_dateupdated')->useCurrent()->useCurrentOnUpdate();

            // Index untuk lookup cepat per SPK
            $table->index(['drv_spk_id', 'drv_override_status'], 'idx_spk_override_status');
            $table->index(['drv_spk_code'], 'idx_spk_code_override');
            $table->index(['drv_override_status'], 'idx_override_status');
        });
    }

    public function down(): void
    {
        Schema::connection('sqlsrv')->dropIfExists('drv_tr_spk_route_override');
    }
};
