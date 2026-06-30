<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SPBU & Fuel Log support.
 *
 * Perubahan:
 *   - CREATE drv_tr_spk_bbm  : log pengisian BBM per SPK per titik SPBU
 *
 * Tidak perlu ALTER tabel lain karena:
 *   - drv_tr_longlat  : drv_codedesc sudah free-text — cukup insert baris
 *                        baru dengan drv_codedesc = 'SPBU'
 *   - drv_ms_route    : ms_point_1..6 sudah FK ke drv_tr_longlat — titik
 *                        SPBU otomatis masuk sequence bila dispatcher
 *                        memilih longlat ber-codedesc SPBU
 *   - drv_tr_spk_event: drv_event sudah free-text — arrived_spbu /
 *                        left_spbu langsung bisa dipakai tanpa ALTER
 *   - drv_tr_spk_proof: drv_type sudah free-text — bbm_struk langsung
 *                        bisa dipakai untuk foto struk BBM
 *
 * Flow handheld:
 *   1. App GET /route → baca drv_codedesc tiap titik
 *   2. Ada SPBU → tampilkan step "Sampai SPBU" + "Keluar SPBU"
 *   3. Tidak ada SPBU → skip seluruh SPBU flow
 *   4. "Sampai SPBU" → POST spk-event {event: arrived_spbu}
 *   5. Isi form BBM → POST spk-bbm (INSERT drv_tr_spk_bbm)
 *   6. "Keluar SPBU" → POST spk-event {event: left_spbu, bbm_id}
 *      tombol dikunci sampai spk-bbm ter-submit
 *
 * Flow approval web:
 *   Dispatcher review drv_tr_spk_bbm (approval_status: pending → approved/rejected)
 */
return new class extends Migration {

    public function up(): void
    {
        // ===================================================================
        // drv_tr_spk_bbm — rekaman pengisian BBM per SPK
        // ===================================================================
        Schema::create('drv_tr_spk_bbm', function (Blueprint $t) {
            $t->bigIncrements('id');

            $t->string('drv_spk_code', 30);                    // → drv_tr_spk_h.drv_spk_code
            $t->string('drv_spbu_code', 20);                   // → drv_tr_longlat.drv_code_longlat (codedesc=SPBU)

            // Data BBM
            $t->string('drv_jenis_bbm', 20);                   // solar|pertalite|pertamax|dex
            $t->decimal('drv_liter', 10, 2);
            $t->decimal('drv_harga_per_liter', 12, 2);
            $t->decimal('drv_total', 14, 2);                   // liter × harga_per_liter (stored, bukan computed)
            $t->integer('drv_km_meter')->nullable();            // odometer saat isi BBM

            // Approval
            $t->string('drv_approval_status', 20)->default('pending'); // pending|approved|rejected
            $t->string('drv_approved_by', 60)->nullable();
            $t->dateTime('drv_approved_at')->nullable();
            $t->string('drv_rejection_reason', 255)->nullable();

            // Audit
            $t->string('rec_areacode', 50);
            $t->string('rec_comcode', 100);
            $t->string('rec_usercreated', 60)->nullable();
            $t->string('rec_userupdated', 60)->nullable();
            $t->dateTime('rec_datecreated')->useCurrent();
            $t->dateTime('rec_dateupdated')->useCurrent();

            $t->index('drv_spk_code', 'ix_drv_tr_spk_bbm_spk');
            $t->index('drv_spbu_code', 'ix_drv_tr_spk_bbm_spbu');
            $t->index('drv_approval_status', 'ix_drv_tr_spk_bbm_approval');

            $t->foreign('drv_spk_code', 'fk_drv_tr_spk_bbm_spk')
                ->references('drv_spk_code')->on('drv_tr_spk_h')
                ->cascadeOnDelete();

            $t->foreign('drv_spbu_code', 'fk_drv_tr_spk_bbm_spbu')
                ->references('drv_code_longlat')->on('drv_tr_longlat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drv_tr_spk_bbm');
    }
};
