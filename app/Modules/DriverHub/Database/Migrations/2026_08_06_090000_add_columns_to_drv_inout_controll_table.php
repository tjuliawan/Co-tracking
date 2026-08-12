<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `drv_inout_controll` sudah dibuat manual (di luar migration) dengan kolom:
 *   rec_usercreate, rec_userupdated, rec_datecreate, rec_dateupdated,
 *   register_status (char 1: 1=in, 2=out), last_spk, last_spk_status (char 1: kode 1-6).
 *
 * Migration ini HANYA menambahkan kolom yang belum ada (tidak menyentuh
 * kolom di atas): id (PK) + driver_id (link ke drv_users, tabel ini
 * sebelumnya tidak punya cara identifikasi baris milik driver mana),
 * plus kolom waktu/lokasi checkin & checkout untuk validasi geofence
 * (pola sama seperti ScanOpenSpkService) dan audit trail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drv_inout_controll', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('driver_id')->nullable()->after('id');

            $table->dateTime('checkin_at')->nullable()->after('last_spk_status');
            $table->decimal('checkin_lat', 10, 7)->nullable()->after('checkin_at');
            $table->decimal('checkin_lng', 10, 7)->nullable()->after('checkin_lat');
            $table->string('checkin_pool_code', 20)->nullable()->after('checkin_lng');

            $table->dateTime('checkout_at')->nullable()->after('checkin_pool_code');
            $table->decimal('checkout_lat', 10, 7)->nullable()->after('checkout_at');
            $table->decimal('checkout_lng', 10, 7)->nullable()->after('checkout_lat');

            $table->unique('driver_id', 'uq_drv_inout_controll_driver');
            $table->index('checkin_pool_code', 'ix_drv_inout_controll_pool');

            $table->foreign('driver_id', 'fk_drv_inout_controll_driver')
                ->references('id')->on('drv_users');
            $table->foreign('checkin_pool_code', 'fk_drv_inout_controll_pool')
                ->references('drv_code_longlat')->on('drv_tr_longlat');
        });
    }

    public function down(): void
    {
        Schema::table('drv_inout_controll', function (Blueprint $table) {
            $table->dropForeign('fk_drv_inout_controll_pool');
            $table->dropForeign('fk_drv_inout_controll_driver');
            $table->dropIndex('ix_drv_inout_controll_pool');
            $table->dropUnique('uq_drv_inout_controll_driver');
            $table->dropColumn([
                'checkout_lng', 'checkout_lat', 'checkout_at',
                'checkin_pool_code', 'checkin_lng', 'checkin_lat', 'checkin_at',
                'driver_id', 'id',
            ]);
        });
    }
};
