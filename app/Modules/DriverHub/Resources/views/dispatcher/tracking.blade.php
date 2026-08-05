@extends('driver_hub::dispatcher.layout')
@section('title', 'Tracking Durasi SPK')
@section('page_title', 'Tracking Durasi SPK')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="text-ink-500 hover:text-ink-700">Dashboard</a>
    <span class="text-ink-300 mx-1">/</span>
    <span class="text-ink-700">Tracking Durasi</span>
@endsection

@section('page_actions')
    <a href="{{ route('driver-hub.web.dashboard') }}"
       class="hidden sm:inline-flex text-sm text-ink-700 hover:text-ink-900 px-3 py-2 rounded-lg border border-ink-200 hover:bg-ink-50 transition">
        ← Kembali ke Dashboard
    </a>
    <a href="{{ route('driver-hub.web.dashboard.export', request()->query()) }}"
       class="inline-flex items-center gap-1.5 text-sm px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-medium shadow-soft">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
        <span>Download Excel/CSV</span>
    </a>
@endsection

@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $rows */
    /** @var array<int,string> $phases */
    /** @var array $summary */
    /** @var \Carbon\Carbon $from */
    /** @var \Carbon\Carbon $to */

    /**
     * Format durasi (detik) jadi string "X jam Y menit Z detik".
     * Mengabaikan komponen yang nol; tampilkan setidaknya "0 detik".
     */
    $fmtDur = function (?int $sec) {
        if ($sec === null) return '—';
        $sec = max(0, (int) $sec);
        $h = intdiv($sec, 3600);
        $m = intdiv($sec % 3600, 60);
        $s = $sec % 60;
        $parts = [];
        if ($h > 0) $parts[] = $h . ' jam';
        if ($m > 0) $parts[] = $m . ' menit';
        if ($s > 0 && $h === 0) $parts[] = $s . ' detik';
        return $parts ? implode(' ', $parts) : '0 detik';
    };

    // Threshold warna: travel vs stop. Travel default ≤ 90m hijau, ≤ 180m amber, lainnya rose.
    // Stop default ≤ 60m hijau, ≤ 120m amber, lainnya rose. Ambil dari detik.
    $isStopPhase = fn (string $label) => str_starts_with($label, 'Di ');
    $cellColor = function (?int $sec, string $label) use ($isStopPhase) {
        if ($sec === null) return 'text-ink-300';
        $min = $sec / 60;
        if ($isStopPhase($label)) {
            if ($min <= 60)  return 'text-emerald-600';
            if ($min <= 120) return 'text-amber-600';
            return 'text-rose-600 font-semibold';
        }
        if ($min <= 90)  return 'text-emerald-600';
        if ($min <= 180) return 'text-amber-600';
        return 'text-rose-600 font-semibold';
    };

    $statusOptions = [
        ''            => 'Semua status',
        'closed'      => 'Selesai',
        'in_progress' => 'Berjalan',
        'accepted'    => 'Diterima',
        'issued'      => 'Diterbitkan',
        'expired'     => 'Kedaluwarsa',
        'cancelled'   => 'Dibatalkan',
    ];
@endphp

@section('content')

