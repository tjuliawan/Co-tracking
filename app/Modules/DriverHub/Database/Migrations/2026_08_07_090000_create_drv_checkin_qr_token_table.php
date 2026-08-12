<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `drv_checkin_qr_token` — token QR check-in yang rotasi per pool.
 *
 * Di-generate/di-upsert oleh app web Absensi Driver (ditampilkan sebagai
 * QR di layar kiosk pool, valid 10 menit), divalidasi di sini lewat
 * CheckinService. Screenshot/foto QR lama jadi tidak berguna setelah
 * token-nya expired — beda dengan kode pool mentah (drv_code_longlat)
 * yang permanen dan tetap didukung sebagai fallback input manual.
 *
 * 1 baris per pool (unique pool_code) — rotasi = timpa baris yang sama,
 * bukan tambah baris baru, supaya token lama otomatis tidak valid lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drv_checkin_qr_token', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('pool_code', 20);
            $table->string('token', 40);
            $table->dateTime('expires_at');
            $table->dateTime('rec_datecreated')->useCurrent();
            $table->dateTime('rec_dateupdated')->useCurrent();

            $table->unique('pool_code', 'uq_drv_checkin_qr_token_pool');
            $table->unique('token', 'uq_drv_checkin_qr_token_token');
            $table->index('expires_at', 'ix_drv_checkin_qr_token_expires');

            $table->foreign('pool_code', 'fk_drv_checkin_qr_token_pool')
                ->references('drv_code_longlat')->on('drv_tr_longlat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drv_checkin_qr_token');
    }
};
