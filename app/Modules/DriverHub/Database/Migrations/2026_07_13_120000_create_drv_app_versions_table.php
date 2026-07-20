<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat rilis APK Android driver, dipakai untuk in-app update check.
 * Append-only — IT mengunggah versi baru, tidak pernah mengedit baris lama.
 * Endpoint API mengambil baris dengan drv_version_code tertinggi.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('drv_app_versions', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedInteger('drv_version_code')->unique();
            $t->string('drv_version_name', 20);
            $t->string('drv_apk_path', 255);
            $t->text('drv_release_notes')->nullable();
            $t->boolean('drv_force_update')->default(false);
            $t->string('rec_usercreated', 60)->nullable();
            $t->dateTime('rec_datecreated')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drv_app_versions');
    }
};
