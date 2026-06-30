@extends('driver_hub::dispatcher.layout')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard Operasional')
@section('breadcrumb')<span class="text-ink-700">Dashboard</span>@endsection

@section('page_actions')
    <a href="{{ route('driver-hub.web.trips.index') }}"
       class="hidden sm:inline-flex text-sm text-ink-700 hover:text-ink-900 px-3 py-2 rounded-lg border border-ink-200 hover:bg-ink-50 transition">
        Lihat semua SPK
    </a>
    <a href="{{ route('driver-hub.web.trips.rcm.browse') }}"
       class="inline-flex items-center gap-1.5 text-sm bg-gradient-to-br from-brand-500 to-brand-600 hover:from-brand-600 hover:to-brand-700 text-white px-4 py-2 rounded-lg font-medium shadow-brand transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
        <span class="hidden sm:inline">Import SPK dari RCM</span><span class="sm:hidden">Import RCM</span>
    </a>
@endsection

@section('content')

{{-- ===== HERO + RINGKASAN OPERASIONAL ===== --}}
<section class="mb-6 rounded-2xl bg-gradient-to-br from-ink-900 via-ink-800 to-brand-700 text-white shadow-pop relative overflow-hidden">
    <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-brand-500/20 blur-3xl pointer-events-none"></div>
    <div class="absolute -right-8 bottom-0 w-40 h-40 rounded-full bg-white/5 blur-2xl pointer-events-none"></div>

    <div class="relative px-6 sm:px-8 pt-6 sm:pt-8 pb-5 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div class="min-w-0">
            <p class="text-[11px] uppercase tracking-widest text-brand-200 font-semibold">Selamat datang</p>
            <h2 class="mt-1 text-2xl sm:text-3xl font-bold leading-tight">Pantau &amp; terbitkan SPK dengan cepat.</h2>
            <p class="mt-2 text-ink-300 text-sm max-w-2xl">
                Ringkasan operasional Driver_Hub: SPK aktif, status driver, dan SPK terbaru.
            </p>
        </div>
        <div class="flex items-center gap-2 text-xs text-ink-200/80 flex-none">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ now()->translatedFormat('l, d F Y · H:i') }}
        </div>
    </div>

    <div class="relative grid grid-cols-1 md:grid-cols-3 gap-4 px-6 sm:px-8 pb-8">
        <!-- 1. SPK Terbit -->
        <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-5 hover:bg-white/15 transition group">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs uppercase tracking-wider text-brand-200 font-semibold mb-1">Total Terbit</p>
                    <p class="text-4xl font-bold text-white">{{ number_format($stats['issued_in_period'] ?? 0) }}</p>
                </div>
                <div class="p-3 bg-white/10 rounded-xl group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6 text-brand-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>
            <p class="text-xs text-ink-200 mt-3">SPK diterbitkan dalam rentang tanggal.</p>
        </div>

        <!-- 2. Sudah Diproses -->
        <div class="bg-gradient-to-br from-emerald-500/20 to-emerald-600/10 backdrop-blur-md border border-emerald-500/30 rounded-2xl p-5 hover:from-emerald-500/30 transition group">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs uppercase tracking-wider text-emerald-200 font-semibold mb-1">Sudah Diproses</p>
                    <p class="text-4xl font-bold text-emerald-50">{{ number_format($stats['processed_in_period'] ?? 0) }}</p>
                </div>
                <div class="p-3 bg-emerald-500/20 rounded-xl group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6 text-emerald-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
            </div>
            <p class="text-xs text-emerald-100/70 mt-3">SPK aktif atau sudah selesai dikerjakan.</p>
        </div>

        <!-- 3. Belum Diproses -->
        <div class="bg-gradient-to-br from-amber-500/20 to-amber-600/10 backdrop-blur-md border border-amber-500/30 rounded-2xl p-5 hover:from-amber-500/30 transition group">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs uppercase tracking-wider text-amber-200 font-semibold mb-1">Belum Diproses</p>
                    <p class="text-4xl font-bold text-amber-50">{{ number_format($stats['pending_in_period'] ?? 0) }}</p>
                </div>
                <div class="p-3 bg-amber-500/20 rounded-xl group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6 text-amber-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="text-xs text-amber-100/70 mt-3">Masih berstatus Issued / menunggu driver.</p>
        </div>
    </div>

    <!-- Mini Panel Driver Status -->
    <div class="bg-black/20 border-t border-white/10 px-6 sm:px-8 py-3 flex items-center gap-6">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
            <span class="text-xs text-ink-200 uppercase tracking-wide">Driver On-Trip: <strong class="text-white ml-1">{{ number_format($stats['drivers_on_trip'] ?? 0) }}</strong></span>
        </div>
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-brand-400"></span>
            <span class="text-xs text-ink-200 uppercase tracking-wide">Driver Free: <strong class="text-white ml-1">{{ number_format($stats['drivers_free'] ?? 0) }}</strong></span>
        </div>
    </div>
</section>

