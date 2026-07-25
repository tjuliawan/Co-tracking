<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CO Planning sekarang mendukung 2 format mentahan client: "TUA" (yang
 * sudah ada) dan "TIV" (format baru — kolomnya beda jauh: PK, Order
 * Release ID, Dispatch No, Late Pickup Date, Source/Dest Location ID,
 * Service Provider, Transporter Name, dst). Beberapa kolom TIV konsepnya
 * sama dengan TUA (Shipment Id, Source/Dest Name, Order Type, Pickup
 * Date/Window) jadi dipetakan ke kolom yang SUDAH ADA — sisanya kolom
 * baru murni milik TIV.
 *
 * `drv_source_format` di header dipakai untuk tahu 1 batch itu hasil
 * import format mana (dideteksi otomatis dari header Excel-nya saat
 * import, dispatcher tidak perlu pilih manual) — dipakai halaman detail
 * batch untuk nampilin kolom yang relevan aja, bukan digabung jadi satu
 * tabel campur aduk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drv_tr_coplan_import_h', function (Blueprint $t) {
            $t->string('drv_source_format', 10)->default('tua')->after('drv_batch_code');
        });

        Schema::table('drv_tr_coplan_import_d', function (Blueprint $t) {
            $t->string('drv_pk', 60)->nullable()->after('drv_coplan_h_id');
            $t->string('drv_so_sto_no', 60)->nullable();
            $t->string('drv_dispatch_no', 100)->nullable();
            $t->string('drv_indicator', 10)->nullable();
            $t->string('drv_late_pickup', 60)->nullable();
            $t->string('drv_movement_type', 60)->nullable();
            $t->string('drv_source_location_id', 60)->nullable();
            $t->string('drv_dest_location_id', 60)->nullable();
            $t->string('drv_cancellation_reason', 255)->nullable();
            $t->string('drv_service_provider_id', 60)->nullable();
            $t->string('drv_transporter_name', 150)->nullable();
            $t->string('drv_equipment_group_id', 100)->nullable();
            $t->string('drv_delivery_type', 100)->nullable();
            $t->integer('drv_total_item_package_count')->nullable();
            $t->string('drv_insert_user', 100)->nullable();
            $t->string('drv_domain_name', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('drv_tr_coplan_import_d', function (Blueprint $t) {
            $t->dropColumn([
                'drv_pk', 'drv_so_sto_no', 'drv_dispatch_no', 'drv_indicator',
                'drv_late_pickup', 'drv_movement_type', 'drv_source_location_id',
                'drv_dest_location_id', 'drv_cancellation_reason', 'drv_service_provider_id',
                'drv_transporter_name', 'drv_equipment_group_id', 'drv_delivery_type',
                'drv_total_item_package_count', 'drv_insert_user', 'drv_domain_name',
            ]);
        });

        Schema::table('drv_tr_coplan_import_h', function (Blueprint $t) {
            $t->dropColumn('drv_source_format');
        });
    }
};
