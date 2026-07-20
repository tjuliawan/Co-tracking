<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus kolom cache lokal usr_nomor_rekening dari drv_users.
 *
 * Keputusan produk: nomor rekening driver TIDAK boleh punya salinan/cache
 * di sistem ini sama sekali — harus selalu diambil langsung (live) dari
 * RCM.ms_driver.drv_no_rek, satu-satunya sumber kebenaran yang dikelola HRD.
 * Tidak ada endpoint/form di sistem ini (baik driver di handheld maupun
 * dispatcher di web panel) yang boleh mengubah nomor rekening — kalau
 * datanya kosong/salah, itu harus diperbaiki HRD langsung di RCM.
 *
 * Lihat AuthController::fetchRcmNoRek() dan
 * ImportSpkFromRcmService::resolveDriver() untuk pola live-lookup-nya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drv_users', function (Blueprint $table) {
            $table->dropColumn('usr_nomor_rekening');
        });
    }

    public function down(): void
    {
        Schema::table('drv_users', function (Blueprint $table) {
            $table->string('usr_nomor_rekening', 50)->nullable()->after('usr_fullname');
        });
    }
};
