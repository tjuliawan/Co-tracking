@extends('driver_hub::dispatcher.layout')
@section('title', 'Laporan Ritase')
@section('page_title', 'Laporan Ritase')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="text-ink-500 hover:text-ink-700">Dashboard</a>
    <span class="text-ink-300 mx-1">/</span>
    <span class="text-ink-700">Laporan Ritase</span>
@endsection

@section('page_actions')
    <a href="{{ route('driver-hub.web.laporan.ritase.export', request()->query()) }}"
       class="inline-flex items-center gap-1.5 text-sm px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-medium shadow-soft">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
        </svg>
        <span>Download CSV</span>
    </a>
@endsection

@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $spks */
    /** @var \Illuminate\Support\Collection<int,array{driver:mixed,total_rit:int,closed_rit:int,total_bbm_l:float,total_bbm_v:float}> $perDriver */
    /** @var array{total_rit:int,closed_rit:int,total_bbm_l:float,total_bbm_v:float} $summary */
    /** @var \Illuminate\Support\Collection $drivers */
    /** @var \Carbon\Carbon $from */
    /** @var \Carbon\Carbon $to */
    /** @var int|null $driverId */

    $statusBadge = function (string $status): string {
        return match ($status) {
            'closed'      => 'bg-emerald-100 text-emerald-700',
            'in_progress' => 'bg-blue-100 text-blue-700',
            'accepted'    => 'bg-indigo-100 text-indigo-700',
            'issued'      => 'bg-amber-100 text-amber-700',
            'expired'     => 'bg-gray-100 text-gray-600',
            'cancelled'   => 'bg-rose-100 text-rose-600',
            default       => 'bg-gray-100 text-gray-600',
        };
    };
    $statusLabel = function (string $status): string {
        return match ($status) {
            'issued'      => 'Diterbitkan',
            'accepted'    => 'Diterima',
            'in_progress' => 'Berjalan',
            'closed'      => 'Selesai',
            'expired'     => 'Kedaluwarsa',
            'cancelled'   => 'Dibatalkan',
            default       => strtoupper($status),
        };
    };

    $fmtDur = function (?int $min): string {
        if ($min === null) return '—';
        $h = intdiv($min, 60);
        $m = $min % 60;
        if ($h > 0) return "{$h} j {$m} m";
        return "{$min} m";
    };
@endphp

@section('content')

