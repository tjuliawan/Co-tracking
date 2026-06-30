<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('drv_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action', 50)->index();
            $table->string('model_type', 100)->nullable()->index();
            $table->string('model_id', 50)->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable(); // Siapa dispatcher/admin yang melakukan
            $table->string('user_name', 100)->nullable(); // Simpan nama walau id null
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drv_audit_logs');
    }
};
