<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('drvhub_users', 'auth_token')) {
            Schema::table('drvhub_users', function (Blueprint $table) {
                // DEV token sederhana, dipakai sebelum Sanctum dipasang.
                $table->string('auth_token', 80)->nullable()->after('password_hash');
            });
        }

        // SQL Server menganggap multiple NULL sebagai duplikat pada UNIQUE biasa,
        // jadi pakai FILTERED unique index (WHERE auth_token IS NOT NULL).
        DB::statement('IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = \'uq_drvhub_users_auth_token\' AND object_id = OBJECT_ID(\'dbo.drvhub_users\')) CREATE UNIQUE INDEX uq_drvhub_users_auth_token ON drvhub_users(auth_token) WHERE auth_token IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS uq_drvhub_users_auth_token ON drvhub_users');

        Schema::table('drvhub_users', function (Blueprint $table) {
            $table->dropColumn('auth_token');
        });
    }
};