{{-- ===== FILTER DASHBOARD ===== --}}
<section class="sticky top-0 z-20 bg-white/80 backdrop-blur-md rounded-2xl border border-ink-200 shadow-sm p-4 mb-6">
    <form method="GET" action="{{ route('driver-hub.web.dashboard') }}" class="flex flex-wrap items-end gap-3">
        <label class="block min-w-[130px]">
            <span class="text-xs font-semibold text-ink-600 mb-1 block">Tgl Awal</span>
            <input type="date" name="start_date" value="{{ $startDateStr ?? $startDate->format('Y-m-d') }}"
                   class="w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"/>
        </label>
        <label class="block min-w-[130px]">
            <span class="text-xs font-semibold text-ink-600 mb-1 block">Tgl Akhir</span>
            <input type="date" name="end_date" value="{{ $endDateStr ?? $endDate->format('Y-m-d') }}"
                   class="w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"/>
        </label>
        <label class="block flex-1 min-w-[150px]">
            <span class="text-xs font-semibold text-ink-600 mb-1 block">Status SPK</span>
            <select name="spk_status" class="w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
                <option value="">Semua Status</option>
                <option value="issued" {{ $spkStatus === 'issued' ? 'selected' : '' }}>Issued</option>
                <option value="accepted" {{ $spkStatus === 'accepted' ? 'selected' : '' }}>Accepted</option>
                <option value="in_progress" {{ $spkStatus === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                <option value="closed" {{ $spkStatus === 'closed' ? 'selected' : '' }}>Closed</option>
                <option value="expired" {{ $spkStatus === 'expired' ? 'selected' : '' }}>Expired</option>
                <option value="cancelled" {{ $spkStatus === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
        </label>
        <label class="block flex-1 min-w-[200px]">
            <span class="text-xs font-semibold text-ink-600 mb-1 block">Filter Driver</span>
            <select name="driver_id" class="w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
                <option value="">Semua Driver</option>
                @foreach ($drivers as $drv)
                    <option value="{{ $drv->id }}" {{ $driverId == $drv->id ? 'selected' : '' }}>
                        {{ $drv->display_name }} {{ $drv->is_on_trip ? '(On-Trip)' : '(Free)' }}
                    </option>
                @endforeach
            </select>
        </label>
        <div class="flex items-center gap-2">
            <button type="submit" class="px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium rounded-lg shadow-sm transition hover:-translate-y-0.5">
                Terapkan Filter
            </button>
            @if(request()->has('date') || request()->has('driver_id') || request()->has('spk_status'))
                <a href="{{ route('driver-hub.web.dashboard') }}" class="px-4 py-2 bg-ink-100 hover:bg-ink-200 text-ink-700 text-sm font-medium rounded-lg transition hover:-translate-y-0.5">
                    Reset
                </a>
            @endif
        </div>
    </form>
</section>

{{-- ===== BBM PENDING ALERTS ===== --}}
@if($pendingBbms->isNotEmpty())
<section class="mb-6 bg-amber-50 border border-amber-200 rounded-2xl p-4 shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
    <div class="absolute top-0 right-0 p-4 opacity-50 group-hover:opacity-100 transition-opacity">
        <span class="relative flex h-3 w-3">
          <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
          <span class="relative inline-flex rounded-full h-3 w-3 bg-amber-500"></span>
        </span>
    </div>
    <div class="flex items-start gap-4">
        <div class="p-2 bg-amber-100 text-amber-600 rounded-lg">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
        </div>
        <div>
            <h3 class="font-bold text-amber-900 text-lg">Alert: Permintaan BBM Menunggu Persetujuan</h3>
            <p class="text-amber-800 text-sm mt-1">Terdapat <strong>{{ $pendingBbms->count() }}</strong> tiket BBM yang membutuhkan konfirmasi Anda agar perjalanan driver dapat dilanjutkan.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach($pendingBbms->take(3) as $bbm)
                    <a href="{{ route('driver-hub.web.trips.show', $bbm->spk->id) }}" class="inline-flex items-center gap-1.5 text-xs bg-white text-amber-700 font-medium px-3 py-1.5 rounded-full border border-amber-300 hover:bg-amber-100 transition">
                        SPK: {{ $bbm->spk->drv_spk_code }}
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @endforeach
                @if($pendingBbms->count() > 3)
                    <span class="inline-flex items-center text-xs text-amber-700 font-medium px-2 py-1.5">+{{ $pendingBbms->count() - 3 }} lainnya</span>
                @endif
            </div>
        </div>
    </div>
</section>
@endif

{{-- ===== PERMOHONAN PEMBATALAN SPK (hanya tampil jika ada pending & user SPV/admin) ===== --}}
@php $dashWebUser = Auth::guard('drvhub_web')->user(); @endphp
@if ($pendingCancels->isNotEmpty())
<section class="bg-white rounded-2xl border border-rose-200 shadow-card overflow-hidden mb-1">
    <div class="bg-rose-50 px-5 py-3 border-b border-rose-200 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-rose-800 font-semibold text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636"/></svg>
            Permohonan Pembatalan SPK
        </div>
        <span class="text-xs font-semibold text-rose-700 bg-rose-100 px-2 py-0.5 rounded-full ring-1 ring-rose-200">
            {{ $pendingCancels->count() }} pending
        </span>
    </div>
    <div class="divide-y divide-ink-100">
        @foreach ($pendingCancels as $pc)
            <div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-mono font-semibold text-ink-900 text-sm">{{ $pc->drv_spk_code }}</span>
                        <span class="text-xs text-ink-500">·</span>
                        <span class="text-xs text-ink-600">{{ $pc->driver?->display_name ?: '—' }}</span>
                    </div>
                    <p class="text-xs text-ink-600 mt-0.5">
                        <span class="font-medium text-ink-700">Alasan:</span> {{ $pc->drv_cancel_reason }}
                    </p>
                    <p class="text-[11px] text-ink-400 mt-0.5">
                        Diajukan oleh <span class="font-mono text-ink-600">{{ $pc->drv_cancel_by }}</span>
                        @if ($pc->drv_cancel_requested_at)
                            · {{ $pc->drv_cancel_requested_at->diffForHumans() }}
                        @endif
                    </p>
                </div>
                @if ($dashWebUser && ($dashWebUser->isSpv() || $dashWebUser->isAdmin()))
                    <div class="flex gap-2 flex-none">
                        <form action="{{ route('driver-hub.web.trips.cancel.approve', $pc->id) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    onclick="return confirm('Setujui pembatalan SPK {{ $pc->drv_spk_code }}?')"
                                    class="inline-flex items-center gap-1 text-xs bg-rose-600 hover:bg-rose-700 text-white px-3 py-1.5 rounded-lg font-medium whitespace-nowrap">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                Setujui
                            </button>
                        </form>
                        <a href="{{ route('driver-hub.web.trips.show', $pc->id) }}"
                           class="inline-flex items-center gap-1 text-xs bg-ink-100 hover:bg-ink-200 text-ink-700 px-3 py-1.5 rounded-lg font-medium whitespace-nowrap">
                            Detail
                        </a>
                    </div>
                @else
                    <a href="{{ route('driver-hub.web.trips.show', $pc->id) }}"
                       class="text-xs text-brand-600 hover:text-brand-700 font-medium whitespace-nowrap">
                        Detail →
                    </a>
                @endif
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- ===== PERMOHONAN UBAH TITIK RUTE (hanya tampil jika ada pending) ===== --}}
@if ($pendingRouteOverrides->isNotEmpty())
<section class="bg-white rounded-2xl border border-indigo-200 shadow-card overflow-hidden mb-1"
         x-data="{ modalOvRejectDash: null }">
    <div class="bg-indigo-50 px-5 py-3 border-b border-indigo-200 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-indigo-800 font-semibold text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            Permohonan Ubah Titik Rute
        </div>
        <span class="text-xs font-semibold text-indigo-700 bg-indigo-100 px-2 py-0.5 rounded-full ring-1 ring-indigo-200">
            {{ $pendingRouteOverrides->count() }} pending
        </span>
    </div>
    <div class="divide-y divide-ink-100">
        @foreach ($pendingRouteOverrides as $pr)
            <div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap mb-0.5">
                        <span class="text-[10px] font-bold text-ink-500 bg-ink-100 px-1.5 py-0.5 rounded uppercase tracking-wide">
                            Point {{ $pr->drv_point_pos }}
                        </span>
                        <span class="text-xs font-semibold text-ink-900">{{ $pr->spk?->drv_spk_code ?? '—' }}</span>
                    </div>
                    <p class="text-xs text-ink-700">
                        Ubah ke: <strong class="text-indigo-800">{{ $pr->newPoint?->drv_name ?? $pr->drv_new_code }}</strong>
                        <span class="text-ink-400 mx-1">·</span>
                        Alasan: {{ Str::limit($pr->drv_reason, 60) }}
                    </p>
                    <p class="text-[10px] text-ink-400 mt-0.5">
                        Oleh <span class="font-mono">{{ $pr->drv_requested_by }}</span>
                        · {{ $pr->drv_requested_at->diffForHumans() }}
                    </p>
                </div>
                @if ($dashWebUser && ($dashWebUser->isSpv() || $dashWebUser->isAdmin()))
                    <div class="flex gap-2 flex-none">
                        <form action="{{ route('driver-hub.web.trips.route-override.approve', [$pr->drv_spk_id, $pr->id]) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    onclick="return confirm('Setujui ubah titik Point {{ $pr->drv_point_pos }} SPK {{ $pr->spk?->drv_spk_code }}?')"
                                    class="inline-flex items-center gap-1 text-xs bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1.5 rounded-lg font-medium whitespace-nowrap">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                Setujui
                            </button>
                        </form>
                        <button @click="modalOvRejectDash = {{ $pr->id }}"
                                class="inline-flex items-center gap-1 text-xs bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-3 py-1.5 rounded-lg font-medium whitespace-nowrap">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            Tolak
                        </button>
                        <a href="{{ route('driver-hub.web.trips.show', $pr->drv_spk_id) }}"
                           class="inline-flex items-center gap-1 text-xs bg-ink-100 hover:bg-ink-200 text-ink-700 px-3 py-1.5 rounded-lg font-medium whitespace-nowrap">
                            Detail
                        </a>
                        {{-- Modal Tolak --}}
                        <div x-show="modalOvRejectDash === {{ $pr->id }}" x-cloak
                             class="fixed inset-0 z-50 flex items-center justify-center bg-ink-900/50 backdrop-blur-sm p-4">
                            <div @click.away="modalOvRejectDash = null" class="bg-white rounded-2xl w-full max-w-md shadow-2xl overflow-hidden" x-transition.scale.origin.bottom>
                                <form action="{{ route('driver-hub.web.trips.route-override.reject', [$pr->drv_spk_id, $pr->id]) }}" method="POST">
                                    @csrf
                                    <div class="px-6 py-4 border-b border-ink-100 flex items-center justify-between">
                                        <h3 class="font-bold text-rose-700 text-sm">Tolak Ubah Titik Point {{ $pr->drv_point_pos }}</h3>
                                        <button type="button" @click="modalOvRejectDash = null" class="text-ink-400 hover:text-ink-600"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                                    </div>
                                    <div class="p-6">
                                        <p class="text-sm text-ink-600 mb-1">SPK: <strong>{{ $pr->spk?->drv_spk_code }}</strong></p>
                                        <p class="text-sm text-ink-600 mb-3">
                                            Ubah ke: <strong class="text-indigo-800">{{ $pr->newPoint?->drv_name ?? $pr->drv_new_code }}</strong>
                                        </p>
                                        <label class="block mb-1 text-sm font-medium text-ink-700">Alasan Penolakan <span class="text-rose-500">*</span></label>
                                        <textarea name="reject_reason" rows="3" required
                                                  class="w-full rounded-lg border border-ink-300 px-3 py-2 text-sm focus:ring-2 focus:ring-rose-500 focus:border-rose-500"
                                                  placeholder="Misal: Depo tujuan sudah tersedia, tidak perlu ubah..."></textarea>
                                    </div>
                                    <div class="px-6 py-4 bg-ink-50 border-t border-ink-100 flex justify-end gap-2">
                                        <button type="button" @click="modalOvRejectDash = null" class="px-4 py-2 text-sm font-medium text-ink-700 bg-white border border-ink-300 rounded-lg hover:bg-ink-50 transition">Batal</button>
                                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-rose-600 rounded-lg hover:bg-rose-700 transition">Tolak Perubahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ route('driver-hub.web.trips.show', $pr->drv_spk_id) }}"
                       class="text-xs text-brand-600 hover:text-brand-700 font-medium whitespace-nowrap">
                        Detail →
                    </a>
                @endif
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- ===== STATUS SPK (CHART) ===== --}}
@php
    $statusChart = [
        ['Selesai',                $stats['closed']       ?? 0, '#10b981', 'Status closed'],
        ['Sedang Berjalan',        $stats['on_trip']      ?? 0, '#6366f1', 'Accepted + In-progress'],
        ['Belum Diproses',         $stats['issued']       ?? 0, '#f59e0b', 'Diterbitkan, menunggu driver'],
        ['Baru Terbit Hari Ini',   $stats['issued_today'] ?? 0, '#f97316', 'drv_spk_date = hari ini'],
    ];
    $statusTotal = array_sum(array_column($statusChart, 1));
