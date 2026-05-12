@extends('driver_hub::dispatcher.layout')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard Operasional')
@section('breadcrumb')<span class="text-ink-700">Dashboard</span>@endsection

@section('page_actions')
    <a href="{{ route('driver-hub.web.trips.index') }}"
       class="hidden sm:inline-flex text-sm text-ink-700 hover:text-ink-900 px-3 py-2 rounded-lg border border-ink-200 hover:bg-ink-50 transition">
        Lihat semua SPK
    </a>
    <a href="{{ route('driver-hub.web.trips.single.create') }}"
       class="inline-flex items-center gap-1.5 text-sm bg-gradient-to-br from-brand-500 to-brand-600 hover:from-brand-600 hover:to-brand-700 text-white px-4 py-2 rounded-lg font-medium shadow-brand transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        <span class="hidden sm:inline">Buat Single Trip</span><span class="sm:hidden">Buat SPK</span>
    </a>
@endsection

@section('content')

{{-- ===== HERO BANNER ===== --}}
<section class="mb-6 rounded-2xl bg-gradient-to-br from-ink-900 via-ink-800 to-brand-700 text-white p-6 sm:p-8 shadow-pop relative overflow-hidden">
    <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-brand-500/20 blur-3xl"></div>
    <div class="absolute -right-8 bottom-0 w-40 h-40 rounded-full bg-white/5 blur-2xl"></div>
    <div class="relative">
        <p class="text-xs uppercase tracking-widest text-brand-200 font-semibold">Selamat datang</p>
        <h2 class="mt-1 text-2xl sm:text-3xl font-bold">Pantau & terbitkan SPK dengan cepat.</h2>
        <p class="mt-2 text-ink-300 text-sm max-w-2xl">Dashboard ini menampilkan ringkasan operasional Driver_Hub: SPK aktif, master driver/truck, dan SPK terbaru. Klik "Buat Single Trip" untuk menerbitkan SPK baru.</p>
    </div>
</section>

