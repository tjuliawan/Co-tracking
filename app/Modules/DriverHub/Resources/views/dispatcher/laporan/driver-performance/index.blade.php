@extends('driver_hub::dispatcher.layout')
@section('title', 'Performa Driver')
@section('page_title', 'Performa Driver')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="text-ink-500 hover:text-ink-700">Dashboard</a>
    <span class="text-ink-300 mx-1">/</span>
    <span class="text-ink-700">Performa Driver</span>
@endsection

@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $perDriver */
    /** @var array $summary */
    /** @var \Carbon\Carbon $from */
    /** @var \Carbon\Carbon $to */

    $complianceColor = function (?int $pct): string {
        if ($pct === null) return 'text-ink-400';
        if ($pct >= 80)   return 'text-emerald-600 font-semibold';
        if ($pct >= 60)   return 'text-amber-600 font-semibold';
        return 'text-rose-600 font-bold';
    };
    $barColor = function (?int $pct): string {
        if ($pct === null) return 'bg-ink-300';
        if ($pct >= 80)   return 'bg-emerald-500';
        if ($pct >= 60)   return 'bg-amber-400';
        return 'bg-rose-500';
    };
    $cardBorder = function (?int $pct): string {
        if ($pct === null) return 'border-ink-200';
        if ($pct >= 80)   return 'border-l-4 border-l-emerald-400 border-ink-100';
        if ($pct >= 60)   return 'border-l-4 border-l-amber-400 border-ink-100';
        return 'border-l-4 border-l-rose-400 border-ink-100';
    };
@endphp

@section('content')

{{-- ===== HERO ===== --}}
<section class="mb-5 rounded-2xl bg-gradient-to-br from-brand-700 via-brand-600 to-indigo-600 text-white shadow-pop relative overflow-hidden">
    <div class="absolute inset-0 opacity-10 pointer-events-none"
         style="background-image:radial-gradient(circle at 15% 50%, white 0, transparent 40%),radial-gradient(circle at 85% 20%, white 0, transparent 40%);"></div>
    <div class="relative px-5 py-4 sm:px-6 sm:py-5">
        <p class="text-[10px] uppercase tracking-[0.2em] text-white/70">Laporan</p>
        <h2 class="mt-0.5 text-xl sm:text-2xl font-bold leading-tight">Performa Driver</h2>
        <p class="text-xs text-white/70 mt-0.5">{{ $from->format('d M Y') }} — {{ $to->format('d M Y') }}</p>

        {{-- Stats grid: 2x2 on mobile, 4x1 on sm+ --}}
        <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-px bg-white/15 rounded-xl overflow-hidden text-center backdrop-blur-sm">
            <div class="bg-brand-900/40 px-3 py-3 sm:px-4">
                <div class="text-[9px] uppercase tracking-wide text-white/70">Driver Aktif</div>
                <div class="mt-0.5 text-2xl font-bold">{{ $summary['total_drivers'] }}</div>
            </div>
            <div class="bg-brand-900/40 px-3 py-3 sm:px-4">
                <div class="text-[9px] uppercase tracking-wide text-white/70">Total SPK</div>
                <div class="mt-0.5 text-2xl font-bold">{{ number_format($summary['total_spks']) }}</div>
            </div>
            <div class="bg-brand-900/40 px-3 py-3 sm:px-4">
                <div class="text-[9px] uppercase tracking-wide text-white/70">Selesai</div>
                <div class="mt-0.5 text-2xl font-bold">{{ number_format($summary['total_closed']) }}</div>
            </div>
            <div class="bg-brand-900/40 px-3 py-3 sm:px-4">
                <div class="text-[9px] uppercase tracking-wide text-white/70">Avg Compliance</div>
                <div class="mt-0.5 text-2xl font-bold">
                    @php $avgPct = $summary['avg_compliance'] !== null ? (string) round($summary['avg_compliance']) : null; @endphp
                    {{ $avgPct !== null ? "{$avgPct}%" : '—' }}
                </div>
            </div>
        </div>
    </div>
    @if ($summary['below_80_pct'] > 0)
        <div class="bg-rose-500/20 border-t border-rose-300/20 px-5 py-2 flex items-center gap-2">
            <svg class="w-4 h-4 text-rose-200 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
            <span class="text-sm text-rose-100">
                <strong>{{ $summary['below_80_pct'] }} driver</strong> compliance di bawah 80% — perlu perhatian.
            </span>
        </div>
    @endif
</section>

