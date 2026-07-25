<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Upload APK langsung lewat form web (multipart) kena limit `post_max_size`/
 * `upload_max_filesize` PHP di server ("The POST data is too large.") —
 * APK asli biasanya jauh di atas default 2-8MB PHP. Diganti jadi field
 * "Download URL": admin host APK di tempat lain (statis di server sendiri
 * lewat FTP, cloud storage, dsb) lalu tempel link-nya — form web tidak
 * pernah membawa isi file APK sama sekali.
 *
 * `drv_apk_path` (relative path di disk 'public') di-rename jadi
 * `drv_download_url` (full URL) dan dilebarkan ke 500 char. Aman di-rename
 * langsung (bukan tambah kolom baru) karena tabel `drv_app_versions` masih
 * kosong saat migration ini dibuat — belum pernah ada rilis APK sungguhan
 * yang diupload lewat fitur ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drv_app_versions', function (Blueprint $t) {
            $t->renameColumn('drv_apk_path', 'drv_download_url');
        });

        Schema::table('drv_app_versions', function (Blueprint $t) {
            $t->string('drv_download_url', 500)->change();
        });
    }

    public function down(): void
    {
        Schema::table('drv_app_versions', function (Blueprint $t) {
            $t->string('drv_download_url', 255)->change();
        });

        Schema::table('drv_app_versions', function (Blueprint $t) {
            $t->renameColumn('drv_download_url', 'drv_apk_path');
        });
    }
};
