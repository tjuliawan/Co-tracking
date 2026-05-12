<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('drvhub_work_order_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('work_order_id');
            $table->string('event_type', 40);
            $table->integer('sequence')->nullable();
            $table->string('location_label', 100)->nullable();
            $table->string('surat_jalan_no', 50)->nullable();
            $table->string('tanda_terima_no', 50)->nullable();
            $table->string('photo_url', 500)->nullable();
            $table->string('signature_url', 500)->nullable();
            $table->integer('qty_full')->nullable();
            $table->integer('qty_empty')->nullable();
            $table->integer('qty_delivered')->nullable();
            $table->integer('qty_returned')->nullable();
            $table->decimal('cod_amount', 15, 2)->nullable();
            $table->string('failure_reason', 500)->nullable();
            $table->string('notes', 1000)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->dateTime('occurred_at')->useCurrent();
            $table->boolean('closed_by_admin')->default(false);
            $table->unsignedBigInteger('created_by');

            $table->index(['work_order_id', 'occurred_at'], 'ix_drvhub_wo_events_wo_time');
            $table->index('event_type', 'ix_drvhub_wo_events_type');
            // FK fisik dihilangkan. Cascade delete ditangani di aplikasi.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drvhub_work_order_events');
    }
};