{{-- ===== HERO RINGKASAN ===== --}}
<section class="mb-6 rounded-2xl bg-gradient-to-br from-brand-700 via-brand-600 to-indigo-600 text-white shadow-pop relative overflow-hidden">
    <div class="absolute inset-0 opacity-10 pointer-events-none"
         style="background-image:radial-gradient(circle at 20% 20%, white 0, transparent 40%), radial-gradient(circle at 80% 80%, white 0, transparent 40%);"></div>
    <div class="relative px-6 py-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <p class="text-xs uppercase tracking-[0.2em] text-white/70">Laporan Ritase</p>
            <h2 class="mt-1 text-2xl font-bold leading-tight">{{ number_format($summary['total_rit']) }} Rit</h2>
            <p class="text-sm text-white/80 mt-0.5">
                {{ $from->format('d M Y') }} — {{ $to->format('d M Y') }}
            </p>
        </div>
        <div class="grid grid-cols-3 gap-px bg-white/15 rounded-xl overflow-hidden text-center backdrop-blur-sm">
            <div class="bg-brand-900/40 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wide text-white/70">Selesai</div>
                <div class="mt-0.5 text-base font-bold leading-tight">{{ number_format($summary['closed_rit']) }}</div>
            </div>
            <div class="bg-brand-900/40 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wide text-white/70">Total BBM</div>
                <div class="mt-0.5 text-base font-bold leading-tight">{{ number_format($summary['total_bbm_l'], 0) }} L</div>
            </div>
            <div class="bg-brand-900/40 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wide text-white/70">Nilai BBM</div>
                <div class="mt-0.5 text-base font-bold leading-tight">Rp {{ number_format($summary['total_bbm_v'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
</section>

{{-- ===== FILTER FORM ===== --}}
<section class="mb-6 bg-white border border-ink-100 rounded-2xl shadow-soft p-5">
    <form method="GET" action="{{ route('driver-hub.web.laporan.ritase.index') }}" class="flex flex-wrap gap-3 items-end">
        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold text-ink-500 uppercase tracking-wide">Dari Tanggal</label>
            <input type="date" name="date_from"
                   value="{{ $from->format('Y-m-d') }}"
                   class="border border-ink-200 rounded-lg px-3 py-2 text-sm text-ink-800 focus:outline-none focus:ring-2 focus:ring-brand-400" />
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold text-ink-500 uppercase tracking-wide">Sampai Tanggal</label>
            <input type="date" name="date_to"
                   value="{{ $to->format('Y-m-d') }}"
                   class="border border-ink-200 rounded-lg px-3 py-2 text-sm text-ink-800 focus:outline-none focus:ring-2 focus:ring-brand-400" />
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-xs font-semibold text-ink-500 uppercase tracking-wide">Driver</label>
            @include('driver_hub::dispatcher.partials.driver-combobox', [
                'drivers'          => $drivers,
                'selectedDriverId' => $driverId,
                'wrapperClass'     => 'min-w-[220px]',
            ])
        </div>
        <button type="submit"
                class="inline-flex items-center gap-1.5 px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold rounded-lg transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
            </svg>
            Tampilkan
        </button>
        @if ($driverId || request()->has('date_from'))
            <a href="{{ route('driver-hub.web.laporan.ritase.index') }}"
               class="px-4 py-2 text-sm text-ink-500 hover:text-ink-700 border border-ink-200 rounded-lg transition">
                Reset
            </a>
        @endif
    </form>
</section>

{{-- ===== CHART RITASE PER HARI ===== --}}
@if ($chartData->isNotEmpty())
<section class="mb-6 bg-white border border-ink-100 rounded-2xl shadow-soft p-5">
    <h3 class="text-sm font-semibold text-ink-700 mb-4">Tren Ritase per Hari</h3>
    <div class="relative h-48">
        <canvas id="ritaseChart"></canvas>
    </div>
</section>
@push('scripts')
<script>
(function () {
    const labels = @json($chartData->keys());
    const data   = @json($chartData->values());
    const ctx    = document.getElementById('ritaseChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Jumlah Rit',
                data,
                backgroundColor: 'rgba(99,102,241,0.25)',
                borderColor: 'rgba(99,102,241,0.8)',
                borderWidth: 1.5,
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 }, grid: { color: 'rgba(0,0,0,0.05)' } },
                x: { grid: { display: false } }
            }
        }
    });
})();
</script>
@endpush
@endif

{{-- ===== RINGKASAN PER DRIVER ===== --}}
@if ($perDriver->count() > 1)
<section class="mb-6">
    <h3 class="text-sm font-semibold text-ink-600 uppercase tracking-wide mb-3">Ringkasan per Driver</h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        @foreach ($perDriver as $pd)
        <div class="bg-white border border-ink-100 rounded-xl shadow-soft p-4">
            <p class="font-bold text-ink-800 text-sm">{{ $pd['driver']?->display_name ?? '-' }}</p>
            @if ($pd['driver']?->usr_fullname && $pd['driver']->usr_fullname !== $pd['driver']->usr_loginname)
                <p class="text-[11px] text-ink-400 font-mono">{{ $pd['driver']->usr_loginname }}</p>
            @endif
            <div class="mt-2 grid grid-cols-3 gap-2 text-center">
                <div>
                    <p class="text-xs text-ink-400">Total Rit</p>
                    <p class="font-bold text-ink-700">{{ $pd['total_rit'] }}</p>
                </div>
                <div>
                    <p class="text-xs text-ink-400">Selesai</p>
                    <p class="font-bold text-emerald-600">{{ $pd['closed_rit'] }}</p>
                </div>
                <div>
                    <p class="text-xs text-ink-400">BBM (L)</p>
                    <p class="font-bold text-ink-700">{{ $pd['total_bbm_l'] ?: '—' }}</p>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</section>
@endif

