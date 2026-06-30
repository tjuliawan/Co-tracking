<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    protected $table = 'drv_audit_logs';

    protected $guarded = ['id'];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * Helper cepat untuk mencatat log.
     */
    public static function log(string $action, $model = null, ?array $oldValues = null, ?array $newValues = null): self
    {
        // Deteksi user yang sedang login di guard 'drvhub_web'
        $user = Auth::guard('drvhub_web')->user();

        return self::create([
            'action'      => $action,
            'model_type'  => $model ? get_class($model) : null,
            'model_id'    => $model ? $model->getKey() : null,
            'user_id'     => $user ? $user->id : null,
            'user_name'   => $user ? $user->usr_loginname : 'system',
            'old_values'  => $oldValues,
            'new_values'  => $newValues,
            'ip_address'  => request()->ip(),
        ]);
    }
}
