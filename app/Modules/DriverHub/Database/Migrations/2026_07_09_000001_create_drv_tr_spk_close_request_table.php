<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel permintaan force-close SPK dari driver.
 *
 * Dibuat saat driver tiba di pool tetapi CO tracking belum selesai (event
 * unloaded/loaded/left_spbu belum dikonfirmasi). Driver mengajukan alasan
 * ke dispatcher; dispatcher approve → SPK di-force-close + status_co_tracking = 1.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('drv_tr_spk_close_request', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('drv_spk_code', 40)->index();
            $t->unsignedBigInteger('drv_driver_id')->nullable();
            $t->string('drv_reason', 500)->nullable();
            $t->string('drv_last_event', 40)->nullable();
            $t->string('drv_status', 20)->default('pending');  // pending|approved|rejected
            $t->decimal('drv_latitude', 10, 7)->nullable();
            $t->decimal('drv_longitude', 10, 7)->nullable();
            $t->string('drv_nomor_rekening', 50)->nullable();
            $t->string('drv_reject_reason', 500)->nullable();
            $t->string('drv_approved_by', 60)->nullable();
            $t->dateTime('drv_approved_at')->nullable();
            $t->string('rec_usercreated', 60)->nullable();
            $t->string('rec_userupdated', 60)->nullable();
            $t->dateTime('rec_datecreated')->useCurrent();
            $t->dateTime('rec_dateupdated')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drv_tr_spk_close_request');
    }
};
