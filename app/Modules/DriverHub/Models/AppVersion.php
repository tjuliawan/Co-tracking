<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Rilis APK Android driver (in-app update). Append-only.
 *
 * File APK TIDAK diupload lewat aplikasi ini — admin host APK-nya sendiri
 * di tempat lain (statis di server lewat FTP, cloud storage, dsb) lalu
 * tempel link-nya. Ini sengaja, supaya form upload tidak kena limit
 * `post_max_size`/`upload_max_filesize` PHP untuk file besar (lihat
 * migration 2026_07_24_090000_apk_path_to_download_url_app_versions).
 *
 * @property int         $id
 * @property int         $drv_version_code
 * @property string      $drv_version_name
 * @property string      $drv_download_url  URL lengkap tempat APK di-host
 * @property string|null $drv_release_notes
 * @property bool        $drv_force_update
 */
class AppVersion extends Model
{
    protected $table = 'drv_app_versions';

    const CREATED_AT = 'rec_datecreated';
    const UPDATED_AT = null;

    protected $fillable = [
        'drv_version_code', 'drv_version_name', 'drv_download_url',
        'drv_release_notes', 'drv_force_update', 'rec_usercreated',
    ];

    protected $casts = [
        'drv_version_code' => 'integer',
        'drv_force_update' => 'boolean',
    ];

    public function apkUrl(): string
    {
        return $this->drv_download_url;
    }

    public static function latest(): ?self
    {
        return static::query()->orderByDesc('drv_version_code')->first();
    }
}
