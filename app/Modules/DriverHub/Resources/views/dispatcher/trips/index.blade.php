@extends('driver_hub::dispatcher.layout')
@section('title', 'Daftar SPK')
@section('page_title', 'Daftar SPK')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Daftar SPK</span>
@endsection

@section('page_actions')
    <a href="{{ route('driver-hub.web.trips.rcm.browse') }}"
       class="inline-flex items-center gap-1.5 text-sm bg-gradient-to-br from-brand-500 to-brand-600 hover:from-brand-600 hover:to-brand-700 text-white px-4 py-2 rounded-lg font-medium shadow-brand transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
        Import SPK RCM
    </a>
@endsection

@section('content')
@php
    $statusLabels = [
        'issued'      => 'Diterbitkan',
        'accepted'    => 'Diterima',
        'in_progress' => 'Berjalan',
        'closed'      => 'Selesai',
        'expired'     => 'Kedaluwarsa',
        'cancelled'   => 'Dibatalkan',
    ];
    $rowBg = [
        'issued'      => '',
        'accepted'    => 'bg-blue-50/40',
        'in_progress' => 'bg-amber-50/50',
        'closed'      => 'bg-emerald-50/40',
        'expired'     => 'bg-rose-50/30',
        'cancelled'   => 'bg-ink-50',
    ];
    $hasFilter = $status || $areaCode || $driverId || $dateFrom || $dateTo || $q;
