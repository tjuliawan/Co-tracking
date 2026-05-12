<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('drvhub_branches', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('company_id');
            $table->string('code', 20);
            $table->string('name', 150);
            $table->string('city', 100)->nullable();
            $table->string('address', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'code'], 'uq_drvhub_branches_company_code');
            $table->index('company_id', 'ix_drvhub_branches_company');
            // FK fisik dihilangkan: login DB tidak punya REFERENCES permission.
            // Integritas relasi dijaga di layer aplikasi.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drvhub_branches');
    }
};
