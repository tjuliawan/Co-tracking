<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('drvhub_work_orders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('code', 30);                 // nomor SPK human-readable
            $table->string('qr_token', 64);             // ULID/UUID di QR
            $table->string('manual_code', 10);          // fallback 8 digit
            $table->unsignedBigInteger('pool_id');
            $table->unsignedBigInteger('delivery_id')->nullable();
            $table->unsignedBigInteger('shuttle_trip_id')->nullable();

            // Rencana awal dispatcher
            $table->string('route_summary', 500)->nullable();
            $table->string('required_truck_type', 50)->nullable();
            $table->unsignedBigInteger('suggested_driver_id')->nullable();
            $table->unsignedBigInteger('suggested_truck_id')->nullable();
            $table->boolean('allow_reassign')->default(false);

            // Hasil claim setelah scan-open
            $table->unsignedBigInteger('claimed_driver_id')->nullable();
            $table->unsignedBigInteger('claimed_truck_id')->nullable();

            $table->string('status', 20)->default('issued'); // issued|accepted|in_progress|closed|expired|cancelled|released
            $table->dateTime('issued_at')->useCurrent();
            $table->dateTime('expires_at');
            $table->dateTime('accepted_at')->nullable();
            $table->decimal('accept_lat', 10, 7)->nullable();
            $table->decimal('accept_lng', 10, 7)->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->decimal('close_lat', 10, 7)->nullable();
            $table->decimal('close_lng', 10, 7)->nullable();
            $table->unsignedBigInteger('issued_by');

            $table->unique('code', 'uq_drvhub_work_orders_code');
            $table->unique('qr_token', 'uq_drvhub_work_orders_qr_token');
            $table->index(['suggested_driver_id', 'status'], 'ix_drvhub_work_orders_suggested_driver');
            $table->index(['claimed_driver_id', 'status'], 'ix_drvhub_work_orders_claimed_driver');
            $table->index('pool_id', 'ix_drvhub_work_orders_pool');
            $table->index('expires_at', 'ix_drvhub_work_orders_expires');
            // FK fisik dihilangkan.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drvhub_work_orders');
    }
};