{{-- ===== STATUS SPK ===== --}}
@php
    $cards = [
        ['Issued',      $stats['issued'],      'amber',   'Menunggu driver',     'M9 12l2 2 4-4M12 2l3 3-3 3-3-3 3-3z'],
        ['Accepted',    $stats['accepted'],    'blue',    'Driver siap berangkat', 'M5 13l4 4L19 7'],
        ['In Progress', $stats['in_progress'], 'indigo',  'Sedang berjalan',     'M13 10V3L4 14h7v7l9-11h-7z'],
        ['Closed',      $stats['closed'],      'emerald', 'Selesai',             'M9 12l2 2 4-4M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];
@endphp
<section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
    @foreach ($cards as [$label, $val, $color, $hint, $iconPath])
        <div class="stat-card relative overflow-hidden">
            <div class="flex items-start justify-between mb-3">
                <span class="w-10 h-10 rounded-xl bg-{{ $color }}-100 text-{{ $color }}-700 grid place-content-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/></svg>
                </span>
                <span class="badge badge-{{ strtolower(str_replace(' ', '_', $label)) }}">{{ $label }}</span>
            </div>
            <p class="text-3xl font-bold text-ink-900">{{ $val }}</p>
            <p class="text-xs text-ink-500 mt-1">{{ $hint }}</p>
        </div>
    @endforeach
</section>

{{-- ===== MASTER STATS ===== --}}
@php
    $masters = [
        ['Driver aktif',   $stats['drivers'],  'role active',         'sky',     'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
        ['Driver pending', $stats['pending'],  'menunggu verifikasi', 'amber',   'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['Truck aktif',    $stats['trucks'],   'siap pakai',          'violet',  'M3 13l2-7h13l2 7M5 13h14l1 7H4l1-7zM7 17h.01M17 17h.01'],
        ['Branch aktif',   $stats['branches'], 'cabang operasi',      'rose',    'M3 7l9-4 9 4M4 10v9a1 1 0 001 1h14a1 1 0 001-1v-9M9 22V12h6v10'],
    ];
@endphp
<section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
    @foreach ($masters as [$label, $val, $hint, $color, $iconPath])
        <div class="stat-card flex items-center gap-4">
            <span class="w-12 h-12 rounded-xl bg-{{ $color }}-100 text-{{ $color }}-700 grid place-content-center flex-none">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/></svg>
            </span>
            <div class="min-w-0">
                <p class="text-xs uppercase tracking-wide text-ink-500">{{ $label }}</p>
                <p class="text-2xl font-bold text-ink-900 leading-tight">{{ $val }}</p>
                <p class="text-[11px] text-ink-500">{{ $hint }}</p>
            </div>
        </div>
    @endforeach
</section>

{{-- ===== RECENT SPK ===== --}}
<section class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
    <div class="px-5 py-4 border-b border-ink-200 flex items-center justify-between gap-3">
        <div>
            <h2 class="font-semibold text-ink-900">SPK terbaru</h2>
            <p class="text-xs text-ink-500">8 SPK terakhir berdasarkan waktu terbit.</p>
        </div>
        <a href="{{ route('driver-hub.web.trips.index') }}" class="text-sm text-brand-600 hover:text-brand-700 font-medium whitespace-nowrap">
            Lihat semua →
        </a>
    </div>

    @if ($recent->isEmpty())
        <div class="p-12 text-center">
            <div class="mx-auto w-14 h-14 rounded-full bg-ink-100 grid place-content-center mb-3">
                <svg class="w-7 h-7 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/></svg>
            </div>
            <p class="text-sm text-ink-500">Belum ada SPK.</p>
            <a href="{{ route('driver-hub.web.trips.single.create') }}" class="text-sm text-brand-600 hover:underline mt-2 inline-block">Buat SPK pertama →</a>
        </div>
    @else
        {{-- Desktop table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-ink-50 text-ink-600 text-left">
                    <tr>
                        <th class="px-5 py-3 font-medium">Kode SPK</th>
                        <th class="px-5 py-3 font-medium">Pool</th>
                        <th class="px-5 py-3 font-medium">Driver Saran</th>
                        <th class="px-5 py-3 font-medium">Diterbitkan</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recent as $wo)
                        <tr class="border-t border-ink-100 hover:bg-ink-50/50 transition">
                            <td class="px-5 py-3">
                                <p class="font-mono text-ink-900 font-semibold">{{ $wo->code }}</p>
                                <p class="text-xs text-ink-500">DO: <span class="font-mono">{{ $wo->delivery?->code }}</span></p>
                            </td>
                            <td class="px-5 py-3">{{ $wo->pool?->name ?: '—' }}</td>
                            <td class="px-5 py-3">{{ $wo->suggestedDriver?->full_name ?: '—' }}</td>
                            <td class="px-5 py-3 text-ink-600">{{ $wo->issued_at?->format('d M H:i') }}</td>
                            <td class="px-5 py-3"><span class="badge badge-{{ $wo->status }}">{{ $wo->status }}</span></td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('driver-hub.web.trips.show', $wo->id) }}"
                                   class="text-brand-600 hover:text-brand-700 font-medium">Detail →</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{-- Mobile cards --}}
        <ul class="md:hidden divide-y divide-ink-100">
            @foreach ($recent as $wo)
                <li>
                    <a href="{{ route('driver-hub.web.trips.show', $wo->id) }}" class="block p-4 hover:bg-ink-50/60 transition">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-mono font-semibold text-ink-900">{{ $wo->code }}</p>
                                <p class="text-xs text-ink-500 truncate">{{ $wo->pool?->name ?: '—' }} · {{ $wo->suggestedDriver?->full_name ?: 'Driver tidak diset' }}</p>
                            </div>
                            <span class="badge badge-{{ $wo->status }}">{{ $wo->status }}</span>
                        </div>
                        <p class="mt-2 text-[11px] text-ink-500">Diterbitkan {{ $wo->issued_at?->format('d M Y H:i') }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
