<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `drv_tr_spk_d` (item/line SPK — dipakai SpkItem model, diisi dari
 * CreateSpkService & ImportSpkFromRcmService) sudah didefinisikan di
 * migration baseline (2026_05_11_000000_create_driverhub_baseline.php),
 * TAPI blok Schema::create()-nya baru ditambahkan ke file itu SETELAH
 * migration itu sendiri sudah tercatat "Ran" — jadi Laravel tidak pernah
 * benar-benar menjalankannya (migration yang sudah ran tidak dieksekusi
 * ulang meski isi file-nya berubah). Akibatnya tabel ini nyatanya TIDAK
 * ADA di database sama sekali, padahal SpkItem::create() dipanggil di
 * dalam transaction import/create SPK — bikin SELURUH transaksi gagal
 * & rollback setiap kali ada SPK dengan minimal 1 item produk.
 *
 * Migration baru ini murni CREATE TABLE (tidak ada data yang hilang,
 * karena tabelnya memang belum pernah ada) — skema disalin persis dari
 * definisi Schema::create('drv_tr_spk_d', ...) di file baseline.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drv_tr_spk_d', function (Blueprint $t) {
            $t->bigIncrements('id');

            $t->unsignedBigInteger('drv_spk_id');            // → drv_tr_spk_h.id
            $t->string('drv_spk_code', 30);                  // denormalized
            $t->string('drv_product_code', 30);
            $t->string('drv_product_desc', 100)->nullable();
            $t->decimal('drv_qty_plan', 14, 2)->default(0);
            $t->decimal('drv_qty_sent', 14, 2)->default(0);
            $t->decimal('drv_qty_confirm', 14, 2)->default(0);
            $t->string('drv_dntype_code', 20)->nullable();
            $t->text('drv_note')->nullable();

            $t->string('rec_areacode', 50);
            $t->string('rec_comcode', 100);
            $t->string('rec_usercreated', 60)->nullable();
            $t->string('rec_userupdated', 60)->nullable();
            $t->dateTime('rec_datecreated')->useCurrent();
            $t->dateTime('rec_dateupdated')->useCurrent();

            $t->index('drv_spk_id', 'ix_drv_tr_spk_d_spk');
            $t->index('drv_spk_code', 'ix_drv_tr_spk_d_code');
            $t->index('drv_product_code', 'ix_drv_tr_spk_d_product');

            $t->foreign('drv_spk_id', 'fk_drv_tr_spk_d_spk')
                ->references('id')->on('drv_tr_spk_h')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drv_tr_spk_d');
    }
};
