<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('drvhub_deliveries', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('code', 30);
            $table->string('type', 20)->default('single_drop'); // single_drop | multi_drop | shuttle
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('driver_id')->nullable();   // baru di-set saat scan-open (claim)
            $table->unsignedBigInteger('truck_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable(); // utk single_drop = drop point
            // Pickup point untuk single_drop. Bisa berupa "alamat bebas" tanpa customer master.
            $table->string('pickup_label', 200)->nullable();
            $table->string('pickup_address', 500)->nullable();
            $table->decimal('pickup_latitude', 10, 7)->nullable();
            $table->decimal('pickup_longitude', 10, 7)->nullable();
            // Drop point detail (denormalized untuk audit). customer_id tetap dijadikan FK utama.
            $table->string('drop_label', 200)->nullable();
            $table->string('drop_address', 500)->nullable();
            $table->decimal('drop_latitude', 10, 7)->nullable();
            $table->decimal('drop_longitude', 10, 7)->nullable();
            $table->string('status', 20)->default('assigned'); // assigned|picked_up|in_transit|delivered|failed|partial
            $table->string('notes', 1000)->nullable();
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('picked_up_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->timestamps();

            $table->unique('code', 'uq_drvhub_deliveries_code');
            $table->index(['driver_id', 'status'], 'ix_drvhub_deliveries_driver_status');
            $table->index(['branch_id', 'status'], 'ix_drvhub_deliveries_branch_status');
            $table->index('scheduled_at', 'ix_drvhub_deliveries_scheduled');
            $table->index('type', 'ix_drvhub_deliveries_type');
            // FK fisik dihilangkan.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drvhub_deliveries');
    }
};
