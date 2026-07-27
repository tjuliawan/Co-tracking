<?php

use App\Modules\DriverHub\Http\Controllers\Web\AppVersionController;
use App\Modules\DriverHub\Http\Controllers\Web\AuthController;
use App\Modules\DriverHub\Http\Controllers\Web\AuditLogController;
use App\Modules\DriverHub\Http\Controllers\Web\BbmDashboardController;
use App\Modules\DriverHub\Http\Controllers\Web\CoPlanningController;
use App\Modules\DriverHub\Http\Controllers\Web\DispatcherDashboardController;
use App\Modules\DriverHub\Http\Controllers\Web\DispatcherTripController;
use App\Modules\DriverHub\Http\Controllers\Web\DriverManagementController;
use App\Modules\DriverHub\Http\Controllers\Web\HelpController;
use App\Modules\DriverHub\Http\Controllers\Web\MasterLonglatController;
use App\Modules\DriverHub\Http\Controllers\Web\MasterRouteController;
use App\Modules\DriverHub\Http\Controllers\Web\RitaseReportController;
use App\Modules\DriverHub\Http\Controllers\Web\DriverPerformanceController;
use App\Modules\DriverHub\Http\Controllers\Web\RouteOverrideHistoryController;
use App\Modules\DriverHub\Http\Controllers\Web\SpkCloseRequestController;
use Illuminate\Support\Facades\Route;

