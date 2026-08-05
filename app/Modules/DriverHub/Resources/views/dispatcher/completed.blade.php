@extends('driver_hub::dispatcher.layout')
@section('title', 'SPK Selesai')
@section('page_title', 'SPK Selesai')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="text-ink-500 hover:text-ink-700">Dashboard</a>
    <span class="text-ink-300 mx-1">/</span>
    <span class="text-ink-700">SPK Selesai</span>
@endsection

@section('page_actions')
    <a href="{{ route('driver-hub.web.dashboard.tracking', request()->query()) }}"
       class="hidden sm:inline-flex text-sm text-ink-700 hover:text-ink-900 px-3 py-2 rounded-lg border border-ink-200 hover:bg-ink-50 transition">
        Lihat Tracking Lengkap
    </a>
    <a href="{{ route('driver-hub.web.dashboard.export', array_merge(request()->query(), ['status' => 'closed'])) }}"
       class="inline-flex items-center gap-1.5 text-sm px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-medium shadow-soft">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
        <span>Download CSV</span>
    </a>
@endsection

@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $spks */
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
@endphp

@section('content')

{{-- ===== HERO RINGKASAN ===== --}}
<section class="mb-6 rounded-2xl bg-gradient-to-br from-emerald-700 via-emerald-600 to-teal-600 text-white shadow-pop relative overflow-hidden">
    <div class="absolute inset-0 opacity-10 pointer-events-none"
         style="background-image:radial-gradient(circle at 20% 20%, white 0, transparent 40%), radial-gradient(circle at 80% 80%, white 0, transparent 40%);"></div>
    <div class="relative px-6 py-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <p class="text-xs uppercase tracking-[0.2em] text-white/70">SPK Selesai</p>
            <h2 class="mt-1 text-2xl font-bold leading-tight">{{ number_format($summary['total']) }} SPK closed</h2>
            <p class="text-sm text-white/80 mt-0.5">
                {{ $from->format('d M Y') }} — {{ $to->format('d M Y') }}
                · {{ $from->diffInDays($to) + 1 }} hari
            </p>
        </div>
        <div class="grid grid-cols-3 gap-px bg-white/15 rounded-xl overflow-hidden text-center backdrop-blur-sm">
            <div class="bg-emerald-900/40 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wide text-white/70">Rata-rata</div>
                <div class="mt-0.5 text-base font-bold leading-tight">{{ $fmtDur($summary['avg_total_sec'] ?? null) }}</div>
            </div>
            <div class="bg-emerald-900/40 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wide text-white/70">Tercepat</div>
                <div class="mt-0.5 text-base font-bold leading-tight">{{ $fmtDur($summary['min_total_sec'] ?? null) }}</div>
            </div>
            <div class="bg-emerald-900/40 px-4 py-3">
                <div class="text-[10px] uppercase tracking-wide text-white/70">Terlama</div>
                <div class="mt-0.5 text-base font-bold leading-tight">{{ $fmtDur($summary['max_total_sec'] ?? null) }}</div>
            </div>
        </div>
    </div>
    @if ($summary['top_longest'])
        <div class="relative px-6 pb-4 -mt-1 text-xs text-white/85">
            Bottleneck dominan:
            <span class="ml-1 px-2 py-0.5 rounded bg-white/15 font-semibold">{{ $summary['top_longest'] }}</span>
            <span class="text-white/60">({{ $summary['top_count'] }} dari {{ $summary['total'] }} SPK)</span>
        </div>
    @endif
</section>