@endphp
<div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
    {{-- Filter bar --}}
    <form method="GET" class="p-4 sm:p-5 border-b border-ink-200 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-stretch">
            <div class="relative sm:col-span-2 lg:col-span-4">
                <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
                <input type="text" name="q" value="{{ $q }}" placeholder="Kode SPK, DN, atau nama driver…" class="w-full text-sm pl-9 pr-3 py-2">
            </div>

            <select name="status" class="text-sm lg:col-span-2 py-2">
                <option value="">Semua status</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s }}" @selected($status === $s)>{{ $statusLabels[$s] ?? $s }}</option>
                @endforeach
            </select>

            @include('driver_hub::dispatcher.partials.driver-combobox', [
                'drivers'          => $drivers,
                'selectedDriverId' => $driverId,
                'wrapperClass'     => 'lg:col-span-3',
            ])

            <select name="area_code" class="text-sm lg:col-span-2 py-2">
                <option value="">Semua area</option>
                @foreach ($areas as $a)
                    <option value="{{ $a->rec_areacode }}" @selected($areaCode === $a->rec_areacode)>{{ $a->rec_areacode }} — {{ $a->rec_comcode }}</option>
                @endforeach
            </select>

            <button type="submit" class="bg-ink-900 hover:bg-ink-800 text-white px-4 py-2 rounded-lg text-sm font-medium lg:col-span-1">Cari</button>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2">
                <label class="text-xs text-ink-500 whitespace-nowrap">Dari</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="text-sm py-1.5 px-3 rounded-lg border border-ink-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-100 outline-none">
            </div>
            <div class="flex items-center gap-2">
                <label class="text-xs text-ink-500 whitespace-nowrap">Sampai</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="text-sm py-1.5 px-3 rounded-lg border border-ink-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-100 outline-none">
            </div>
            @if ($hasFilter)
                <a href="{{ route('driver-hub.web.trips.index') }}" class="inline-flex items-center gap-1 border border-rose-200 text-rose-600 hover:bg-rose-50 px-3 py-1.5 rounded-lg text-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    Reset filter
                </a>
            @endif
        </div>
    </form>

    @if ($hasFilter)
        <div class="px-5 py-2 bg-brand-50 border-b border-brand-100 flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/></svg>
            <span class="text-xs text-brand-700 font-medium">{{ number_format($spks->total()) }} SPK ditemukan</span>
        </div>
    @endif

    @if ($spks->isEmpty())
        <div class="p-12 sm:p-16 text-center">
            <div class="mx-auto w-14 h-14 rounded-full bg-ink-100 grid place-content-center mb-3">
                <svg class="w-7 h-7 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/></svg>
            </div>
            <p class="text-sm text-ink-600 font-medium">Belum ada SPK yang cocok</p>
            <p class="text-xs text-ink-500 mt-1">Coba ubah filter atau import SPK baru dari RCM.</p>
        </div>
    @else
        {{-- Desktop table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-ink-50 text-ink-600 text-left text-xs uppercase tracking-wide">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Kode SPK</th>
                        <th class="px-3 py-3 font-semibold text-center">Win</th>
                        <th class="px-5 py-3 font-semibold">Driver / Area</th>
                        <th class="px-5 py-3 font-semibold">Asal → Tujuan</th>
                        <th class="px-5 py-3 font-semibold">Tanggal</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($spks as $spk)
                    <tr class="border-t border-ink-100 hover:brightness-95 transition {{ $rowBg[$spk->drv_status] ?? '' }}">
                        <td class="px-5 py-3 align-top">
                            <p class="font-mono font-semibold text-ink-900">{{ $spk->drv_spk_code }}</p>
                            @if ($spk->drv_tr_dn_finalcode)
                                <p class="text-xs text-ink-500 mt-0.5">DN <span class="font-mono">{{ $spk->drv_tr_dn_finalcode }}</span></p>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-center align-top">
                            @if ($spk->drv_win)
                                <span class="inline-flex items-center justify-center w-9 h-6 rounded font-mono font-bold text-xs bg-brand-100 text-brand-700 ring-1 ring-brand-200">{{ $spk->drv_win }}</span>
                            @else
                                <span class="text-ink-300">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 align-top">
                            <p class="text-ink-900">{{ $spk->driver?->display_name ?: '—' }}</p>
                            <p class="text-xs text-ink-500">{{ $spk->rec_areacode }} — {{ $spk->rec_comcode }}</p>
                        </td>
                        <td class="px-5 py-3 align-top">
                            <p class="text-xs flex items-center gap-1.5 text-ink-700">
                                <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                {{ $spk->fromLonglat?->drv_name ?: $spk->drv_from_code }}
                            </p>
                            <p class="text-xs flex items-center gap-1.5 mt-1 text-ink-700">
                                <span class="inline-block w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                {{ $spk->destLonglat?->drv_name ?: $spk->drv_dest_code }}
                            </p>
                        </td>
                        <td class="px-5 py-3 text-ink-600 whitespace-nowrap align-top">
                            {{ $spk->rec_datecreated?->format('d M Y') }}
                            <div class="text-xs text-ink-500">{{ $spk->rec_datecreated?->format('H:i') }}</div>
                        </td>
                        <td class="px-5 py-3 align-top">
                            @include('driver_hub::dispatcher.partials.status-badge', ['status' => $spk->drv_status])
                            @if ($spk->drv_cancel_status === \App\Modules\DriverHub\Models\Spk::CANCEL_PENDING)
                                <span class="mt-1 inline-flex items-center gap-1 text-[10px] bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full font-medium ring-1 ring-inset ring-amber-200">
                                    <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01"/></svg>
                                    Batal Pending
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right align-top">
                            <a href="{{ route('driver-hub.web.trips.show', $spk->id) }}" class="text-brand-600 hover:text-brand-700 font-medium whitespace-nowrap">Detail →</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile cards --}}
        <ul class="md:hidden divide-y divide-ink-100">
            @foreach ($spks as $spk)
                <li>
                    <a href="{{ route('driver-hub.web.trips.show', $spk->id) }}" class="block p-4 hover:bg-ink-50/70 transition">
                        <div class="flex items-start justify-between gap-3 mb-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <p class="font-mono font-semibold text-ink-900">{{ $spk->drv_spk_code }}</p>
                                    @if ($spk->drv_win)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-brand-100 text-brand-700 ring-1 ring-brand-200 font-mono">W{{ $spk->drv_win }}</span>
                                    @endif
                                </div>
                                @if ($spk->drv_tr_dn_finalcode)
                                    <p class="text-[11px] text-ink-500 mt-0.5">DN <span class="font-mono">{{ $spk->drv_tr_dn_finalcode }}</span></p>
                                @endif
                            </div>
                            <div class="flex flex-col items-end gap-1">
                                @include('driver_hub::dispatcher.partials.status-badge', ['status' => $spk->drv_status])
                                @if ($spk->drv_cancel_status === \App\Modules\DriverHub\Models\Spk::CANCEL_PENDING)
                                    <span class="inline-flex items-center gap-1 text-[10px] bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full font-medium ring-1 ring-inset ring-amber-200">
                                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01"/></svg>
                                        Batal Pending
                                    </span>
                                @endif
                            </div>
                        </div>
                        <p class="text-sm text-ink-800">{{ $spk->driver?->display_name ?: '—' }} <span class="text-ink-400">·</span> <span class="text-xs text-ink-500">{{ $spk->rec_areacode }}</span></p>
                        <div class="mt-2 text-xs text-ink-700 space-y-0.5">
                            <p class="flex items-center gap-1.5"><span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500"></span>{{ $spk->fromLonglat?->drv_name ?: $spk->drv_from_code }}</p>
                            <p class="flex items-center gap-1.5"><span class="inline-block w-1.5 h-1.5 rounded-full bg-rose-500"></span>{{ $spk->destLonglat?->drv_name ?: $spk->drv_dest_code }}</p>
                        </div>
                        <p class="mt-2 text-[11px] text-ink-500">{{ $spk->rec_datecreated?->format('d M Y H:i') }}</p>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="p-4 border-t border-ink-100">{{ $spks->links() }}</div>
    @endif
</div>
@endsection