Route::prefix('driver-hub')
    ->name('driver-hub.web.')
    ->middleware('web')
    ->group(function () {

        // ===== Public (login/register/logout) =====
        Route::get('login',     [AuthController::class, 'showLogin'])->name('login');
        Route::post('login',    [AuthController::class, 'login'])->name('login.attempt');
        Route::get('register',  [AuthController::class, 'showRegister'])->name('register');
        Route::post('register', [AuthController::class, 'register'])->name('register.attempt');
        Route::post('logout',   [AuthController::class, 'logout'])->name('logout');

        // ===== Public — Panduan Penggunaan =====
        // Sengaja di luar middleware drvhub.web supaya bisa diakses driver
        // dan calon dispatcher tanpa harus login dulu. URL /driver-hub/panduan
        // adalah alias ramah pengguna untuk /driver-hub/help.
        Route::get('panduan',           [HelpController::class, 'index'])->name('help.index');
        Route::get('panduan/download',  [HelpController::class, 'download'])->name('help.download');
        Route::get('panduan/pdf',       [HelpController::class, 'printable'])->name('help.printable');
        Route::get('help',              fn () => redirect()->route('driver-hub.web.help.index'));
        Route::get('help/download',     fn () => redirect()->route('driver-hub.web.help.download'));

        // ===== Protected (dispatcher / admin / super_admin) =====
        Route::middleware('drvhub.web')->group(function () {

            // Landing — dashboard ringkas
            Route::get('/', [DispatcherDashboardController::class, 'index'])
                ->name('dashboard');

            // Tracking durasi SPK per fase (tabel di dashboard).
            Route::get('dashboard/tracking', [DispatcherDashboardController::class, 'tracking'])
                ->name('dashboard.tracking');

            // Daftar SPK Selesai (closed) + ringkasan durasi per fase.
            Route::get('dashboard/completed', [DispatcherDashboardController::class, 'completed'])
                ->name('dashboard.completed');

            // JSON endpoint untuk panel tracking di dashboard (AJAX filter).
            Route::get('dashboard/tracking-data', [DispatcherDashboardController::class, 'trackingData'])
                ->name('dashboard.tracking.data');

            // Export tracking SPK ke Excel/CSV (dengan durasi per fase + fase terlama).
            Route::get('dashboard/export', [DispatcherDashboardController::class, 'export'])
                ->name('dashboard.export');

            // JSON endpoint untuk polling jumlah antrean BBM yang pending
            Route::get('dashboard/bbm-pending-count', [DispatcherDashboardController::class, 'pendingBbmCount'])
                ->name('dashboard.bbm.pending-count');

            // BBM Dashboard
            Route::get('dashboard/bbm-approval', [BbmDashboardController::class, 'index'])
                ->name('dashboard.bbm.index');
            Route::post('dashboard/bbm-approval/bulk-approve', [BbmDashboardController::class, 'bulkApprove'])
                ->name('dashboard.bbm.bulk-approve');
            Route::post('dashboard/bbm-approval/{bbm}/decide', [BbmDashboardController::class, 'decide'])
                ->whereNumber('bbm')
                ->name('dashboard.bbm.decide');

            // JSON endpoint untuk polling alert window SPK yang belum di-import
            Route::get('dashboard/window-alerts', [DispatcherDashboardController::class, 'windowAlerts'])
                ->name('dashboard.window-alerts');

            // Daftar SPK (semua / filter status)
            Route::get('trips', [DispatcherTripController::class, 'index'])
                ->name('trips.index');

            // RCM import — browse & import 1 SPK dari tr_kp_order_DN.
            Route::get('trips/rcm', [DispatcherTripController::class, 'browseRcm'])
                ->name('trips.rcm.browse');
            Route::get('trips/rcm/{kporderdnSpk}/import', [DispatcherTripController::class, 'importFromRcmForm'])
                ->where('kporderdnSpk', '[A-Za-z0-9\-]+')
                ->name('trips.rcm.import.form');
            Route::post('trips/rcm/import', [DispatcherTripController::class, 'importFromRcm'])
                ->name('trips.rcm.import.store');

            // Refresh snapshot RCM untuk 1 SPK yang sudah di-import.
            Route::post('trips/{spk}/rcm-refresh', [DispatcherTripController::class, 'refreshFromRcm'])
                ->whereNumber('spk')
                ->name('trips.rcm.refresh');

            // ===== CO Planning — olah data mentah client (import Excel).
            // Alat berdiri sendiri, TIDAK terhubung ke SPK/CO Tracking. =====
            Route::get('coplanning', [CoPlanningController::class, 'index'])
                ->name('coplanning.index');
            Route::get('coplanning/import', [CoPlanningController::class, 'importForm'])
                ->name('coplanning.import.form');
            Route::post('coplanning/import', [CoPlanningController::class, 'import'])
                ->name('coplanning.import.store');
            Route::get('coplanning/{id}', [CoPlanningController::class, 'show'])
                ->whereNumber('id')->name('coplanning.show');
            Route::delete('coplanning/{id}', [CoPlanningController::class, 'destroy'])
                ->whereNumber('id')->name('coplanning.destroy');

            // Isi Driver/Vehicle/Helper/dll ke banyak baris mentah terpilih sekaligus, SEBELUM ditempatkan ke format manapun.
            Route::post('coplanning/bulk-plan', [CoPlanningController::class, 'bulkPlan'])
                ->name('coplanning.bulk-plan');
            // Tarik (drag-drop) baris import terpilih jadi baris draft di format kerja (GY Caringin, dst).
            Route::post('coplanning/pull-to-format', [CoPlanningController::class, 'pullToFormat'])
                ->name('coplanning.pull-to-format');
            Route::get('coplanning-formats', [CoPlanningController::class, 'formatIndex'])
                ->name('coplanning.formats.index');
            Route::get('coplanning-formats/export', [CoPlanningController::class, 'formatExport'])
                ->name('coplanning.formats.export');
            Route::post('coplanning-formats/bulk-update', [CoPlanningController::class, 'formatBulkUpdate'])
                ->name('coplanning.formats.bulk-update');
            Route::post('coplanning-formats/{id}/unplace', [CoPlanningController::class, 'unplace'])
                ->whereNumber('id')->name('coplanning.formats.unplace');
            Route::delete('coplanning-formats/{id}', [CoPlanningController::class, 'formatDestroy'])
                ->whereNumber('id')->name('coplanning.formats.destroy');

            // Provision / link akun drv_users ke RCM.ms_driver.
            Route::post('drivers/provision-from-rcm', [DispatcherTripController::class, 'provisionDriverFromRcm'])
                ->name('drivers.rcm.provision');
            Route::post('drivers/link-to-rcm', [DispatcherTripController::class, 'linkDriverToRcm'])
                ->name('drivers.rcm.link');

            // QR SVG endpoint untuk dicetak/discan oleh driver di handheld.
            Route::get('trips/{code}/qr.svg', [DispatcherTripController::class, 'qr'])
                ->where('code', '[A-Za-z0-9\-]+')
                ->name('trips.qr');

            Route::get('trips/{spk}', [DispatcherTripController::class, 'show'])
                ->whereNumber('spk')
                ->name('trips.show');
                
            // JSON endpoint untuk auto-refresh live map di halaman detail SPK
            Route::get('trips/{spk}/tracking-data', [DispatcherTripController::class, 'trackingDataJson'])
                ->whereNumber('spk')
                ->name('trips.tracking.data');
                
            Route::post('trips/{spk}/reassign', [DispatcherTripController::class, 'reassign'])
                ->whereNumber('spk')
                ->name('trips.reassign');
                
            Route::get('trips/{spk}/print', [DispatcherTripController::class, 'print'])
                ->whereNumber('spk')
                ->name('trips.print');

            Route::post('trips/{spk}/toggle-bbm', [DispatcherTripController::class, 'toggleWajibBbm'])
                ->whereNumber('spk')
                ->name('trips.toggle-bbm');

            // Dispatcher approve/reject BBM submission dari driver.
            Route::post('trips/{spk}/bbm/{bbm}/decide', [DispatcherTripController::class, 'approveBbm'])
                ->whereNumber('spk')
                ->whereNumber('bbm')
                ->name('trips.bbm.decide');

            // ===== Override titik rute SPK (request oleh dispatcher, approval oleh SPV) =====
            Route::post('trips/{spk}/route-override', [DispatcherTripController::class, 'routeOverrideRequest'])
                ->whereNumber('spk')
                ->name('trips.route-override.request');
            Route::post('trips/{spk}/route-override/{override}/approve', [DispatcherTripController::class, 'routeOverrideApprove'])
                ->whereNumber('spk')->whereNumber('override')
                ->name('trips.route-override.approve');
            Route::post('trips/{spk}/route-override/{override}/reject', [DispatcherTripController::class, 'routeOverrideReject'])
                ->whereNumber('spk')->whereNumber('override')
                ->name('trips.route-override.reject');

            // ===== Pembatalan SPK (request oleh dispatcher, approval oleh SPV) =====
            Route::post('trips/{spk}/cancel-request', [DispatcherTripController::class, 'cancelRequest'])
                ->whereNumber('spk')
                ->name('trips.cancel.request');
            Route::post('trips/{spk}/cancel-approve', [DispatcherTripController::class, 'cancelApprove'])
                ->whereNumber('spk')
                ->name('trips.cancel.approve');
            Route::post('trips/{spk}/cancel-reject', [DispatcherTripController::class, 'cancelReject'])
                ->whereNumber('spk')
                ->name('trips.cancel.reject');

            // Oper Supir & Oper Armada (Emergency Override)
            Route::get('trips/search-vehicles', [DispatcherTripController::class, 'searchVehicles'])->name('trips.search-vehicles');
            Route::post('trips/{spk}/oper-supir', [DispatcherTripController::class, 'operSupir'])->name('trips.oper-supir');
            Route::post('trips/{spk}/oper-armada', [DispatcherTripController::class, 'operArmada'])->name('trips.oper-armada');

            // ===== Master data (dispatcher-managed) =====
            // Master titik (POOL / PABRIK / DEPO) — drv_tr_longlat.
            Route::get('master/longlat',                 [MasterLonglatController::class, 'index'])->name('master.longlat.index');
            Route::get('master/longlat/template',        [MasterLonglatController::class, 'template'])->name('master.longlat.template');
            Route::get('master/longlat/export',          [MasterLonglatController::class, 'export'])->name('master.longlat.export');
            Route::get('master/longlat/import',          [MasterLonglatController::class, 'importForm'])->name('master.longlat.import.form');
            Route::post('master/longlat/import',         [MasterLonglatController::class, 'import'])->name('master.longlat.import');
            Route::get('master/longlat/create',          [MasterLonglatController::class, 'create'])->name('master.longlat.create');
            Route::post('master/longlat',                [MasterLonglatController::class, 'store'])->name('master.longlat.store');
            Route::get('master/longlat/{id}/edit',       [MasterLonglatController::class, 'edit'])->whereNumber('id')->name('master.longlat.edit');
            Route::put('master/longlat/{id}',            [MasterLonglatController::class, 'update'])->whereNumber('id')->name('master.longlat.update');
            Route::delete('master/longlat/{id}',         [MasterLonglatController::class, 'destroy'])->whereNumber('id')->name('master.longlat.destroy');

            // Master rute (sequence titik) — drv_ms_route.
            Route::get('master/route',                   [MasterRouteController::class, 'index'])->name('master.route.index');
            Route::get('master/route/template',          [MasterRouteController::class, 'template'])->name('master.route.template');
            Route::get('master/route/export',            [MasterRouteController::class, 'export'])->name('master.route.export');
            Route::get('master/route/import',            [MasterRouteController::class, 'importForm'])->name('master.route.import.form');
            Route::post('master/route/import',           [MasterRouteController::class, 'import'])->name('master.route.import');
            Route::get('master/route/create',            [MasterRouteController::class, 'create'])->name('master.route.create');
            Route::post('master/route',                  [MasterRouteController::class, 'store'])->name('master.route.store');
            Route::get('master/route/{id}/edit',         [MasterRouteController::class, 'edit'])->whereNumber('id')->name('master.route.edit');
            Route::put('master/route/{id}',              [MasterRouteController::class, 'update'])->whereNumber('id')->name('master.route.update');
            Route::delete('master/route/{id}',           [MasterRouteController::class, 'destroy'])->whereNumber('id')->name('master.route.destroy');

            // ===== Manajemen Driver (bantu driver lupa username / password) =====
            Route::get('drivers',                         [DriverManagementController::class, 'index'])->name('drivers.index');
            Route::get('drivers/{id}',                    [DriverManagementController::class, 'show'])->whereNumber('id')->name('drivers.show');
            Route::put('drivers/{id}',                    [DriverManagementController::class, 'update'])->whereNumber('id')->name('drivers.update');
            Route::post('drivers/{id}/reset-password',    [DriverManagementController::class, 'resetPassword'])->whereNumber('id')->name('drivers.reset-password');
            Route::post('drivers/{id}/toggle-status',     [DriverManagementController::class, 'toggleStatus'])->whereNumber('id')->name('drivers.toggle-status');

            // ===== Manajemen Pengguna (SPV & Admin) =====
            Route::get('users',                           [\App\Modules\DriverHub\Http\Controllers\Web\UserManagementController::class, 'index'])->name('users.index');
            Route::post('users/{id}/toggle-status',       [\App\Modules\DriverHub\Http\Controllers\Web\UserManagementController::class, 'toggleStatus'])->whereNumber('id')->name('users.toggle-status');
            Route::post('users/{id}/change-role',         [\App\Modules\DriverHub\Http\Controllers\Web\UserManagementController::class, 'changeRole'])->whereNumber('id')->name('users.change-role');
            Route::post('users/{id}/reset-password',      [\App\Modules\DriverHub\Http\Controllers\Web\UserManagementController::class, 'resetPassword'])->whereNumber('id')->name('users.reset-password');
            Route::delete('users/{id}',                   [\App\Modules\DriverHub\Http\Controllers\Web\UserManagementController::class, 'destroy'])->whereNumber('id')->name('users.destroy');

            // ===== Profil & Keamanan =====
            Route::get('profile/password',                [\App\Modules\DriverHub\Http\Controllers\Web\ProfileController::class, 'editPassword'])->name('profile.password.edit');
            Route::put('profile/password',                [\App\Modules\DriverHub\Http\Controllers\Web\ProfileController::class, 'updatePassword'])->name('profile.password.update');

            // ===== Laporan Ritase =====
            Route::get('laporan/ritase',        [RitaseReportController::class, 'index'])->name('laporan.ritase.index');
            Route::get('laporan/ritase/export', [RitaseReportController::class, 'export'])->name('laporan.ritase.export');

            // ===== Laporan Performa Driver =====
            Route::get('laporan/driver-performance', [DriverPerformanceController::class, 'index'])->name('laporan.driver-performance.index');

            // ===== Riwayat & Approval Override Rute =====
            Route::get('route-overrides',                              [RouteOverrideHistoryController::class, 'index'])->name('route-overrides.index');
            Route::post('route-overrides/{id}/approve',                [RouteOverrideHistoryController::class, 'approve'])->whereNumber('id')->name('route-overrides.approve');
            Route::post('route-overrides/{id}/reject',                 [RouteOverrideHistoryController::class, 'reject'])->whereNumber('id')->name('route-overrides.reject');
            Route::post('route-overrides/{id}/spv-review',             [RouteOverrideHistoryController::class, 'markSpvReviewed'])->whereNumber('id')->name('route-overrides.spv-review');

            // ===== Water Tanker Ritase =====
            Route::get('water-tanker/dashboard', [\App\Modules\DriverHub\Http\Controllers\Web\WaterTankerDashboardController::class, 'index'])
                ->name('watertanker.dashboard');
            Route::get('water-tanker/manifest/{vehicleCode}', [\App\Modules\DriverHub\Http\Controllers\Web\WaterTankerDashboardController::class, 'printManifest'])
                ->name('watertanker.manifest');

            // ===== Permintaan Force-Close SPK dari Driver =====
            Route::get('spk-close-requests',                        [SpkCloseRequestController::class, 'index'])->name('spk-close-requests.index');
            Route::post('spk-close-requests/{id}/approve',          [SpkCloseRequestController::class, 'approve'])->whereNumber('id')->name('spk-close-requests.approve');
            Route::post('spk-close-requests/{id}/reject',           [SpkCloseRequestController::class, 'reject'])->whereNumber('id')->name('spk-close-requests.reject');

            // ===== Audit Logs (Read-only) =====
            Route::get('audit-logs',                      [AuditLogController::class, 'index'])->name('audit-logs.index');

            // ===== Rilis APK Driver (in-app update, admin/super_admin only) =====
            Route::get('app-versions',                    [AppVersionController::class, 'index'])->name('app-versions.index');
            Route::post('app-versions',                   [AppVersionController::class, 'store'])->name('app-versions.store');
            Route::delete('app-versions/{id}',             [AppVersionController::class, 'destroy'])->whereNumber('id')->name('app-versions.destroy');
        });
});
