<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('drvhub_delivery_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('delivery_id');
            $table->string('sku', 50)->nullable();
            $table->string('item_name', 200);
            $table->integer('quantity')->default(1);
            $table->decimal('weight_kg', 10, 2)->nullable();
            $table->string('notes', 500)->nullable();

            $table->index('delivery_id', 'ix_drvhub_delivery_items_delivery');
            // FK fisik dihilangkan. Cascade delete ditangani di aplikasi.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drvhub_delivery_items');
    }
};
