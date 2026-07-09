<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\DriverHub\Models\Spk;
use Carbon\Carbon;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;

class WaterTankerDashboardController extends Controller
{
    /**
     * Tampilkan Dashboard Water Tanker
     */
    public function index(Request $request)
    {
        $startDateParam = $request->query('start_date', Carbon::today()->format('Y-m-d'));
        $endDateParam = $request->query('end_date', Carbon::today()->format('Y-m-d'));
        $startDate = Carbon::parse($startDateParam)->startOfDay();
        $endDate = Carbon::parse($endDateParam)->endOfDay();
        
        // Ambil semua SPK yang aktif/diupdate pada rentang hari tersebut dan kodenya berawalan WT
        $spks = Spk::with(['route', 'bbmLogs', 'driver'])
            ->whereBetween('rec_dateupdated', [$startDate, $endDate])
            ->where('drv_co_code', 'like', 'WT-%')
            ->whereNotIn('drv_status', [Spk::STATUS_CANCELLED, Spk::STATUS_EXPIRED])
            ->get();

        if ($spks->isEmpty()) {
            $trucks = [];
            return view('driver_hub::dispatcher.watertanker.dashboard', compact('trucks', 'startDateParam', 'endDateParam'));
        }

        // Kelompokkan berdasarkan plat nomor (vehicle_code)
        $grouped = $spks->groupBy('drv_vehicle_code');

        $trucks = [];

        foreach ($grouped as $vehicleCode => $vehicleSpks) {
            // Hitung total rit (jumlah SPK)
            $totalRit = $vehicleSpks->count();
            
            // Cari rute mayoritas untuk menentukan ambang batas
            $routeCounts = [];
            foreach ($vehicleSpks as $spk) {
                if ($spk->route) {
                    $routeName = strtolower($spk->route->drv_route_desc ?? '');
                    if (str_contains($routeName, 'sentul')) {
                        $routeCounts['sentul'] = ($routeCounts['sentul'] ?? 0) + 1;
                    } elseif (str_contains($routeName, 'ciherang')) {
                        $routeCounts['ciherang'] = ($routeCounts['ciherang'] ?? 0) + 1;
                    } elseif (str_contains($routeName, 'caringin')) {
                        $routeCounts['caringin'] = ($routeCounts['caringin'] ?? 0) + 1;
                    } else {
                        $routeCounts['other'] = ($routeCounts['other'] ?? 0) + 1;
                    }
                }
            }

            // Tentukan rute mayoritas
            arsort($routeCounts);
            $majorityRoute = key($routeCounts);

            // Tentukan threshold berdasarkan rute mayoritas
            $threshold = null;
            $thresholdMax = null;
            if ($majorityRoute === 'sentul') {
                $threshold = 1;
                $thresholdMax = 2;
            } elseif ($majorityRoute === 'ciherang') {
                $threshold = 7;
                $thresholdMax = 8;
            } elseif ($majorityRoute === 'caringin') {
                $threshold = 8;
                $thresholdMax = 10;
            }

            // Cek apakah hari ini sudah pernah isi BBM
            $hasRefueledToday = $vehicleSpks->filter(function ($spk) {
                return $spk->bbmLogs->count() > 0 || ($spk->route && $spk->route->hasFuelStop());
            })->count() > 0;

            // Hitung ritase *sejak* pengisian BBM terakhir hari ini
            // Untuk simplifikasi sementara: anggap counter = total rit hari ini 
            // Jika sudah isi BBM hari ini, mungkin counter rit di-reset (bisa disesuaikan).
            $ritSinceLastBbm = 0;
            $bbmFound = false;
            foreach ($vehicleSpks->sortByDesc('drv_spk_date') as $spk) {
                if ($spk->bbmLogs->count() > 0 || ($spk->route && $spk->route->hasFuelStop())) {
                    $bbmFound = true;
                    break; // Stop counting, we found the last refuel
                }
                $ritSinceLastBbm++;
            }

            // Tentukan status alert
            $alertStatus = 'safe'; // safe, warning, danger
            if ($threshold !== null && !$hasRefueledToday) {
                if ($ritSinceLastBbm >= $thresholdMax) {
                    $alertStatus = 'danger';
                } elseif ($ritSinceLastBbm >= $threshold) {
                    $alertStatus = 'warning';
                }
            }

            $driverName = $vehicleSpks->first()->driver->name ?? 'Unknown';

            $trucks[] = [
                'vehicle_code' => $vehicleCode,
                'driver_name' => $driverName,
                'total_rit_today' => $totalRit,
                'majority_route' => ucfirst($majorityRoute ?? 'Lainnya'),
                'rit_since_last_bbm' => $ritSinceLastBbm,
                'has_refueled_today' => $hasRefueledToday,
                'threshold_min' => $threshold,
                'threshold_max' => $thresholdMax,
                'alert_status' => $alertStatus,
                'last_spk_id' => $vehicleSpks->last()->id,
                'last_spk_code' => $vehicleSpks->last()->drv_spk_code,
            ];
        }

        return view('driver_hub::dispatcher.watertanker.dashboard', compact('trucks', 'startDateParam', 'endDateParam'));
    }

    /**
     * Cetak Manifest/Bukti Pengiriman Harian per Kendaraan
     */
    public function printManifest(Request $request, $vehicleCode)
    {
        $startDateParam = $request->query('start_date', Carbon::today()->format('Y-m-d'));
        $endDateParam = $request->query('end_date', Carbon::today()->format('Y-m-d'));
        
        $startDate = Carbon::parse($startDateParam)->startOfDay();
        $endDate = Carbon::parse($endDateParam)->endOfDay();
        
        $spks = Spk::with(['route', 'bbmLogs', 'driver'])
            ->where('drv_vehicle_code', $vehicleCode)
            ->whereBetween('rec_dateupdated', [$startDate, $endDate])
            ->where('drv_co_code', 'like', 'WT-%')
            ->whereNotIn('drv_status', [Spk::STATUS_CANCELLED, Spk::STATUS_EXPIRED])
            ->orderBy('rec_dateupdated', 'asc')
            ->get();

        if ($spks->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data Ritase untuk kendaraan ini pada tanggal tersebut.');
        }

        $driverName = $spks->first()->driver->name ?? 'Unknown';

        return view('driver_hub::dispatcher.watertanker.manifest_print', compact('spks', 'vehicleCode', 'date', 'driverName'));
    }
}
