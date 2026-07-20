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
        Schema::table('drv_users', function (Blueprint $table) {
            $table->string('usr_nomor_rekening', 50)->nullable()->after('usr_fullname');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drv_users', function (Blueprint $table) {
            $table->dropColumn('usr_nomor_rekening');
        });
    }
};