{{-- ===== TABEL DETAIL RIT ===== --}}
<section class="bg-white border border-ink-100 rounded-2xl shadow-soft overflow-hidden">
    <div class="px-5 py-4 border-b border-ink-100 flex items-center justify-between">
        <h3 class="font-semibold text-ink-800">Detail per SPK</h3>
        <span class="text-xs text-ink-400">{{ number_format($summary['total_rit']) }} rit total</span>
    </div>

    @if ($spks->isEmpty())
        <div class="py-16 text-center text-ink-400">
            <svg class="w-12 h-12 mx-auto mb-3 text-ink-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
            <p class="font-medium">Tidak ada rit pada rentang tanggal ini.</p>
            <p class="text-sm mt-1">Coba ubah filter tanggal atau driver.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-ink-50 border-b border-ink-100">
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-ink-500 uppercase tracking-wider">No SPK</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-ink-500 uppercase tracking-wider">Driver</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-ink-500 uppercase tracking-wider">Asal → Tujuan</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-ink-500 uppercase tracking-wider">Mulai</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-ink-500 uppercase tracking-wider">Selesai</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-ink-500 uppercase tracking-wider">Durasi</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-ink-500 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-ink-500 uppercase tracking-wider">BBM (L)</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-ink-500 uppercase tracking-wider">Nilai BBM</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-ink-500 uppercase tracking-wider"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-50">
                    @foreach ($spks as $spk)
                    @php
                        $sortedEvents = $spk->events->sortBy('rec_datecreated');
                        $openEv  = $sortedEvents->firstWhere('drv_event', 'scan_open');
                        $closeEv = $spk->events->sortByDesc('rec_datecreated')->firstWhere('drv_event', 'scan_close');
                        $durMin  = ($openEv && $closeEv)
                            ? (int) round($closeEv->rec_datecreated->diffInSeconds($openEv->rec_datecreated) / 60)
                            : null;
                        $bbmL = round($spk->bbmLogs->sum('drv_liter'), 2);
                        $bbmV = (int) round($spk->bbmLogs->sum('drv_total'));
                    @endphp
                    <tr class="hover:bg-ink-50/50 transition-colors">
                        <td class="px-4 py-3">
                            <p class="font-mono font-semibold text-ink-800 text-xs">{{ $spk->drv_spk_code }}</p>
                            @if ($spk->drv_tr_dn_finalcode)
                                <p class="text-[10px] text-ink-400 mt-0.5">DN: {{ $spk->drv_tr_dn_finalcode }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-ink-700">
                            <p>{{ $spk->driver?->display_name ?? '-' }}</p>
                            @if ($spk->driver?->usr_fullname && $spk->driver->usr_fullname !== $spk->driver->usr_loginname)
                                <p class="text-[10px] text-ink-400 font-mono">{{ $spk->driver->usr_loginname }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-ink-700">{{ $spk->fromLonglat?->drv_name ?? $spk->drv_from_code ?? '-' }}</p>
                            @if ($spk->drv_dest_code)
                                <p class="text-ink-400 text-xs">→ {{ $spk->destLonglat?->drv_name ?? $spk->drv_dest_code }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-ink-600 text-xs">
                            {{ $openEv?->rec_datecreated?->wib()->format('d/m H:i') ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-ink-600 text-xs">
                            {{ $closeEv?->rec_datecreated?->wib()->format('d/m H:i') ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-center text-ink-600 text-xs">
                            {{ $fmtDur($durMin) }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $statusBadge($spk->drv_status) }}">
                                {{ $statusLabel($spk->drv_status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right text-ink-700 text-xs">
                            {{ $bbmL > 0 ? number_format($bbmL, 1) : '—' }}
                        </td>
                        <td class="px-4 py-3 text-right text-ink-700 text-xs">
                            {{ $bbmV > 0 ? 'Rp ' . number_format($bbmV, 0, ',', '.') : '—' }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <a href="{{ route('driver-hub.web.trips.show', $spk->id) }}"
                               class="text-brand-600 hover:text-brand-800 text-xs font-medium transition">
                                Detail
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-ink-50 border-t border-ink-200 font-semibold">
                        <td class="px-4 py-3 text-ink-700" colspan="7">
                            Total: {{ number_format($summary['total_rit']) }} rit
                            ({{ $summary['closed_rit'] }} selesai)
                        </td>
                        <td class="px-4 py-3 text-right text-ink-700">
                            {{ $summary['total_bbm_l'] > 0 ? number_format($summary['total_bbm_l'], 1) : '—' }}
                        </td>
                        <td class="px-4 py-3 text-right text-ink-700">
                            {{ $summary['total_bbm_v'] > 0 ? 'Rp ' . number_format($summary['total_bbm_v'], 0, ',', '.') : '—' }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @if ($spks->hasPages())
            <div class="p-4 border-t border-ink-100">{{ $spks->links() }}</div>
        @endif
    @endif
</section>

@endsection
