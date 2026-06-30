<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Driver_Hub user.
 *
 * Sumber referensi (legacy, bukan FK fisik):
 *   - rec_comcode   = ms_cabang.cab_desc
 *   - rec_areacode  = ms_cabang.cab_code
 *
 * rec_status: 1 = aktif, 0 = nonaktif.
 */
class User extends Authenticatable
{
    protected $table = 'drv_users';

    public const CREATED_AT = 'rec_datecreated';
    public const UPDATED_AT = 'rec_dateupdate';

    protected $fillable = [
        'rec_comcode', 'rec_areacode',
        'usr_loginname', 'usr_fullname', 'usr_loginemail',
        'password_hash', 'auth_token',
        'usr_rolecode', 'rec_status',
        'rcm_drv_id',
        'is_password_expired',
    ];

    /**
     * Nama tampilan driver/dispatcher untuk UI.
     * Prefer usr_fullname (snapshot dari RCM.ms_driver.Drv_FistName + Drv_LastName), fallback ke usr_loginname.
     */
    public function getDisplayNameAttribute(): string
    {
        return trim((string) ($this->usr_fullname ?? '')) !== ''
            ? (string) $this->usr_fullname
            : (string) $this->usr_loginname;
    }

    protected $hidden = [
        'password_hash', 'auth_token',
    ];

    protected $casts = [
        'rec_status'          => 'boolean',
        'is_password_expired' => 'boolean',
        'rec_datecreated'     => 'datetime',
        'rec_dateupdate'      => 'datetime',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function isDriver(): bool
    {
        return $this->usr_rolecode === 'driver';
    }

    public function isDispatcher(): bool
    {
        return $this->usr_rolecode === 'dispatcher';
    }

    public function isAdmin(): bool
    {
        return in_array($this->usr_rolecode, ['admin', 'super_admin'], true);
    }

    public function isSpv(): bool
    {
        return $this->usr_rolecode === 'spv';
    }

    /**
     * Boleh login ke panel web? Hanya dispatcher & admin/super_admin.
     * Driver login lewat handheld (API), bukan web.
     */
    public function canAccessWeb(): bool
    {
        return in_array($this->usr_rolecode, ['dispatcher', 'admin', 'super_admin', 'spv'], true);
    }

    public function isActive(): bool
    {
        return (bool) $this->rec_status;
    }
}
