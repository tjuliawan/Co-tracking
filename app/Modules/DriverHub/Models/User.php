<?php

namespace App\Modules\DriverHub\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'drvhub_users';

    protected $fillable = [
        'branch_id', 'username', 'email', 'phone', 'password_hash',
        'auth_token', 'full_name', 'role', 'status', 'last_login_at',
    ];

    protected $hidden = [
        'password_hash', 'auth_token',
    ];

    protected $casts = [
        'last_login_at' => 'datetime',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function isDriver(): bool
    {
        return $this->role === 'driver';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin'], true);
    }
}
