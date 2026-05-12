<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('drvhub_trucks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('branch_id');
            $table->string('plate_number', 20);
            $table->string('brand', 60)->nullable();
            $table->string('model', 60)->nullable();
            $table->string('truck_type', 50)->nullable(); // mis. box_4ton, reefer
            $table->integer('capacity_kg')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('plate_number', 'uq_drvhub_trucks_plate_number');
            $table->index('branch_id', 'ix_drvhub_trucks_branch');
            // FK fisik dihilangkan.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drvhub_trucks');
    }
};