@endphp
<section class="bg-white rounded-2xl border border-ink-200 shadow-card p-5 mb-6"
         x-data="statusChart(@js([
            'labels' => array_column($statusChart, 0),
            'data'   => array_column($statusChart, 1),
            'colors' => array_column($statusChart, 2),
            'hints'  => array_column($statusChart, 3),
         ]))">
    <header class="flex items-start justify-between gap-3 flex-wrap mb-4">
        <div>
            <h2 class="font-semibold text-ink-900 flex items-center gap-2">
                <span class="w-7 h-7 rounded-md bg-brand-100 text-brand-700 grid place-content-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                </span>
                Status SPK
            </h2>
            <p class="text-xs text-ink-500 mt-0.5">Snapshot saat ini · total {{ number_format($statusTotal) }} SPK terhitung di chart.</p>
        </div>
    </header>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 relative h-64">
            <canvas x-ref="canvas"></canvas>
            <div x-show="error" x-cloak class="absolute inset-0 grid place-content-center text-center px-4">
                <p class="text-sm text-rose-600 font-medium" x-text="error"></p>
            </div>
        </div>
        <ul class="space-y-2 self-center">
            @foreach ($statusChart as [$lbl, $val, $color, $hint])
                <li class="flex items-center gap-3 px-3 py-2 rounded-lg bg-ink-50/60 border border-ink-100">
                    <span class="w-2.5 h-2.5 rounded-full flex-none" style="background: {{ $color }}"></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-ink-700 truncate">{{ $lbl }}</p>
                        <p class="text-[10px] text-ink-400 truncate">{{ $hint }}</p>
                    </div>
                    <span class="text-lg font-bold text-ink-900 font-mono">{{ number_format($val) }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">

{{-- ===== DRIVER STATUS (UNIFIED) ===== --}}
<section class="flex flex-col h-full" x-data="{ filter: 'all' }">
    <div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden flex-1 flex flex-col">
        <div class="px-5 py-4 border-b border-ink-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-ink-50/30">
            <div>
                <h2 class="font-semibold text-ink-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    Status Kesiapan Driver
                </h2>
                <p class="text-xs text-ink-500 mt-1">Total {{ $drivers->count() }} driver aktif terpantau.</p>
            </div>
            
            <div class="flex bg-ink-100/80 p-1 rounded-lg">
                <button @click="filter = 'all'" :class="filter === 'all' ? 'bg-white text-ink-900 shadow-sm' : 'text-ink-600 hover:text-ink-900'" class="px-3 py-1.5 text-xs font-semibold rounded-md transition-all">Semua</button>
                <button @click="filter = 'on_trip'" :class="filter === 'on_trip' ? 'bg-white text-indigo-700 shadow-sm' : 'text-ink-600 hover:text-indigo-700'" class="px-3 py-1.5 text-xs font-semibold rounded-md transition-all flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span> On Trip ({{ $drivers->where('is_on_trip', true)->count() }})
                </button>
                <button @click="filter = 'free'" :class="filter === 'free' ? 'bg-white text-emerald-700 shadow-sm' : 'text-ink-600 hover:text-emerald-700'" class="px-3 py-1.5 text-xs font-semibold rounded-md transition-all flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Free ({{ $drivers->where('is_on_trip', false)->count() }})
                </button>
            </div>
        </div>

        @if ($drivers->isEmpty())
            <div class="p-8 text-center text-sm text-ink-500">Tidak ada driver aktif.</div>
        @else
            <ul class="divide-y divide-ink-100 max-h-[400px] overflow-y-auto">
                @foreach ($drivers as $drv)
                    @php $spk = $drv->active_spks->first(); @endphp
                    <li class="p-4 hover:bg-ink-50/60 transition group" 
                        x-show="filter === 'all' || (filter === 'on_trip' && {{ $drv->is_on_trip ? 'true' : 'false' }}) || (filter === 'free' && {{ ! $drv->is_on_trip ? 'true' : 'false' }})"
                        x-transition.opacity>
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0 flex items-center gap-3">
                                <span class="flex-none w-10 h-10 rounded-full {{ $drv->is_on_trip ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' }} grid place-content-center text-sm font-bold shadow-sm">
                                    {{ strtoupper(mb_substr($drv->display_name, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink-900 truncate">{{ $drv->display_name }}</p>
                                    @if ($drv->is_on_trip && $spk)
                                        <p class="text-xs text-ink-500 truncate mt-0.5">
                                            <span class="font-mono bg-ink-100 px-1 py-0.5 rounded text-ink-700">{{ $spk->drv_spk_code }}</span> 
                                            <span class="mx-1">·</span> 
                                            {{ $spk->fromLonglat?->drv_name ?: $spk->drv_from_code }} →
                                            {{ $spk->destLonglat?->drv_name ?: $spk->drv_dest_code }}
                                        </p>
                                    @else
                                        <p class="text-xs text-ink-500 truncate mt-0.5">{{ $drv->usr_loginname }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                @if ($drv->is_on_trip)
                                    <span class="text-[10px] uppercase font-bold tracking-wider px-2 py-1 rounded bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200">On Trip</span>
                                    @if ($spk)
                                        <a href="{{ route('driver-hub.web.trips.show', $spk->id) }}" class="flex-none text-xs text-brand-600 hover:text-brand-700 font-medium whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity">Lihat SPK →</a>
                                    @endif
                                @else
                                    <span class="text-[10px] uppercase font-bold tracking-wider px-2 py-1 rounded bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">Free</span>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>

{{-- ===== ACTIVE TRIPS ===== --}}
<section class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden flex flex-col h-full">
    <div class="px-5 py-4 border-b border-ink-200 flex items-center justify-between gap-3">
        <div>
            <h2 class="font-semibold text-ink-900">SPK sedang berjalan</h2>
            <p class="text-xs text-ink-500">Driver yang sudah scan-open di pool & belum tutup trip.</p>
        </div>
        <span class="text-xs px-2 py-1 rounded-full bg-indigo-100 text-indigo-700 font-medium">{{ $activeTrips->count() }} aktif</span>
    </div>
    @if ($activeTrips->isEmpty())
        <div class="p-10 text-center text-sm text-ink-500">Tidak ada SPK sedang berjalan.</div>
    @else
        <ul class="divide-y divide-ink-100">
            @foreach ($activeTrips as $spk)
                <li>
                    <a href="{{ route('driver-hub.web.trips.show', $spk->id) }}" class="flex items-center justify-between gap-3 p-4 hover:bg-ink-50/60 transition group">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 mb-1">
                                <p class="font-mono text-sm font-semibold text-ink-900">{{ $spk->drv_spk_code }}</p>
                                <span class="text-[10px] px-2 py-0.5 rounded border border-ink-200 bg-ink-50 text-ink-600 flex items-center gap-1 font-medium">
                                    <svg class="w-3 h-3 text-brand-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" /></svg>
                                    Posisi: {{ $spk->current_location }}
                                </span>
                            </div>
                            <p class="text-xs text-ink-500 truncate mt-1">
                                <span class="font-medium text-ink-700">{{ $spk->driver?->display_name ?: '—' }}</span> ·
                                {{ $spk->fromLonglat?->drv_name ?: $spk->drv_from_code }} →
                                {{ $spk->destLonglat?->drv_name ?: $spk->drv_dest_code }}
                            </p>
                            @php
                                $lastEvent = $spk->events->first();
                                $hoursDelayed = 0;
                                if ($lastEvent) {
                                    $diff = now()->diffInHours($lastEvent->rec_datecreated);
                                    if ($diff >= 2) $hoursDelayed = $diff;
                                }
                            @endphp
                            @if($hoursDelayed > 0 && !in_array($spk->current_location, ['Pool (Selesai)', 'Menunggu Persiapan']))
                                <p class="text-xs text-rose-600 font-medium mt-1.5 flex items-center gap-1">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    Stuck di lokasi selama {{ $hoursDelayed }} jam
                                </p>
                            @endif
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="flex-none">@include('driver_hub::dispatcher.partials.status-badge', ['status' => $spk->drv_status])</span>
                            <div class="hidden sm:flex text-brand-600 opacity-0 group-hover:opacity-100 transition-opacity items-center bg-brand-50 p-2 rounded-lg">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </div>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>

</div>



{{-- ===== SPK HARI INI DARI RCM ===== --}}
<section>

    <header class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 grid place-content-center flex-none">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </span>
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-ink-900">SPK Hari Ini dari RCM</h2>
                <p class="text-sm text-ink-500 mt-0.5">
                    {{ \Carbon\Carbon::parse($todayFilters['date'])->translatedFormat('l, d F Y') }}
                    · {{ $todayRcmRows->total() }} SPK
                    @if ($todayFilters['window'] !== '')
                        <span class="ml-1 inline-flex items-center text-[11px] px-1.5 py-0.5 rounded bg-brand-100 text-brand-700 font-mono font-semibold">Win {{ $todayFilters['window'] }}</span>
                    @endif
                    @if ($todayFilters['trans_in'])
                        <span class="ml-1 inline-flex items-center text-[11px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 font-medium">Trans In</span>
                    @endif
                </p>
            </div>
        </div>
        <a href="{{ route('driver-hub.web.trips.rcm.browse', ['date' => now()->format('Y-m-d')]) }}"
           class="inline-flex items-center gap-1.5 text-sm px-4 py-2 rounded-lg border border-ink-200 bg-white text-ink-700 hover:bg-ink-50 font-medium self-start sm:self-auto">
            Lihat semua
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>
    </header>

    {{-- Filter SPK Hari Ini --}}
    <form method="GET" action="{{ route('driver-hub.web.dashboard') }}"
          class="mb-4 bg-white rounded-xl border border-ink-200 shadow-soft px-4 py-3 flex flex-wrap items-end gap-3">

        {{-- Pertahankan filter utama dashboard (durasi SPK) --}}
        @foreach (['start', 'end', 'driver_id', 'status'] as $_fk)
            @if (request()->query($_fk))
                <input type="hidden" name="{{ $_fk }}" value="{{ request()->query($_fk) }}">
            @endif
        @endforeach

        {{-- Filter tanggal (rec_datecreated) --}}
        <div class="flex flex-col gap-1 min-w-[10rem]">
            <label class="text-[11px] font-semibold text-ink-500 uppercase tracking-wide">Tanggal</label>
            <input type="date" name="today_date" value="{{ $todayFilters['date'] }}"
                   class="text-sm py-1.5 px-2 rounded-lg border border-ink-200 focus:ring-2 focus:ring-brand-300 focus:border-brand-400">
        </div>

        {{-- Filter area (dropdown dari ms_cabang) --}}
        <div class="flex flex-col gap-1 min-w-[12rem]">
            <label class="text-[11px] font-semibold text-ink-500 uppercase tracking-wide">Area</label>
            <select name="today_area"
                    class="text-sm py-1.5 px-2 rounded-lg border border-ink-200 focus:ring-2 focus:ring-brand-300 focus:border-brand-400 bg-white">
                <option value="">Semua Area</option>
                @foreach ($todayAreas as $area)
                    <option value="{{ $area->cab_code }}" @selected($todayFilters['areacode'] === $area->cab_code)>
                        {{ $area->cab_desc }} ({{ $area->cab_code }})
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Filter Window (01–12) --}}
        <div class="flex flex-col gap-1 min-w-[9rem]">
            <label class="text-[11px] font-semibold text-ink-500 uppercase tracking-wide">Window</label>
            <select name="today_win"
                    class="text-sm py-1.5 px-2 rounded-lg border border-ink-200 focus:ring-2 focus:ring-brand-300 focus:border-brand-400 bg-white font-mono">
                <option value="">Semua Win</option>
                @for ($w = 1; $w <= 12; $w++)
                    @php $wPad = str_pad($w, 2, '0', STR_PAD_LEFT); @endphp
                    <option value="{{ $wPad }}" @selected($todayFilters['window'] === $wPad)>
                        {{ $wPad }}
                    </option>
                @endfor
            </select>
        </div>

        {{-- Toggle Trans In (hanya yang sudah '01' tapi belum '02') --}}
        <div class="flex flex-col gap-1">
            <label class="text-[11px] font-semibold text-ink-500 uppercase tracking-wide">Trans In</label>
            <label class="inline-flex items-center gap-2 text-sm text-ink-700 cursor-pointer py-1.5">
                {{-- hidden input agar "unchecked" mengirim nilai 0 --}}
                <input type="hidden" name="trans_in" value="0">
                <input type="checkbox" name="trans_in" value="1"
                       class="w-4 h-4 rounded border-ink-300 text-brand-600 focus:ring-brand-400"
                       @checked($todayFilters['trans_in'])>
                Hanya Trans In
            </label>
        </div>

        {{-- Tombol --}}
        <div class="flex gap-2 items-end pb-0.5">
            <button type="submit"
                    class="text-sm font-medium px-4 py-1.5 rounded-lg bg-ink-900 hover:bg-ink-800 text-white transition">
                Terapkan
            </button>
            <a href="{{ route('driver-hub.web.dashboard') }}"
               class="text-sm font-medium px-3 py-1.5 rounded-lg bg-ink-100 hover:bg-ink-200 text-ink-700 transition"
               title="Reset filter">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </a>
        </div>

        {{-- Info filter aktif --}}
        @php
            $anyTodayFilter = $todayFilters['date'] !== now()->format('Y-m-d')
                || $todayFilters['areacode'] !== ''
                || !$todayFilters['trans_in'];
        @endphp
        @if ($anyTodayFilter)
            <div class="w-full text-xs text-ink-500 -mt-1">
                Filter aktif:
                @if ($todayFilters['date'] !== now()->format('Y-m-d'))
                    <span class="font-medium text-ink-700">{{ \Carbon\Carbon::parse($todayFilters['date'])->translatedFormat('d M Y') }}</span>
                @endif
                @if ($todayFilters['areacode'] !== '')
                    <span class="font-medium text-ink-700">· Area: {{ $todayFilters['areacode'] }}</span>
                @endif
                @if (!$todayFilters['trans_in'])
                    <span class="font-medium text-ink-700">· Semua status tracking</span>
                @endif
            </div>
        @endif
    </form>

    {{-- Tabel SPK hari ini --}}
    <div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">

        @php
            // PHP hanya hitung label waktu (tidak pakai now() — status ditentukan JS).
            // Window N: (N-1)*2 jam s/d N*2 jam. W1=00:00–02:00, W12=22:00–24:00.
            $winLabel = fn(int $win): string => $win >= 1 && $win <= 12
                ? sprintf('%02d:00–%s', ($win - 1) * 2, $win === 12 ? '24:00' : sprintf('%02d:00', $win * 2))
                : '—';
        @endphp

        @if ($todayRcmRows->isEmpty())
            <div class="p-12 text-center">
                <div class="mx-auto w-14 h-14 rounded-full bg-ink-100 grid place-content-center mb-3">
                    <svg class="w-7 h-7 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
                <p class="text-sm text-ink-600 font-medium">Belum ada SPK dari RCM untuk hari ini</p>
                <p class="text-xs text-ink-500 mt-1">SPK akan muncul di sini setelah dibuat di sistem RCM.</p>
            </div>
        @else
            {{-- Desktop table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-ink-50 text-ink-600 text-left text-xs uppercase tracking-wide">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Tanggal</th>
                            <th class="px-5 py-3 font-semibold">No. SPK</th>
                            <th class="px-5 py-3 font-semibold">Client (CO)</th>
                            <th class="px-4 py-3 font-semibold text-center">Window</th>
                            <th class="px-5 py-3 font-semibold">Driver</th>
                            <th class="px-5 py-3 font-semibold">Pabrik Tujuan</th>
                            <th class="px-5 py-3 font-semibold">Area</th>
                            <th class="px-5 py-3 font-semibold text-right">Status CO Tracking</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($todayRcmRows as $r)
                            @php
                                $isImported = isset($todayImported[$r->kporderdn_spk]);
                                $drvId      = trim((string) ($r->kporderdn_Driver_code ?? ''));
                                $win        = (int) ($r->kporderdn_win ?? 0);
                            @endphp
                            {{-- data-win & data-imported dibaca JS untuk hitung status realtime --}}
                            <tr class="border-t border-ink-100 hover:bg-ink-50/60 transition"
                                data-spk-row
                                data-win="{{ $win }}"
                                data-imported="{{ $isImported ? '1' : '0' }}">
                                <td class="px-5 py-3 text-xs text-ink-700 whitespace-nowrap">
                                    {{ \Illuminate\Support\Carbon::parse($r->kporderdn_codate)->format('d M Y') }}
                                    <div class="text-ink-500">{{ \Illuminate\Support\Carbon::parse($r->kporderdn_codate)->format('H:i') }}</div>
                                </td>
                                <td class="px-5 py-3 font-mono font-semibold text-ink-900">{{ $r->kporderdn_spk }}</td>
                                <td class="px-5 py-3 text-ink-700">{{ $r->kporderdn_cocode ?: '—' }}</td>
                                <td class="px-4 py-3 text-center">
                                    @if ($win >= 1)
                                        {{-- Warna badge diupdate JS --}}
                                        <span data-win-badge
                                              class="inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold ring-1 bg-ink-100 text-ink-500 ring-ink-200">{{ $win }}</span>
                                        <div class="text-[10px] text-ink-500 mt-0.5 tabular-nums">{{ $winLabel($win) }}</div>
                                    @else
                                        <span class="text-ink-400 text-xs">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($drvId === '')
                                        <span class="text-ink-400">—</span>
                                    @else
                                        <div class="font-medium text-ink-900 leading-tight">{{ $todayDriverNames[$drvId] ?? $drvId }}</div>
                                        @if (!empty($todayDriverNames[$drvId]) && $todayDriverNames[$drvId] !== $drvId)
                                            <div class="text-[10px] text-ink-400 font-mono">{{ $drvId }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-ink-700 font-mono">{{ $r->kporderdn_fromcode ?: '—' }}</td>
                                <td class="px-5 py-3 text-xs text-ink-700">{{ $r->rec_areacode ?: '—' }}</td>
                                <td class="px-5 py-3 text-right">
                                    @if ($isImported)
                                        <span class="inline-flex items-center gap-1 text-xs bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-full font-medium ring-1 ring-inset ring-emerald-200">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            Sudah Diimpor
                                        </span>
                                    @else
                                        <div class="flex flex-col items-end gap-1.5">
                                            {{-- Badge status diisi JS --}}
                                            <span data-status-badge class="inline-flex items-center gap-1 text-xs bg-ink-100 text-ink-400 px-2.5 py-1 rounded-full font-medium ring-1 ring-inset ring-ink-200">…</span>
                                            <a data-import-btn
                                               href="{{ route('driver-hub.web.trips.rcm.import.form', $r->kporderdn_spk) }}"
                                               class="inline-flex items-center gap-1 text-xs bg-brand-600 hover:bg-brand-700 text-white px-3 py-1.5 rounded-lg font-medium whitespace-nowrap">
                                                Import
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                            </a>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile cards --}}
            <ul class="md:hidden divide-y divide-ink-100">
                @foreach ($todayRcmRows as $r)
                    @php
                        $isImported = isset($todayImported[$r->kporderdn_spk]);
                        $drvId      = trim((string) ($r->kporderdn_Driver_code ?? ''));
                        $win        = (int) ($r->kporderdn_win ?? 0);
                    @endphp
                    <li class="p-4 transition"
                        data-spk-row
                        data-win="{{ $win }}"
                        data-imported="{{ $isImported ? '1' : '0' }}">
                        <div class="flex items-start justify-between gap-3 mb-2">
                            <div class="min-w-0">
                                <p class="font-mono font-semibold text-ink-900">{{ $r->kporderdn_spk }}</p>
                                <p class="text-xs text-ink-500 mt-0.5">{{ \Illuminate\Support\Carbon::parse($r->kporderdn_codate)->format('d M Y H:i') }}</p>
                            </div>
                            @if ($isImported)
                                <span class="inline-flex items-center gap-1 text-[11px] bg-emerald-100 text-emerald-700 px-2 py-1 rounded-full font-medium ring-1 ring-inset ring-emerald-200 flex-none">✓ Diimpor</span>
                            @else
                                {{-- Badge status kanan atas diisi JS --}}
                                <span data-status-badge class="inline-flex items-center text-[11px] bg-ink-100 text-ink-400 px-2 py-1 rounded-full font-medium ring-1 ring-inset ring-ink-200 flex-none">…</span>
                            @endif
                        </div>
                        <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-xs text-ink-700 mb-2">
                            <div><span class="text-ink-500">Client:</span> {{ $r->kporderdn_cocode ?: '—' }}</div>
                            <div>
                                <span class="text-ink-500">Window:</span>
                                @if ($win >= 1)
                                    <span data-win-badge class="font-semibold text-brand-700">W{{ $win }}</span>
                                    <span class="text-ink-400 tabular-nums">{{ $winLabel($win) }}</span>
                                @else
                                    <span class="text-ink-400">—</span>
                                @endif
                            </div>
                            <div><span class="text-ink-500">Driver:</span> {{ $todayDriverNames[$drvId] ?? ($drvId ?: '—') }}</div>
                            <div><span class="text-ink-500">Pabrik:</span> <span class="font-mono">{{ $r->kporderdn_fromcode ?: '—' }}</span></div>
                            <div><span class="text-ink-500">Area:</span> {{ $r->rec_areacode ?: '—' }}</div>
                        </div>
                        @if (!$isImported)
                            <a data-import-btn
                               href="{{ route('driver-hub.web.trips.rcm.import.form', $r->kporderdn_spk) }}"
                               class="inline-flex items-center gap-1 text-xs bg-brand-600 hover:bg-brand-700 text-white px-3 py-1.5 rounded-lg font-medium">
                                Import SPK ini →
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- Pagination --}}
        @if ($todayRcmRows->hasPages())
            <div class="px-4 py-3 border-t border-ink-100 flex items-center justify-between gap-2 text-sm">
                <span class="text-xs text-ink-500">
                    {{ $todayRcmRows->firstItem() }}–{{ $todayRcmRows->lastItem() }}
                    dari {{ $todayRcmRows->total() }} SPK
                </span>
                {{ $todayRcmRows->links() }}
            </div>
        @endif
    </div>

</section>

<script>
(function () {
    // Konfigurasi tampilan per status.
    // Status dihitung dari jam browser (timezone user), bukan server.
    const CFG = {
        overdue: {
            rowBg:       'bg-rose-50/40',
            winCls:      'inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold ring-1 bg-rose-100 text-rose-700 ring-rose-200',
            winMobileCls: 'font-semibold text-rose-700',
            badgeCls:    'inline-flex items-center gap-1 text-xs bg-rose-100 text-rose-700 px-2.5 py-1 rounded-full font-semibold ring-1 ring-inset ring-rose-200',
            badgeHtml:   '<svg class="w-3 h-3 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>Melebihi Batas',
            badgeMobileHtml: '⚠ Terlambat',
            badgeMobileCls:  'inline-flex items-center text-[11px] bg-rose-100 text-rose-700 px-2 py-1 rounded-full font-semibold ring-1 ring-inset ring-rose-200 flex-none',
            btnCls:      'inline-flex items-center gap-1 text-xs bg-rose-600 hover:bg-rose-700 text-white px-3 py-1.5 rounded-lg font-medium whitespace-nowrap',
            btnMobileCls:'inline-flex items-center gap-1 text-xs bg-rose-600 hover:bg-rose-700 text-white px-3 py-1.5 rounded-lg font-medium',
        },
        in_window: {
            rowBg:       '',
            winCls:      'inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold ring-1 bg-amber-100 text-amber-700 ring-amber-200',
            winMobileCls: 'font-semibold text-amber-700',
            badgeCls:    'inline-flex items-center gap-1 text-xs bg-amber-100 text-amber-700 px-2.5 py-1 rounded-full font-medium ring-1 ring-inset ring-amber-200',
            badgeHtml:   '<svg class="w-3 h-3 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2"/></svg>Dalam Window',
            badgeMobileHtml: '⏱ Dalam Window',
            badgeMobileCls:  'inline-flex items-center text-[11px] bg-amber-100 text-amber-700 px-2 py-1 rounded-full font-medium ring-1 ring-inset ring-amber-200 flex-none',
            btnCls:      'inline-flex items-center gap-1 text-xs bg-brand-600 hover:bg-brand-700 text-white px-3 py-1.5 rounded-lg font-medium whitespace-nowrap',
            btnMobileCls:'inline-flex items-center gap-1 text-xs bg-brand-600 hover:bg-brand-700 text-white px-3 py-1.5 rounded-lg font-medium',
        },
        pending: {
            rowBg:       '',
            winCls:      'inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold ring-1 bg-brand-100 text-brand-700 ring-brand-200',
            winMobileCls: 'font-semibold text-brand-700',
            badgeCls:    'inline-flex items-center gap-1 text-xs bg-slate-100 text-slate-600 px-2.5 py-1 rounded-full font-medium ring-1 ring-inset ring-slate-200',
            badgeHtml:   '<svg class="w-3 h-3 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01"/></svg>Belum Waktunya',
            badgeMobileHtml: 'Belum Waktunya',
            badgeMobileCls:  'inline-flex items-center text-[11px] bg-slate-100 text-slate-600 px-2 py-1 rounded-full font-medium ring-1 ring-inset ring-slate-200 flex-none',
            btnCls:      'inline-flex items-center gap-1 text-xs bg-brand-600 hover:bg-brand-700 text-white px-3 py-1.5 rounded-lg font-medium whitespace-nowrap',
            btnMobileCls:'inline-flex items-center gap-1 text-xs bg-brand-600 hover:bg-brand-700 text-white px-3 py-1.5 rounded-lg font-medium',
        },
    };

    function isMobile(row) {
        // <li> = mobile card, <tr> = desktop table row
        return row.tagName === 'LI';
    }

    function tick() {
        const now  = new Date();
        const nowH = now.getHours() + now.getMinutes() / 60;

        document.querySelectorAll('[data-spk-row]').forEach(function (row) {
            const win      = parseInt(row.dataset.win || '0', 10);
            const imported = row.dataset.imported === '1';

            // SPK sudah diimport atau tidak ada window → skip (badge static dari Blade)
            if (imported || win < 1 || win > 12) return;

            const startH = (win - 1) * 2;
            const endH   = win * 2;

            let key;
            if      (nowH > endH)    key = 'overdue';
            else if (nowH >= startH) key = 'in_window';
            else                     key = 'pending';

            const cfg    = CFG[key];
            const mobile = isMobile(row);

            // Row background (hanya desktop — li tidak pakai bg class yg sama)
            if (!mobile) {
                row.classList.remove('bg-rose-50/40', 'hover:bg-ink-50/60');
                row.classList.add(key === 'overdue' ? 'bg-rose-50/40' : 'hover:bg-ink-50/60');
            } else {
                row.classList.toggle('bg-rose-50/40', key === 'overdue');
            }

            // Win badge (angka / "W3")
            const winBadge = row.querySelector('[data-win-badge]');
            if (winBadge) {
                winBadge.className = mobile ? cfg.winMobileCls : cfg.winCls;
            }

            // Status badge
            const badge = row.querySelector('[data-status-badge]');
            if (badge) {
                badge.className = mobile ? cfg.badgeMobileCls : cfg.badgeCls;
                badge.innerHTML = mobile ? cfg.badgeMobileHtml : cfg.badgeHtml;
            }

            // Import button
            const btn = row.querySelector('[data-import-btn]');
            if (btn) {
                // Pertahankan href dan child SVG; hanya ganti class
                const href = btn.getAttribute('href');
                const html = btn.innerHTML;
                btn.className = mobile ? cfg.btnMobileCls : cfg.btnCls;
                btn.setAttribute('href', href);
                btn.innerHTML = html;
            }
        });
    }

    // Jalankan langsung saat DOM siap (pakai waktu browser = timezone benar)
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', tick);
    } else {
        tick();
    }

    // Update tiap menit agar status berubah otomatis saat window expire
    setInterval(tick, 60_000);
})();
</script>

@endsection
