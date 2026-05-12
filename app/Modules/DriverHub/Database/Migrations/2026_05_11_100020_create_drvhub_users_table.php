<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('drvhub_users', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('branch_id');
            $table->string('username', 60);
            $table->string('email', 120);
            $table->string('phone', 20)->nullable();
            $table->string('password_hash', 255);
            $table->string('full_name', 150);
            $table->string('role', 20)->default('driver'); // super_admin | admin | driver
            $table->string('status', 20)->default('pending'); // pending | active | suspended
            $table->dateTime('last_login_at')->nullable();
            $table->timestamps();

            $table->unique('username', 'uq_drvhub_users_username');
            $table->unique('email', 'uq_drvhub_users_email');
            $table->index('branch_id', 'ix_drvhub_users_branch');
            $table->index(['role', 'status'], 'ix_drvhub_users_role_status');
            // FK fisik dihilangkan (lihat catatan di migration branches).
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drvhub_users');
    }
};
