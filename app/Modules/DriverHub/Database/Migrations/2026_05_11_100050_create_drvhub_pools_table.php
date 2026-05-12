<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('drvhub_pools', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('branch_id');
            $table->string('code', 20);
            $table->string('name', 150);
            $table->string('address', 500)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->integer('radius_m')->default(200);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['branch_id', 'code'], 'uq_drvhub_pools_branch_code');
            $table->index('branch_id', 'ix_drvhub_pools_branch');
            // FK fisik dihilangkan.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drvhub_pools');
    }
};
