<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Grace period multi-PC: `drv_checkin_qr_token` di-upsert per pool (1 baris,
 * ditimpa tiap rotasi) — begitu rotasi terjadi, token LAMA hilang total dari
 * kolom `token`. Kalau ada 2 layar menampilkan QR pool yang sama dan salah
 * satu telat refresh (mis. tab browser di-throttle), driver bisa scan QR
 * yang baru saja invalid dan gagal tanpa alasan jelas.
 *
 * `previous_token` menyimpan nilai token SEBELUM rotasi terakhir, supaya
 * CheckinService bisa terima token itu untuk beberapa detik setelah rotasi
 * (lihat CheckinService::GRACE_PERIOD_SECONDS). Waktu rotasi terakhir
 * dibaca dari rec_dateupdated (sudah ada, auto-update tiap save()) — tidak
 * perlu kolom timestamp baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drv_checkin_qr_token', function (Blueprint $table) {
            $table->string('previous_token', 40)->nullable()->after('token');
        });
    }

    public function down(): void
    {
        Schema::table('drv_checkin_qr_token', function (Blueprint $table) {
            $table->dropColumn('previous_token');
        });
    }
};
