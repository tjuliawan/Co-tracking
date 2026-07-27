<?php

namespace App\Modules\DriverHub\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait FilterByArea
{
    /**
     * Boot the FilterByArea trait for a model.
     * Automatically appends a WHERE clause for rec_areacode if the currently
     * logged-in user is a dispatcher/spv (not admin) to enforce tenant isolation.
     *
     * @return void
     */
    protected static function bootFilterByArea(): void
    {
        static::addGlobalScope('area', function (Builder $builder) {
            $user = Auth::guard('drvhub_web')->user();

            if ($user && !$user->isAdmin() && !empty($user->rec_areacode)) {
                $table = $builder->getModel()->getTable();
                $builder->where($table . '.rec_areacode', $user->rec_areacode);
            }
        });
    }
}