{{-- ===== FILTER ===== --}}
<section class="mb-5 bg-white border border-ink-100 rounded-2xl shadow-soft p-4 sm:p-5">
    <form method="GET" action="{{ route('driver-hub.web.laporan.driver-performance.index') }}"
          class="space-y-3">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="flex flex-col gap-1">
                <label class="text-[10px] font-semibold text-ink-500 uppercase tracking-wide">Dari</label>
                <input type="date" name="date_from" value="{{ $from->format('Y-m-d') }}"
                       class="border border-ink-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 w-full"/>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-[10px] font-semibold text-ink-500 uppercase tracking-wide">Sampai</label>
                <input type="date" name="date_to" value="{{ $to->format('Y-m-d') }}"
                       class="border border-ink-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 w-full"/>
            </div>
            <div class="col-span-2 sm:col-span-1 flex flex-col gap-1">
                <label class="text-[10px] font-semibold text-ink-500 uppercase tracking-wide">Area</label>
                <select name="area_code" class="border border-ink-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 w-full">
                    <option value="">Semua Area</option>
                    @foreach ($areas as $a)
                        <option value="{{ $a }}" @selected($areaCode === $a)>{{ $a }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 sm:col-span-1 flex flex-col gap-1">
                <label class="text-[10px] font-semibold text-ink-500 uppercase tracking-wide">Driver</label>
                @include('driver_hub::dispatcher.partials.driver-combobox', [
                    'drivers'          => $drivers,
                    'selectedDriverId' => $driverId,
                    'placeholder'      => 'Semua Driver',
                ])
            </div>
        </div>
        <div class="flex gap-2 pt-1">
            <button type="submit"
                    class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold rounded-xl transition">
                Tampilkan
            </button>
            @if ($driverId || $areaCode || request('date_from'))
                <a href="{{ route('driver-hub.web.laporan.driver-performance.index') }}"
                   class="flex-1 sm:flex-none inline-flex items-center justify-center px-5 py-2.5 text-sm text-ink-500 hover:text-ink-700 border border-ink-200 rounded-xl transition">
                    Reset
                </a>
            @endif
        </div>
    </form>
</section>

{{-- ===== DATA ===== --}}
<section class="bg-white border border-ink-100 rounded-2xl shadow-soft overflow-hidden">
    <div class="px-4 sm:px-5 py-4 border-b border-ink-100 flex items-center justify-between">
        <div>
            <h3 class="font-semibold text-ink-800 text-sm sm:text-base">Ringkasan per Driver</h3>
            <span class="text-xs text-ink-400">Compliance terendah → tertinggi</span>
        </div>
        <p class="text-xs text-ink-500">
            {{ $perDriver->firstItem() ?? 0 }}–{{ $perDriver->lastItem() ?? 0 }} dari {{ $perDriver->total() }}
        </p>
    </div>

    @if ($perDriver->isEmpty())
        <div class="py-14 text-center text-ink-400">
            <svg class="w-12 h-12 mx-auto mb-3 text-ink-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-2a4 4 0 100-8 4 4 0 000 8zm6 0a3 3 0 100-6 3 3 0 000 6zm-12 0a3 3 0 100-6 3 3 0 000 6z"/>
            </svg>
            <p class="font-medium text-sm">Tidak ada data driver pada periode ini.</p>
        </div>
    @else

        {{-- ===== MOBILE: CARDS ===== --}}
        <div class="divide-y divide-ink-100 md:hidden">
            @foreach ($perDriver as $pd)
            @php
                $pct    = $pd['compliance'];
                $driver = $pd['driver'];
            @endphp
            <div class="p-4 {{ $cardBorder($pct) }}">
                {{-- Driver info --}}
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div class="min-w-0">
                        <p class="font-semibold text-ink-800 text-sm truncate">{{ $driver?->display_name ?? '—' }}</p>
                        @if ($driver?->usr_fullname && $driver->usr_fullname !== $driver->usr_loginname)
                            <p class="text-[11px] text-ink-400 font-mono">{{ $driver->usr_loginname }}</p>
                        @endif
                        @if ($driver?->rec_areacode)
                            <p class="text-[10px] text-ink-400">{{ $driver->rec_areacode }}</p>
                        @endif
                    </div>
                    {{-- Compliance badge --}}
                    <div class="flex-none text-right">
                        <div class="text-2xl font-bold {{ $complianceColor($pct) }}">
                            {{ $pct !== null ? "{$pct}%" : '—' }}
                        </div>
                        <div class="text-[10px] text-ink-400">compliance</div>
                    </div>
                </div>

                {{-- Progress bar --}}
                <div class="h-2 bg-ink-100 rounded-full overflow-hidden mb-3">
                    <div class="h-full rounded-full {{ $barColor($pct) }} transition-all"
                         style="width: {{ $pct ?? 0 }}%"></div>
                </div>

                {{-- Stats grid 2x2 --}}
                <div class="grid grid-cols-4 gap-1 text-center">
                    <div class="bg-ink-50 rounded-lg py-2">
                        <div class="text-base font-bold text-ink-800">{{ $pd['total'] }}</div>
                        <div class="text-[9px] text-ink-400 uppercase tracking-wide">Total</div>
                    </div>
                    <div class="bg-emerald-50 rounded-lg py-2">
                        <div class="text-base font-bold text-emerald-600">{{ $pd['closed'] }}</div>
                        <div class="text-[9px] text-emerald-500 uppercase tracking-wide">Selesai</div>
                    </div>
                    <div class="bg-amber-50 rounded-lg py-2">
                        <div class="text-base font-bold text-amber-600">{{ $pd['active'] ?: '0' }}</div>
                        <div class="text-[9px] text-amber-500 uppercase tracking-wide">Aktif</div>
                    </div>
                    <div class="bg-rose-50 rounded-lg py-2">
                        <div class="text-base font-bold text-rose-500">{{ $pd['expired'] ?: '0' }}</div>
                        <div class="text-[9px] text-rose-400 uppercase tracking-wide">Expired</div>
                    </div>
                </div>

                @if ($pd['cancelled'] > 0)
                    <p class="text-[10px] text-ink-400 mt-2 text-right">{{ $pd['cancelled'] }} dibatalkan (tidak dihitung)</p>
                @endif
            </div>
            @endforeach
        </div>

        {{-- ===== DESKTOP: TABLE ===== --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-ink-50 border-b border-ink-100">
                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-ink-500 uppercase tracking-wider">Driver</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-ink-500 uppercase tracking-wider">Total</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-emerald-600 uppercase tracking-wider">Selesai</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-amber-600 uppercase tracking-wider">Aktif</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-rose-500 uppercase tracking-wider">Expired</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-ink-400 uppercase tracking-wider">Dibatalkan</th>
                        <th class="px-5 py-3 text-center text-[11px] font-semibold text-ink-500 uppercase tracking-wider" style="min-width:160px">Compliance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-50">
                    @foreach ($perDriver as $pd)
                    @php
                        $pct    = $pd['compliance'];
                        $driver = $pd['driver'];
                    @endphp
                    <tr class="hover:bg-ink-50/50 transition-colors">
                        <td class="px-5 py-3">
                            <p class="font-semibold text-ink-800">{{ $driver?->display_name ?? '—' }}</p>
                            @if ($driver?->usr_fullname && $driver->usr_fullname !== $driver->usr_loginname)
                                <p class="text-[11px] text-ink-400 font-mono">{{ $driver->usr_loginname }}</p>
                            @endif
                            @if ($driver?->rec_areacode)
                                <p class="text-[10px] text-ink-400 mt-0.5">{{ $driver->rec_areacode }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center font-semibold text-ink-700">{{ $pd['total'] }}</td>
                        <td class="px-4 py-3 text-center font-bold text-emerald-600">{{ $pd['closed'] }}</td>
                        <td class="px-4 py-3 text-center text-amber-600">{{ $pd['active'] ?: '—' }}</td>
                        <td class="px-4 py-3 text-center text-rose-500">{{ $pd['expired'] ?: '—' }}</td>
                        <td class="px-4 py-3 text-center text-ink-400">{{ $pd['cancelled'] ?: '—' }}</td>
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <div class="flex-1 h-2 bg-ink-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full {{ $barColor($pct) }}"
                                         style="width: {{ $pct ?? 0 }}%"></div>
                                </div>
                                <span class="text-sm min-w-[38px] text-right {{ $complianceColor($pct) }}">
                                    {{ $pct !== null ? "{$pct}%" : '—' }}
                                </span>
                            </div>
                            @if ($pct !== null)
                                <div class="mt-1 text-[10px] text-ink-400">
                                    {{ $pd['closed'] }}/{{ $pd['non_cancelled'] }} diselesaikan
                                </div>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Legend --}}
        <div class="px-4 sm:px-5 py-3 border-t border-ink-100 bg-ink-50/50 flex flex-wrap gap-3 text-xs text-ink-500">
            <span class="flex items-center gap-1.5"><span class="w-3 h-2 rounded-full bg-emerald-500 inline-block"></span>≥ 80% Baik</span>
            <span class="flex items-center gap-1.5"><span class="w-3 h-2 rounded-full bg-amber-400 inline-block"></span>60–79% Perlu Perhatian</span>
            <span class="flex items-center gap-1.5"><span class="w-3 h-2 rounded-full bg-rose-500 inline-block"></span>&lt; 60% Tidak Sesuai SOP</span>
            <span class="ml-auto text-ink-400 italic text-[10px] hidden sm:block">Cancelled tidak masuk hitungan compliance.</span>
        </div>

        @if ($perDriver->hasPages())
            <div class="px-4 sm:px-5 py-3 border-t border-ink-100">
                {{ $perDriver->links() }}
            </div>
        @endif
    @endif
</section>

@endsection
