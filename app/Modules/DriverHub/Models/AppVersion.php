<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Rilis APK Android driver (in-app update). Append-only.
 *
 * @property int         $id
 * @property int         $drv_version_code
 * @property string      $drv_version_name
 * @property string      $drv_apk_path      path relatif di disk 'public'
 * @property string|null $drv_release_notes
 * @property bool        $drv_force_update
 */
class AppVersion extends Model
{
    protected $table = 'drv_app_versions';

    const CREATED_AT = 'rec_datecreated';
    const UPDATED_AT = null;

    protected $fillable = [
        'drv_version_code', 'drv_version_name', 'drv_apk_path',
        'drv_release_notes', 'drv_force_update', 'rec_usercreated',
    ];

    protected $casts = [
        'drv_force_update' => 'boolean',
    ];

    public function apkUrl(): string
    {
        return Storage::disk('public')->url($this->drv_apk_path);
    }

    public static function latest(): ?self
    {
        return static::query()->orderByDesc('drv_version_code')->first();
    }
}