{{-- ===== FILTER ===== --}}
<section class="mb-5 bg-white rounded-2xl border border-ink-200 shadow-soft p-4">
    <form method="GET" action="{{ route('driver-hub.web.dashboard.completed') }}"
          class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <label class="block">
            <span class="text-[11px] text-ink-500 uppercase tracking-wide">Dari</span>
            <input type="date" name="from" value="{{ $from->toDateString() }}"
                   class="mt-1 w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"/>
        </label>
        <label class="block">
            <span class="text-[11px] text-ink-500 uppercase tracking-wide">Sampai</span>
            <input type="date" name="to" value="{{ $to->toDateString() }}"
                   class="mt-1 w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"/>
        </label>
        <label class="block">
            <span class="text-[11px] text-ink-500 uppercase tracking-wide">Driver</span>
            <div class="mt-1">
                @include('driver_hub::dispatcher.partials.driver-combobox', [
                    'drivers'          => $driverList,
                    'selectedDriverId' => $driverId,
                ])
            </div>
        </label>
        <label class="block">
            <span class="text-[11px] text-ink-500 uppercase tracking-wide">Cara Selesai</span>
            <select name="close_type"
                    class="mt-1 w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
                <option value="" @selected($closeType === '')>Semua</option>
                <option value="normal" @selected($closeType === 'normal')>Selesai Normal</option>
                <option value="request" @selected($closeType === 'request')>Via Request (Catatan)</option>
            </select>
        </label>
        <label class="block">
            <span class="text-[11px] text-ink-500 uppercase tracking-wide">Cari Kode SPK / DN</span>
            <input type="text" name="q" value="{{ $q }}" placeholder="contoh: SPK260002…"
                   class="mt-1 w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"/>
        </label>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium">Terapkan</button>
            <a href="{{ route('driver-hub.web.dashboard.completed') }}"
               class="px-3 py-2 rounded-lg border border-ink-200 text-ink-700 hover:bg-ink-50 text-sm">Reset</a>
        </div>
    </form>
</section>