{{-- ===== FILTER BAR ===== --}}
<section class="mb-6 bg-white rounded-2xl border border-ink-200 shadow-soft p-5">
    <form method="GET" action="{{ route('driver-hub.web.dashboard.tracking') }}"
          class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <label class="block">
            <span class="text-xs text-ink-500 uppercase tracking-wide">Dari</span>
            <input type="date" name="from" value="{{ $from->toDateString() }}" required
                   class="mt-1 w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"/>
        </label>
        <label class="block">
            <span class="text-xs text-ink-500 uppercase tracking-wide">Sampai</span>
            <input type="date" name="to" value="{{ $to->toDateString() }}" required
                   class="mt-1 w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"/>
        </label>
        <label class="block">
            <span class="text-xs text-ink-500 uppercase tracking-wide">Status</span>
            <select name="status" class="mt-1 w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
                @foreach ($statusOptions as $val => $label)
                    <option value="{{ $val }}" @selected($filters['status'] === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="text-xs text-ink-500 uppercase tracking-wide">Driver</span>
            <div class="mt-1">
                @include('driver_hub::dispatcher.partials.driver-combobox', [
                    'drivers'          => $driverList,
                    'selectedDriverId' => $filters['driver_id'] ?? '',
                ])
            </div>
        </label>
        <label class="block">
            <span class="text-xs text-ink-500 uppercase tracking-wide">Cari Kode SPK / DN</span>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="contoh: SPK260002…"
                   class="mt-1 w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"/>
        </label>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium">
                Terapkan
            </button>
            <a href="{{ route('driver-hub.web.dashboard.tracking') }}"
               class="px-3 py-2 rounded-lg border border-ink-200 text-ink-700 hover:bg-ink-50 text-sm">Reset</a>
        </div>
    </form>
</section>

{{-- ===== SUMMARY STRIP ===== --}}
<section class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
    <div class="bg-white rounded-2xl border border-ink-200 p-4 shadow-soft">
        <div class="text-xs text-ink-500 uppercase tracking-wide">Total SPK</div>
        <div class="mt-1 text-2xl font-semibold text-ink-900">{{ number_format($summary['total_rows']) }}</div>
        <div class="text-xs text-ink-400 mt-0.5">{{ $summary['completed'] }} selesai · {{ $summary['total_rows'] - $summary['completed'] }} belum</div>
    </div>
    <div class="bg-white rounded-2xl border border-ink-200 p-4 shadow-soft">
        <div class="text-xs text-ink-500 uppercase tracking-wide">Rata-rata Total Durasi</div>
        <div class="mt-1 text-xl font-semibold text-brand-700">{{ $fmtDur($summary['avg_total_sec'] ?? null) }}</div>
        <div class="text-xs text-ink-400 mt-0.5">
            min {{ $fmtDur($summary['min_total_sec'] ?? null) }} · max {{ $fmtDur($summary['max_total_sec'] ?? null) }}
        </div>
    </div>
    <div class="bg-white rounded-2xl border border-ink-200 p-4 shadow-soft">
        <div class="text-xs text-ink-500 uppercase tracking-wide">Fase Paling Sering Lama</div>
        <div class="mt-1 text-base font-semibold text-rose-600 truncate">
            {{ $summary['top_longest_phase'] ?? '—' }}
        </div>
        <div class="text-xs text-ink-400 mt-0.5">{{ $summary['top_longest_count'] }} dari {{ $summary['completed'] }} SPK selesai</div>
    </div>
    <div class="bg-white rounded-2xl border border-ink-200 p-4 shadow-soft">
        <div class="text-xs text-ink-500 uppercase tracking-wide">Periode</div>
        <div class="mt-1 text-sm font-semibold text-ink-900">
            {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}
        </div>
        <div class="text-xs text-ink-400 mt-0.5">{{ $from->diffInDays($to) + 1 }} hari</div>
    </div>
</section>

{{-- ===== RATA-RATA PER FASE ===== --}}
@if ($summary['completed'] > 0)
<section class="mb-6 bg-white rounded-2xl border border-ink-200 shadow-soft p-5">
    <h3 class="font-semibold text-ink-900 mb-3">Rata-rata Durasi per Fase</h3>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
        @foreach (($summary['phase_averages_sec'] ?? []) as $label => $avgSec)
            <div class="border border-ink-100 rounded-lg p-3 bg-ink-50/50">
                <div class="text-[11px] text-ink-500 leading-tight min-h-7">{{ $label }}</div>
                <div class="mt-1 text-base font-semibold {{ $cellColor($avgSec, $label) }}">
                    {{ $fmtDur($avgSec) }}
                </div>
            </div>
        @endforeach
    </div>
    <p class="text-xs text-ink-400 mt-3">
        Hijau = wajar · Kuning = perlu perhatian · Merah = perlu investigasi.
        Threshold travel ≤ 90 menit / ≤ 180 menit. Threshold stop ≤ 60 menit / ≤ 120 menit.
    </p>
</section>
@endif

{{-- ===== TABEL TRACKING ===== --}}
<section class="bg-white rounded-2xl border border-ink-200 shadow-soft overflow-hidden">
    <header class="px-5 py-4 border-b border-ink-200 flex items-center justify-between">
        <div>
            <h3 class="font-semibold text-ink-900">Detail per SPK</h3>
            <p class="text-xs text-ink-500 mt-0.5">Klik kode SPK untuk lihat timeline lengkap. Sel berwarna merah = fase yang membutuhkan investigasi.</p>
        </div>
        <p class="text-xs text-ink-500">
            {{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} dari {{ $rows->total() }}
        </p>
    </header>

    @if ($rows->isEmpty())
        <div class="p-10 text-center text-ink-500">
            <p>Tidak ada SPK pada periode ini.</p>
        </div>
    @else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-ink-50 text-ink-600 text-xs uppercase tracking-wide">
                <tr>
                    <th class="px-3 py-2 text-left sticky left-0 bg-ink-50 z-10">Kode SPK</th>
                    <th class="px-3 py-2 text-left">Driver / Helper</th>
                    <th class="px-3 py-2 text-left">Status</th>
                    <th class="px-3 py-2 text-right">Total</th>
                    @foreach ($phases as $label)
                        <th class="px-3 py-2 text-right whitespace-nowrap">{{ $label }}</th>
                    @endforeach
                    <th class="px-3 py-2 text-left whitespace-nowrap">Fase Terlama</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @foreach ($rows as $r)
                    @php $spk = $r->spk; @endphp
                    <tr class="hover:bg-brand-50/40">
                        <td class="px-3 py-2 sticky left-0 bg-white z-10">
                            <a href="{{ route('driver-hub.web.trips.show', $spk->id) }}"
                               class="font-mono text-brand-700 hover:underline">{{ $spk->drv_spk_code }}</a>
                            @if ($spk->drv_tr_dn_finalcode)
                                <div class="text-[11px] text-ink-400 font-mono">DN {{ $spk->drv_tr_dn_finalcode }}</div>
                            @endif
                            <div class="text-[11px] text-ink-400">
                                {{ optional($spk->rec_datecreated?->wib())->format('d M Y H:i') }}
                            </div>
                        </td>
                        <td class="px-3 py-2">
                            <div class="text-ink-900">{{ $spk->driver?->display_name ?: '—' }}</div>
                            @if ($spk->drv_helper_code)
                                <div class="text-[11px] text-ink-500">helper: {{ $spk->drv_helper_code }}</div>
                            @endif
                            @if ($spk->drv_vehicle_code)
                                <div class="text-[11px] text-ink-400">{{ $spk->drv_vehicle_code }} · {{ $spk->drv_typetruck }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            @include('driver_hub::dispatcher.partials.status-badge', ['status' => $spk->drv_status])
                        </td>
                        <td class="px-3 py-2 text-right font-semibold whitespace-nowrap {{ $r->total_sec === null ? 'text-ink-300' : 'text-ink-900' }}">
                            {{ $fmtDur($r->total_sec) }}
                        </td>
                        @foreach ($phases as $label)
                            @php $sec = $r->phase_sec[$label] ?? null; $isLongest = $r->longest_label === $label; @endphp
                            <td class="px-3 py-2 text-right whitespace-nowrap {{ $cellColor($sec, $label) }} {{ $isLongest && $sec !== null ? 'bg-rose-50' : '' }}">
                                {{ $fmtDur($sec) }}
                            </td>
                        @endforeach
                        <td class="px-3 py-2 whitespace-nowrap">
                            @if ($r->longest_label)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 text-xs font-medium">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a8 8 0 100 16 8 8 0 000-16zm.75 4a.75.75 0 00-1.5 0v4.25c0 .2.08.39.22.53l2.75 2.75a.75.75 0 101.06-1.06L10.75 9.94V6z"/></svg>
                                    {{ $r->longest_label }} · {{ $fmtDur($r->longest_sec) }}
                                </span>
                            @else
                                <span class="text-ink-300 text-xs">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="px-5 py-3 border-t border-ink-100 bg-ink-50/60">
        {{ $rows->links() }}
    </div>
    @endif
</section>

@endsection
