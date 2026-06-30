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
        Schema::create('drv_tr_spk_tracking', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spk_id')
                ->constrained('drv_tr_spk_h')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->decimal('lat', 10, 8);
            $table->decimal('lng', 11, 8);
            $table->float('accuracy')->nullable();
            $table->float('speed')->nullable();
            $table->dateTime('recorded_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drv_tr_spk_tracking');
    }
};