{{-- ===== RATA-RATA PER FASE ===== --}}
@if ($summary['total'] > 0)
<section class="mb-5 bg-white rounded-2xl border border-ink-200 shadow-soft p-5">
    <div class="flex items-center justify-between mb-3">
        <h3 class="font-semibold text-ink-900">Rata-rata Durasi per Fase</h3>
        <p class="text-[11px] text-ink-400">Dari {{ $summary['total'] }} SPK selesai</p>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
        @foreach (($summary['phase_avg_sec'] ?? []) as $label => $avgSec)
            <div class="border border-ink-100 rounded-lg p-3 bg-ink-50/50">
                <div class="text-[11px] text-ink-500 leading-tight min-h-7">{{ $label }}</div>
                <div class="mt-1 text-base font-semibold {{ $cellColor($avgSec, $label) }}">
                    {{ $fmtDur($avgSec) }}
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- ===== TABEL ===== --}}
<section class="bg-white rounded-2xl border border-ink-200 shadow-soft overflow-hidden">
    <header class="px-5 py-4 border-b border-ink-200 flex items-center justify-between">
        <div>
            <h3 class="font-semibold text-ink-900">Daftar SPK Selesai</h3>
            <p class="text-xs text-ink-500 mt-0.5">Klik kode untuk lihat timeline lengkap & bukti per checkpoint.</p>
        </div>
        <p class="text-xs text-ink-500">
            {{ $spks->firstItem() ?? 0 }}–{{ $spks->lastItem() ?? 0 }} dari {{ $spks->total() }}
        </p>
    </header>

    @if ($spks->isEmpty())
        <div class="p-12 text-center">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-ink-100 text-ink-500 mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
            </div>
            <p class="text-ink-700 font-medium">Belum ada SPK selesai pada periode ini</p>
            <p class="text-xs text-ink-500 mt-1">Coba perluas rentang tanggal atau hapus filter driver.</p>
        </div>
    @else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-ink-50 text-ink-600 text-xs uppercase tracking-wide">
                <tr>
                    <th class="px-3 py-2 text-left sticky left-0 bg-ink-50 z-10">Kode SPK</th>
                    <th class="px-3 py-2 text-left">Driver</th>
                    <th class="px-3 py-2 text-left">Rute</th>
                    <th class="px-3 py-2 text-left whitespace-nowrap">Mulai → Selesai</th>
                    <th class="px-3 py-2 text-right">Total</th>
                    <th class="px-3 py-2 text-left min-w-[26rem]">Timeline Fase</th>
                    <th class="px-3 py-2 text-left whitespace-nowrap">Bottleneck</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @foreach ($spks as $spk)
                    <tr class="hover:bg-emerald-50/40 odd:bg-white even:bg-ink-50/30">
                        <td class="px-3 py-2 sticky left-0 bg-inherit z-10">
                            <a href="{{ route('driver-hub.web.trips.show', $spk->id) }}"
                               class="font-mono text-brand-700 hover:underline font-semibold">
                                {{ $spk->drv_spk_code }}
                            </a>
                            @if ($spk->drv_tr_dn_finalcode)
                                <div class="text-[11px] text-ink-400 font-mono">DN {{ $spk->drv_tr_dn_finalcode }}</div>
                            @endif
                            <div class="text-[11px] text-ink-400">{{ optional($spk->rec_datecreated?->wib())->format('d M Y') }}</div>
                            @include('driver_hub::dispatcher.partials.close-type-badge', ['spk' => $spk, 'variant' => 'compact'])
                        </td>
                        <td class="px-3 py-2">
                            <div class="text-ink-900">{{ $spk->driver?->display_name ?: '—' }}</div>
                            @if ($spk->drv_vehicle_code)
                                <div class="text-[11px] text-ink-400">{{ $spk->drv_vehicle_code }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-[12px]">
                            <div class="truncate max-w-[200px]" title="{{ $spk->fromLonglat?->drv_name }}">
                                <span class="text-ink-500">↑</span> {{ $spk->fromLonglat?->drv_name ?: $spk->drv_from_code }}
                            </div>
                            <div class="truncate max-w-[200px] text-ink-700" title="{{ $spk->destLonglat?->drv_name }}">
                                <span class="text-ink-500">↓</span> {{ $spk->destLonglat?->drv_name ?: $spk->drv_dest_code }}
                            </div>
                        </td>
                        <td class="px-3 py-2 text-[11px] whitespace-nowrap text-ink-600">
                            @if ($spk->start_at)
                                {{ $spk->start_at->wib()->format('d/m H:i') }}
                            @else — @endif
                            <div class="text-ink-400">
                                @if ($spk->end_at)
                                    → {{ $spk->end_at->wib()->format('d/m H:i') }}
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-2 text-right font-semibold whitespace-nowrap {{ $spk->total_sec === null ? 'text-ink-300' : 'text-ink-900' }}">
                            {{ $fmtDur($spk->total_sec) }}
                        </td>
                        <td class="px-3 py-2">
                            @php $tl = $spk->timeline ?? []; @endphp
                            @if (count($tl))
                                <div class="flex flex-wrap items-center gap-1">
                                    @foreach ($tl as $idx => $seg)
                                        @php
                                            $stop = $seg['kind'] === 'stop';
                                            $t1 = $stop ? 60 : 90; $t2 = $stop ? 120 : 180;
                                            $segSec = (int) ($seg['sec'] ?? (($seg['min'] ?? 0) * 60));
                                            $segMin = $segSec / 60;
                                            $tone = $segMin <= $t1 ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
                                                  : ($segMin <= $t2 ? 'bg-amber-50 border-amber-200 text-amber-700'
                                                  : 'bg-rose-50 border-rose-200 text-rose-700');
                                            $isLongest = ($spk->longest_label === $seg['label']);
                                        @endphp
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium border {{ $tone }} {{ $isLongest ? 'ring-1 ring-rose-400' : '' }}"
                                              title="{{ $seg['label'] }} · {{ $fmtDur($segSec) }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $stop ? 'bg-amber-500' : 'bg-brand-500' }}"></span>
                                            <span>{{ $seg['label'] }}</span>
                                            <span class="text-[10px] opacity-80 whitespace-nowrap">{{ $fmtDur($segSec) }}</span>
                                        </span>
                                        @if ($idx < count($tl) - 1)
                                            <svg class="w-3 h-3 text-ink-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <span class="text-ink-300 text-xs">— belum ada event —</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-[11px]">
                            @if ($spk->longest_label)
                                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200 whitespace-nowrap">
                                    {{ $spk->longest_label }} · {{ $fmtDur($spk->longest_sec) }}
                                </span>
                            @else — @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="px-5 py-3 border-t border-ink-100 bg-ink-50/60">
        {{ $spks->links() }}
    </div>
    @endif
</section>

@endsection
