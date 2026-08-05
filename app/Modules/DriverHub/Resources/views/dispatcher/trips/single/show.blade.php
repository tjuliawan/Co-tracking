@extends('driver_hub::dispatcher.layout')
@section('title', 'SPK ' . $spk->drv_spk_code)
@section('page_title', 'SPK ' . $spk->drv_spk_code)
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span>
    <a href="{{ route('driver-hub.web.trips.index') }}" class="hover:text-ink-900">SPK</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700 font-mono">{{ $spk->drv_spk_code }}</span>
@endsection

@section('page_actions')
    <form method="POST" action="{{ route('driver-hub.web.trips.rcm.refresh', $spk->id) }}"
          onsubmit="return confirm('Tarik ulang data terbaru dari sistem RCM?\n\nStatus, KM, BBM aktual, dan event lokal tidak akan diubah.');">
        @csrf
        <button type="submit"
                class="inline-flex items-center gap-1.5 text-sm px-3 py-2 rounded-lg border border-brand-200 bg-brand-50 text-brand-700 hover:bg-brand-100 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582a8 8 0 1115.356 2M20 20v-5h-.581a8 8 0 01-15.357-2"/></svg>
            <span class="hidden sm:inline">Sinkron dari RCM</span><span class="sm:hidden">Sinkron</span>
        </button>
    </form>
@endsection

@section('content')

{{-- ===== HERO HEADER ===== --}}
<section class="mb-5 rounded-2xl bg-gradient-to-br from-ink-900 via-ink-800 to-brand-700 text-white p-5 sm:p-6 shadow-pop relative overflow-hidden">
    <div class="absolute -right-10 -top-10 w-48 h-48 rounded-full bg-brand-500/20 blur-3xl"></div>
    <div class="relative grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
        <div class="sm:col-span-2">
            <p class="text-xs uppercase tracking-widest text-brand-200 font-semibold">Kode SPK</p>
            <h2 class="mt-1 text-2xl sm:text-3xl font-bold font-mono break-all">{{ $spk->drv_spk_code }}</h2>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                @include('driver_hub::dispatcher.partials.status-badge', ['status' => $spk->drv_status])
                @include('driver_hub::dispatcher.partials.close-type-badge', ['spk' => $spk, 'variant' => 'dark'])
                @if ($spk->drv_tr_dn_finalcode)
                    <span class="inline-flex items-center gap-1.5 text-xs px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-100 ring-1 ring-inset ring-emerald-400/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        DN <span class="font-mono">{{ $spk->drv_tr_dn_finalcode }}</span>
                    </span>
                @else
                    <span class="inline-flex items-center text-xs px-2.5 py-0.5 rounded-full bg-white/10 text-ink-200 ring-1 ring-inset ring-white/20">DN belum terbit</span>
                @endif
            </div>
            @if ($spk->drv_note)
                <p class="mt-3 text-sm text-ink-200 leading-relaxed">{{ $spk->drv_note }}</p>
            @endif
        </div>
        <div class="sm:text-right text-sm text-ink-200 space-y-1">
            <p><span class="text-ink-400">Tanggal:</span> {{ $spk->rec_datecreated?->wib()->format('d M Y H:i') ?: '—' }}</p>
            <p><span class="text-ink-400">Area:</span> {{ $spk->rec_areacode }} <span class="text-ink-500">·</span> {{ $spk->rec_comcode }}</p>
            <p><span class="text-ink-400">Driver:</span> {{ $spk->driver?->display_name ?: '—' }}</p>
            <p><span class="text-ink-400">Kendaraan:</span> <span class="font-mono">{{ $spk->drv_vehicle_code ?: '—' }}</span></p>
        </div>
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 lg:gap-6">

    {{-- ============ MAIN COLUMN ============ --}}
    <div class="lg:col-span-2 space-y-5 lg:space-y-6 min-w-0">

        {{-- INFO GRID --}}
        <section class="bg-white rounded-2xl border border-ink-200 shadow-card">
            <header class="px-5 sm:px-6 py-4 border-b border-ink-200 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-brand-100 text-brand-700 grid place-content-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <h2 class="font-semibold">Informasi SPK</h2>
                </div>
                
                {{-- Wajib BBM Toggle --}}
                <div class="flex items-center gap-3" x-data="wajibBbmToggle({{ $spk->drv_wajib_bbm ? 'true' : 'false' }})">
                    <label class="text-xs font-semibold text-ink-600 cursor-pointer select-none" @click="toggle" :class="isWajib ? 'text-emerald-600' : 'text-ink-500'">Wajib BBM</label>
                    <button type="button" 
                            @click="toggle"
                            :class="isWajib ? 'bg-emerald-500' : 'bg-ink-300'"
                            class="relative inline-flex h-5 w-9 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-1"
                            :disabled="loading">
                        <span aria-hidden="true" 
                              :class="isWajib ? 'translate-x-4' : 'translate-x-0'"
                              class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                    </button>
                </div>
            </header>
            <dl class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-6 text-sm">
                <div>
                    <dt class="text-ink-500 text-xs uppercase tracking-wide mb-0.5">Driver</dt>
                    <dd class="font-medium">{{ $spk->driver?->display_name ?: '—' }}</dd>
                    @if ($spk->drv_rcm_drv_id)<dd class="text-xs text-ink-500">ID RCM: <span class="font-mono">{{ $spk->drv_rcm_drv_id }}</span></dd>@endif
                </div>
                <div>
                    <dt class="text-ink-500 text-xs uppercase tracking-wide mb-0.5">Kendaraan</dt>
                    <dd class="font-medium font-mono">{{ $spk->drv_vehicle_code ?: '—' }}</dd>
                    @if ($spk->drv_typetruck)<dd class="text-xs text-ink-500">{{ $spk->drv_typetruck }}</dd>@endif
                </div>
                <div>
                    <dt class="text-ink-500 text-xs uppercase tracking-wide mb-0.5">Mulai</dt>
                    <dd>{{ $spk->drv_date_start?->wib()->format('d M Y H:i') ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-ink-500 text-xs uppercase tracking-wide mb-0.5">Selesai</dt>
                    <dd>{{ $spk->drv_date_end?->wib()->format('d M Y H:i') ?: '—' }}</dd>
                </div>
            </dl>
        </section>

        {{-- DATA RCM --}}
        <section class="bg-white rounded-2xl border border-ink-200 shadow-card">
            <header class="px-5 sm:px-6 py-4 border-b border-ink-200 flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-sky-100 text-sky-700 grid place-content-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2 2 3 4 3h8c2 0 4-1 4-3V7M4 7c0-2 2-3 4-3h8c2 0 4 1 4 3M4 7h16"/></svg>
                    </span>
                    <h2 class="font-semibold">Data dari Sistem RCM</h2>
                </div>
                <span class="text-[11px] text-ink-500">
                    Sinkron terakhir:
                    <span class="text-ink-700 font-medium">{{ $spk->drv_rcm_synced_at?->wib()->format('d M Y H:i') ?: 'belum pernah' }}</span>
                </span>
            </header>
            @php
                $rcmFields = [
                    ['Helper',             $spk->drv_helper_code ?: '—'],
                    ['Sub-Jenis Truck',    $spk->drv_subtypetruck ?: '—'],
                    ['No. Tanker',         $spk->drv_tankerno ?: '—'],
                    ['Total Jarak',        $spk->drv_total_distance ? number_format((float)$spk->drv_total_distance, 2).' km' : '—'],
                    ['Segel Isi',          $spk->drv_segelisi ?: '—', true],
                    ['Segel Kosong',       $spk->drv_segelkosong ?: '—', true],
                    ['Qty DN',             $spk->drv_dn_product_qty ? number_format((float)$spk->drv_dn_product_qty, 2) : '—'],
                    ['Status di RCM',      $spk->drv_rcm_status ?: '—'],
                    ['Kode Uang Jalan',    $spk->drv_uj_code ?: '—'],
                    ['Nilai Uang Jalan',   $spk->drv_uj_value ? 'Rp '.number_format((float)$spk->drv_uj_value, 0, ',', '.') : '—'],
                    ['Status Uang Jalan',  $spk->drv_uj_status ?: '—'],
                    ['Tanggal DN',         $spk->drv_dn_date?->format('d M Y') ?: '—'],
                ];
            @endphp
            <dl class="p-5 sm:p-6 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-y-4 gap-x-4 text-sm">
                @foreach ($rcmFields as $f)
                    <div>
                        <dt class="text-ink-500 text-[11px] uppercase tracking-wide mb-0.5">{{ $f[0] }}</dt>
                        <dd class="{{ ($f[2] ?? false) ? 'font-mono' : '' }}">{{ $f[1] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        {{-- RUTE / TITIK PERJALANAN ============ --}}
        @php
            // routePtsWithPos: [{point, pos}] — pos=1..6 sesuai ms_point_N
            $routePtsWithPos = collect();
            $routePts = collect();
            if ($spk->route) {
                foreach ([1,2,3,4,5,6] as $i) {
                    if ($pp = $spk->route->{'point'.$i}) {
                        $routePtsWithPos->push(['point' => $pp, 'pos' => $i]);
                        $routePts->push($pp);
                    }
                }
            }
            $poolCode = $spk->meta?->drv_pool_dest_code;
            $fromCode = $spk->drv_from_code;
            $destCode = $spk->drv_dest_code;
            $poolPt   = $spk->meta?->pool;
            $fromPt   = $spk->fromLonglat;
            $destPt   = $spk->destLonglat;
            $spbuPts  = $routePts->where('drv_codedesc', 'SPBU')->values();
            $totalStops = $routePts->count() + ($poolPt ? 1 : 0);

            // Override per posisi: hanya yg paling baru per pos
            $overrideByPos = $spk->routeOverrides
                ->sortByDesc('drv_requested_at')
                ->groupBy('drv_point_pos')
                ->map(fn ($grp) => $grp->first());

            // Untuk timeline visual: items with pos
            $itemsWithPos = $routePtsWithPos->map(fn($pp) => [
                'point'    => $pp['point'],
                'pos'      => $pp['pos'],
                'isReturn' => false,
            ])->all();
            if ($poolPt) {
                $itemsWithPos[] = ['point' => $poolPt, 'pos' => null, 'isReturn' => true];
            }
        @endphp

        <section class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
            <header class="px-5 sm:px-6 py-4 border-b border-ink-200 flex items-center gap-2 flex-wrap">
                <span class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 grid place-content-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
                <h2 class="font-semibold">Titik Perjalanan</h2>
                @if ($spk->route)
                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-semibold uppercase tracking-wide">
                        <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                        rute {{ $spk->route->route_vhcl_code }}
                    </span>
                @else
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 text-[10px] font-semibold uppercase tracking-wide">
                        Tanpa rute master
                    </span>
                @endif
                @if ($spk->route)
                    <span class="ml-auto text-[10px] text-ink-500">{{ $totalStops }} titik</span>
                @endif
            </header>

            @if ($spk->route && $routePts->isNotEmpty())
                <div class="p-5 sm:p-6">
                    {{-- Timeline: vertikal di mobile, horizontal di sm+ --}}
                    <div class="route-flow relative">
                        <div class="hidden sm:block absolute left-0 right-0 top-7 h-0.5 bg-gradient-to-r from-slate-200 via-ink-200 to-slate-200 rounded-full"></div>
                        <div class="hidden sm:block absolute left-0 top-7 h-0.5 rounded-full bg-gradient-to-r from-emerald-400 via-sky-400 to-rose-400 route-flow__progress" style="width: 100%;"></div>

                        <ol class="relative flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 sm:gap-2">
                            @foreach ($itemsWithPos as $idx => $it)
                                @php
                                    $p = $it['point'];
                                    $isReturn = $it['isReturn'];
                                    $posOv = $it['pos'] ? ($overrideByPos[$it['pos']] ?? null) : null;
                                    $delay = $idx * 80;
                                    $bullet = match ($p->drv_codedesc) {
                                        'POOL'   => ['ring' => 'ring-slate-300', 'dot' => 'bg-slate-500'],
                                        'PABRIK' => ['ring' => 'ring-emerald-300', 'dot' => 'bg-emerald-500'],
                                        'DEPO'   => ['ring' => 'ring-rose-300', 'dot' => 'bg-rose-500'],
                                        'SPBU'   => ['ring' => 'ring-orange-300', 'dot' => 'bg-orange-500'],
                                        default  => ['ring' => 'ring-ink-300', 'dot' => 'bg-ink-500'],
                                    };
                                    $chipColor = match ($p->drv_codedesc) {
                                        'POOL'   => 'bg-slate-100 text-slate-800',
                                        'PABRIK' => 'bg-emerald-100 text-emerald-800',
                                        'DEPO'   => 'bg-rose-100 text-rose-800',
                                        'SPBU'   => 'bg-orange-100 text-orange-800',
                                        default  => 'bg-ink-100 text-ink-800',
                                    };
                                    $role = null; $isActive = false;
                                    if (! $isReturn) {
                                        if ($p->drv_code_longlat === $poolCode)      { $role = 'Pool'; $isActive = true; }
                                        elseif ($p->drv_code_longlat === $fromCode)  { $role = 'Asal'; $isActive = true; }
                                        elseif ($p->drv_code_longlat === $destCode)  { $role = 'Tujuan'; $isActive = true; }
                                        elseif ($p->drv_codedesc === 'SPBU')         { $role = 'Isi BBM'; $isActive = true; }
                                    } else {
                                        $role = 'Kembali'; $isActive = true;
                                    }
                                @endphp
                                <li class="route-flow__item relative flex sm:flex-col sm:items-center gap-3 sm:gap-2 sm:flex-1 sm:min-w-0"
                                    style="animation-delay: {{ $delay }}ms;">
                                    @if (! $loop->last)
                                        <span class="sm:hidden absolute left-3.5 top-8 bottom-[-0.75rem] w-px bg-gradient-to-b from-ink-200 to-transparent"></span>
                                    @endif

                                    <div class="relative flex-none">
                                        <span class="route-flow__bullet relative grid place-content-center w-7 h-7 rounded-full bg-white ring-2 {{ $bullet['ring'] }} shadow-md">
                                            <span class="w-2.5 h-2.5 rounded-full {{ $bullet['dot'] }} {{ $isReturn ? 'opacity-70' : '' }}"></span>
                                            @if ($isActive && ! $isReturn)
                                                <span class="route-flow__pulse absolute inset-0 rounded-full ring-2 {{ $bullet['ring'] }}"></span>
                                            @endif
                                        </span>
                                        <span class="absolute -top-1.5 -right-1.5 inline-flex items-center justify-center w-4 h-4 rounded-full bg-ink-900 text-white text-[9px] font-bold ring-2 ring-white">
                                            {{ $isReturn ? '↺' : $loop->iteration }}
                                        </span>
                                    </div>

                                    <div class="route-flow__card flex-1 min-w-0 sm:flex-none sm:w-full sm:text-center">
                                        <div class="flex sm:justify-center items-center gap-1.5 flex-wrap">
                                            <span class="text-[10px] px-1.5 py-0.5 rounded font-semibold uppercase tracking-wide {{ $chipColor }}">{{ $p->drv_codedesc }}</span>
                                            @if ($role)
                                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-ink-900 text-white font-medium">{{ $role }}</span>
                                            @endif
                                        </div>
                                        <div class="mt-1 text-xs sm:text-[11px] font-semibold text-ink-900 leading-tight break-words sm:line-clamp-2" title="{{ $p->drv_name }}">
                                            {{ $p->drv_name }}
                                        </div>
                                        @if ($p->drv_code_longlat && ! $isReturn)
                                            <div class="mt-0.5 text-[10px] text-ink-400 font-mono truncate" title="{{ $p->drv_code_longlat }}">{{ $p->drv_code_longlat }}</div>
                                        @endif
                                        @if ($posOv)
                                            @if ($posOv->isApproved())
                                                <span class="mt-0.5 inline-flex items-center gap-0.5 text-[9px] bg-indigo-100 text-indigo-700 px-1 py-0.5 rounded font-semibold">⟳ Diubah</span>
                                            @elseif ($posOv->isPending())
                                                <span class="mt-0.5 inline-flex items-center gap-0.5 text-[9px] bg-amber-100 text-amber-700 px-1 py-0.5 rounded font-semibold">⏳ Pending</span>
                                            @endif
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    {{-- Detail per titik (semua stop, urut sesuai timeline) --}}
                    <div class="mt-6 space-y-3">
                        <p class="text-xs text-ink-500 uppercase tracking-wide font-semibold">Detail Setiap Titik</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            @foreach ($itemsWithPos as $idx => $it)
                                @php
                                    $p = $it['point'];
                                    $isReturn = $it['isReturn'];
                                    $cardOv = $it['pos'] ? ($overrideByPos[$it['pos']] ?? null) : null;
                                    $role = null;
                                    if (! $isReturn) {
                                        if ($p->drv_code_longlat === $poolCode)      { $role = 'Pool'; }
                                        elseif ($p->drv_code_longlat === $fromCode)  { $role = 'Titik Asal'; }
                                        elseif ($p->drv_code_longlat === $destCode)  { $role = 'Titik Tujuan'; }
                                        elseif ($p->drv_codedesc === 'SPBU')         { $role = 'Isi BBM'; }
                                        else                                         { $role = 'Singgah'; }
                                    } else {
                                        $role = 'Kembali ke Pool';
                                    }
                                    $cardColor = match ($p->drv_codedesc) {
                                        'POOL'   => 'slate',
                                        'PABRIK' => 'emerald',
                                        'DEPO'   => 'rose',
                                        'SPBU'   => 'orange',
                                        default  => 'ink',
                                    };
                                    $hasCoord = !is_null($p->drv_latitude) && !is_null($p->drv_longitude);
                                    $mapsUrl  = $hasCoord
                                        ? 'https://www.google.com/maps?q=' . $p->drv_latitude . ',' . $p->drv_longitude
                                        : null;
                                    $directionsUrl = $hasCoord
                                        ? 'https://www.google.com/maps/dir/?api=1&destination=' . $p->drv_latitude . ',' . $p->drv_longitude
                                        : null;
                                @endphp
                                <div class="border border-{{ $cardColor }}-200 rounded-xl p-4 bg-{{ $cardColor }}-50/40 flex flex-col">
                                    <div class="flex items-start gap-3">
                                        <span class="flex-none inline-flex items-center justify-center w-7 h-7 rounded-full bg-{{ $cardColor }}-500 text-white text-xs font-bold">
                                            {{ $isReturn ? '↺' : ($idx + 1) }}
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 flex-wrap mb-1">
                                                <span class="text-[10px] px-1.5 py-0.5 rounded font-semibold uppercase tracking-wide bg-{{ $cardColor }}-100 text-{{ $cardColor }}-800">{{ $p->drv_codedesc }}</span>
                                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-ink-900 text-white font-medium">{{ $role }}</span>
                                            </div>
                                            <p class="font-semibold text-ink-900 leading-tight">{{ $p->drv_name }}</p>
                                            <p class="text-[11px] text-ink-500 font-mono mt-0.5">{{ $p->drv_code_longlat }}</p>
                                            @if ($p->drv_address)
                                                <p class="text-xs text-ink-700 mt-2">{{ $p->drv_address }}</p>
                                            @endif
                                            @if ($hasCoord)
                                                <p class="text-[11px] text-ink-500 font-mono mt-2">{{ $p->drv_latitude }}, {{ $p->drv_longitude }}</p>
                                            @else
                                                <p class="text-[11px] text-amber-600 italic mt-2">Koordinat belum diisi</p>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($cardOv)
                                        <div class="mt-2 pt-2 border-t border-{{ $cardColor }}-200/70">
                                            @if ($cardOv->isApproved())
                                                <div class="flex items-start gap-1.5 text-[11px] text-indigo-800 bg-indigo-50 rounded-lg px-2 py-1.5 border border-indigo-200">
                                                    <svg class="w-3.5 h-3.5 flex-none text-indigo-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                    <span>Titik diubah ke <strong class="font-mono">{{ $cardOv->newPoint?->drv_name ?? $cardOv->drv_new_code }}</strong> · Disetujui oleh <span class="font-mono">{{ $cardOv->drv_approved_by }}</span></span>
                                                </div>
                                            @elseif ($cardOv->isPending())
                                                <div class="flex items-start gap-1.5 text-[11px] text-amber-800 bg-amber-50 rounded-lg px-2 py-1.5 border border-amber-200">
                                                    <svg class="w-3.5 h-3.5 flex-none text-amber-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    <span>Ubah ke <strong class="font-mono">{{ $cardOv->newPoint?->drv_name ?? $cardOv->drv_new_code }}</strong> — menunggu SPV</span>
                                                </div>
                                            @elseif ($cardOv->isRejected())
                                                <div class="flex items-start gap-1.5 text-[11px] text-rose-800 bg-rose-50 rounded-lg px-2 py-1.5 border border-rose-200">
                                                    <svg class="w-3.5 h-3.5 flex-none text-rose-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                    <span>Ubah titik ditolak: {{ $cardOv->drv_reject_reason }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                    @if ($hasCoord)
                                        <div class="mt-3 pt-3 border-t border-{{ $cardColor }}-200/70 flex flex-wrap gap-2">
                                            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener"
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-ink-200 text-xs font-medium text-ink-800 hover:bg-ink-50 hover:border-ink-300 transition">
                                                <svg class="w-3.5 h-3.5 text-rose-500" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 010-5 2.5 2.5 0 010 5z"/></svg>
                                                Lihat Lokasi
                                            </a>
                                            <a href="{{ $directionsUrl }}" target="_blank" rel="noopener"
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-600 text-white text-xs font-medium hover:bg-brand-700 transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-1.447-.894L15 9m0 8V9m0 0L9 7"/></svg>
                                                Rute ke Sini
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if ($poolPt)
                        <div class="mt-3 flex items-start gap-2 px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-700">
                            <svg class="w-4 h-4 flex-none text-slate-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
                            <div>
                                <strong>Pool driver:</strong> {{ $poolPt->drv_name }}
                                <span class="text-slate-500">· <span class="font-mono">{{ $poolPt->drv_code_longlat }}</span></span>
                                — driver scan QR di sini untuk membuka & menutup SPK.
                            </div>
                        </div>
                    @endif
                </div>
            @else
                {{-- Fallback tanpa rute: hanya tampilkan from/dest --}}
                <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ([['fromLonglat', 'Titik Asal', 'emerald'], ['destLonglat', 'Titik Tujuan', 'rose']] as [$rel, $label, $color])
                        @php $ll = $spk->$rel; @endphp
                        <div class="border border-ink-200 rounded-xl p-4 bg-ink-50/40">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="inline-block w-2.5 h-2.5 rounded-full bg-{{ $color }}-500"></span>
                                <p class="text-xs text-ink-500 uppercase tracking-wide font-semibold">{{ $label }}</p>
                            </div>
                            @if ($ll)
                                <p class="font-semibold text-ink-900">{{ $ll->drv_name }}</p>
                                <p class="text-xs text-ink-500 mb-2">{{ $ll->drv_codedesc }}</p>
                                @if ($ll->drv_address)
                                    <p class="text-xs text-ink-700 mb-2">{{ $ll->drv_address }}</p>
                                @endif
                                <p class="text-[11px] text-ink-500 font-mono">{{ $ll->drv_latitude }}, {{ $ll->drv_longitude }}</p>
                                <a href="https://www.google.com/maps?q={{ $ll->drv_latitude }},{{ $ll->drv_longitude }}" target="_blank"
                                   class="inline-flex items-center gap-1 mt-3 text-xs text-brand-600 hover:text-brand-700 font-medium">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                    Buka di Google Maps
                                </a>
                            @else
                                <p class="text-ink-400 italic">Tidak diisi</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- ============ PANEL UBAH TITIK RUTE ============ --}}
        @if ($spk->route && $routePtsWithPos->isNotEmpty() && in_array($spk->drv_status, [\App\Modules\DriverHub\Models\Spk::STATUS_ISSUED, \App\Modules\DriverHub\Models\Spk::STATUS_ACCEPTED, \App\Modules\DriverHub\Models\Spk::STATUS_IN_PROGRESS]))
        @php
            $showOvUser    = Auth::guard('drvhub_web')->user();
            $isOvSpvAdmin  = $showOvUser && ($showOvUser->isSpv() || $showOvUser->isAdmin());
            $pendingOvs    = $spk->routeOverrides->where('drv_override_status', \App\Modules\DriverHub\Models\SpkRouteOverride::STATUS_PENDING)->values();
            $approvedOvs   = $spk->routeOverrides->where('drv_override_status', \App\Modules\DriverHub\Models\SpkRouteOverride::STATUS_APPROVED)->values();

            // Grouped longlats by type for dropdown
            $longlatsGrouped = $longlats->groupBy('drv_codedesc');
        @endphp
        <section class="bg-white rounded-2xl border border-indigo-200 shadow-card overflow-hidden"
                 x-data="{ showOverrideForm: false, overridePos: '', modalOvReject: null }">
            <header class="bg-indigo-50 px-5 py-4 border-b border-indigo-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-indigo-800 font-semibold text-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Ubah Titik Rute
                </div>
                <div class="flex items-center gap-2">
                    @if ($approvedOvs->isNotEmpty())
                        <span class="text-xs bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-full font-medium ring-1 ring-indigo-200">{{ $approvedOvs->count() }} aktif</span>
                    @endif
                    @if ($pendingOvs->isNotEmpty())
                        <span class="text-xs bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full font-medium ring-1 ring-amber-200">{{ $pendingOvs->count() }} pending</span>
                    @endif
                </div>
            </header>

            <div class="p-5 space-y-4">
                {{-- Daftar override yang sudah ada --}}
                @if ($spk->routeOverrides->isNotEmpty())
                    <div class="space-y-2">
                        @foreach ($spk->routeOverrides->sortByDesc('drv_requested_at') as $ov)
                            <div class="rounded-xl border p-3 text-sm
                                @if($ov->isApproved()) border-indigo-200 bg-indigo-50/60
                                @elseif($ov->isPending()) border-amber-200 bg-amber-50/60
                                @else border-ink-200 bg-ink-50/60 @endif">
                                <div class="flex items-start justify-between gap-3 flex-wrap">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap mb-1">
                                            <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-ink-900 text-white">Point {{ $ov->drv_point_pos }}</span>
                                            @if($ov->isApproved())
                                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-indigo-200 text-indigo-800">✓ Disetujui</span>
                                            @elseif($ov->isPending())
                                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-amber-200 text-amber-800">⏳ Pending</span>
                                            @else
                                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-rose-200 text-rose-800">✗ Ditolak</span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-ink-600">
                                            <span class="text-ink-400">Dari:</span>
                                            <span class="font-mono text-ink-800">{{ $ov->origPoint?->drv_name ?? $ov->drv_orig_code ?? '—' }}</span>
                                            <span class="text-ink-400 mx-1">→</span>
                                            <span class="font-mono text-indigo-800 font-semibold">{{ $ov->newPoint?->drv_name ?? $ov->drv_new_code }}</span>
                                        </p>
                                        <p class="text-[11px] text-ink-500 mt-0.5">Alasan: {{ $ov->drv_reason }}</p>
                                        <p class="text-[10px] text-ink-400 mt-0.5">
                                            Oleh <span class="font-mono">{{ $ov->drv_requested_by }}</span>
                                            · {{ $ov->drv_requested_at->translatedFormat('d M Y, H:i') }}
                                            @if ($ov->drv_approved_by)
                                                · SPV: <span class="font-mono">{{ $ov->drv_approved_by }}</span>
                                            @endif
                                        </p>
                                        @if ($ov->isRejected() && $ov->drv_reject_reason)
                                            <p class="text-[11px] text-rose-700 mt-0.5">Ditolak: {{ $ov->drv_reject_reason }}</p>
                                        @endif
                                    </div>
                                    {{-- SPV approve/reject jika masih pending --}}
                                    @if ($ov->isPending() && $isOvSpvAdmin)
                                        <div class="flex gap-1.5 flex-none">
                                            <form action="{{ route('driver-hub.web.trips.route-override.approve', [$spk->id, $ov->id]) }}" method="POST">
                                                @csrf
                                                <button type="submit"
                                                        onclick="return confirm('Setujui ubah titik Point {{ $ov->drv_point_pos }} ke {{ $ov->newPoint?->drv_name ?? $ov->drv_new_code }}?')"
                                                        class="inline-flex items-center gap-1 text-[11px] bg-indigo-600 hover:bg-indigo-700 text-white px-2.5 py-1 rounded-lg font-medium">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                    Setujui
                                                </button>
                                            </form>
                                            <button @click="modalOvReject = {{ $ov->id }}"
                                                    class="inline-flex items-center gap-1 text-[11px] bg-rose-100 hover:bg-rose-200 text-rose-700 px-2.5 py-1 rounded-lg font-medium">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                Tolak
                                            </button>
                                            {{-- Modal Tolak inline --}}
                                            <div x-show="modalOvReject === {{ $ov->id }}" x-cloak
                                                 class="fixed inset-0 z-50 flex items-center justify-center bg-ink-900/50 backdrop-blur-sm p-4">
                                                <div @click.away="modalOvReject = null" class="bg-white rounded-2xl w-full max-w-md shadow-2xl overflow-hidden" x-transition.scale.origin.bottom>
                                                    <form action="{{ route('driver-hub.web.trips.route-override.reject', [$spk->id, $ov->id]) }}" method="POST">
                                                        @csrf
                                                        <div class="px-6 py-4 border-b border-ink-100 flex items-center justify-between">
                                                            <h3 class="font-bold text-rose-700 text-sm">Tolak Ubah Titik Point {{ $ov->drv_point_pos }}</h3>
                                                            <button type="button" @click="modalOvReject = null" class="text-ink-400 hover:text-ink-600"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                                                        </div>
                                                        <div class="p-6">
                                                            <p class="text-sm text-ink-600 mb-3">Titik akan tetap: <strong class="font-mono">{{ $ov->origPoint?->drv_name ?? $ov->drv_orig_code ?? '—' }}</strong></p>
                                                            <label class="block mb-1 text-sm font-medium text-ink-700">Alasan Penolakan <span class="text-rose-500">*</span></label>
                                                            <textarea name="reject_reason" rows="3" required
                                                                      class="w-full rounded-lg border border-ink-300 px-3 py-2 text-sm focus:ring-2 focus:ring-rose-500 focus:border-rose-500"
                                                                      placeholder="Misal: Depo tujuan sudah tersedia, tidak perlu ubah..."></textarea>
                                                        </div>
                                                        <div class="px-6 py-4 bg-ink-50 border-t border-ink-100 flex justify-end gap-2">
                                                            <button type="button" @click="modalOvReject = null" class="px-4 py-2 text-sm font-medium text-ink-700 bg-white border border-ink-300 rounded-lg hover:bg-ink-50 transition">Batal</button>
                                                            <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-rose-600 rounded-lg hover:bg-rose-700 transition">Tolak Perubahan</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Form ajukan override baru --}}
                <div>
                    <button @click="showOverrideForm = !showOverrideForm"
                            class="w-full inline-flex justify-center items-center gap-2 px-4 py-2 border-2 border-dashed border-indigo-300 text-indigo-700 hover:bg-indigo-50 rounded-lg text-sm font-medium transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        Ajukan Ubah Titik Rute
                    </button>

                    <div x-show="showOverrideForm" x-cloak class="mt-3 border border-indigo-200 rounded-xl overflow-hidden">
                        <form action="{{ route('driver-hub.web.trips.route-override.request', $spk->id) }}" method="POST">
                            @csrf
                            <div class="bg-indigo-50 px-4 py-3 border-b border-indigo-100 text-sm font-semibold text-indigo-800">Ajukan Perubahan Titik ke SPV</div>
                            <div class="p-4 space-y-3">
                                <div>
                                    <label class="block mb-1 text-sm font-medium text-ink-700">Titik yang Diubah <span class="text-rose-500">*</span></label>
                                    <select name="point_pos" x-model="overridePos" required
                                            class="w-full rounded-lg border border-ink-300 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                        <option value="">— Pilih Posisi Titik —</option>
                                        @foreach ($routePtsWithPos as $pp)
                                            @php
                                                $ptExistingOv = $overrideByPos[$pp['pos']] ?? null;
                                                $ptPending = $ptExistingOv?->isPending();
                                            @endphp
                                            <option value="{{ $pp['pos'] }}" @disabled($ptPending)>
                                                Point {{ $pp['pos'] }}: {{ $pp['point']->drv_name }}
                                                ({{ $pp['point']->drv_code_longlat }})
                                                {{ $ptPending ? '— Pending' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block mb-1 text-sm font-medium text-ink-700">Titik Pengganti <span class="text-rose-500">*</span></label>
                                    <select name="new_code" required
                                            class="w-full rounded-lg border border-ink-300 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                        <option value="">— Pilih Titik Baru —</option>
                                        @foreach ($longlatsGrouped as $type => $pts)
                                            <optgroup label="{{ $type ?: 'Lainnya' }}">
                                                @foreach ($pts as $ll)
                                                    <option value="{{ $ll->drv_code_longlat }}">
                                                        {{ $ll->drv_name }} ({{ $ll->drv_code_longlat }})
                                                    </option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block mb-1 text-sm font-medium text-ink-700">Alasan Perubahan <span class="text-rose-500">*</span></label>
                                    <textarea name="reason" rows="2" required
                                              class="w-full rounded-lg border border-ink-300 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                                              placeholder="Misal: DEPO Ciherang penuh, dialihkan ke DEPO Gunung Batu..."></textarea>
                                </div>
                            </div>
                            <div class="px-4 py-3 bg-ink-50 border-t border-ink-100 flex justify-end gap-2">
                                <button type="button" @click="showOverrideForm = false" class="px-4 py-2 text-sm font-medium text-ink-700 bg-white border border-ink-300 rounded-lg hover:bg-ink-50 transition">Batal</button>
                                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition">Ajukan ke SPV</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>
        @endif

        {{-- ITEMS --}}
        @if ($spk->items->isNotEmpty())
            <section class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
                <header class="px-5 sm:px-6 py-4 border-b border-ink-200 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-violet-100 text-violet-700 grid place-content-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                    <h2 class="font-semibold">Item Muatan</h2>
                </header>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 text-ink-600 text-left text-xs uppercase tracking-wide">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Kode</th>
                                <th class="px-5 py-3 font-semibold">Deskripsi</th>
                                <th class="px-5 py-3 font-semibold text-right">Qty Rencana</th>
                                <th class="px-5 py-3 font-semibold text-right">Qty Kirim</th>
                                <th class="px-5 py-3 font-semibold text-right">Qty Diterima</th>
                                <th class="px-5 py-3 font-semibold">Jenis DN</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($spk->items as $it)
                                <tr class="border-t border-ink-100 hover:bg-ink-50/40">
                                    <td class="px-5 py-3 font-mono">{{ $it->drv_product_code }}</td>
                                    <td class="px-5 py-3">{{ $it->drv_product_desc }}</td>
                                    <td class="px-5 py-3 text-right">{{ number_format($it->drv_qty_plan, 2) }}</td>
                                    <td class="px-5 py-3 text-right">{{ number_format($it->drv_qty_sent, 2) }}</td>
                                    <td class="px-5 py-3 text-right">{{ number_format($it->drv_qty_confirm, 2) }}</td>
                                    <td class="px-5 py-3">{{ $it->drv_dntype_code ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        {{-- ============ PETA LIVE TRACKING ============ --}}
        <section class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
            <header class="px-5 sm:px-6 py-4 border-b border-ink-200 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-sky-100 text-sky-700 grid place-content-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-1.447-.894L15 9m0 8V9m0 0L9 7"/></svg>
                    </span>
                    <h2 class="font-semibold">Live Map (GPS Android)</h2>
                </div>
                @if($trackingPoints->isNotEmpty())
                    <span class="text-[11px] text-ink-500">
                        {{ $trackingPoints->count() }} titik direkam
                    </span>
                @else
                    <span class="text-[11px] text-amber-500 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">
                        Belum ada data GPS
                    </span>
                @endif
            </header>
            <div class="p-0">
                <div id="tracking-map" class="w-full h-[450px] bg-ink-50 z-0"></div>
            </div>
        </section>

        {{-- ============ BBM (SPBU) ============ --}}
        @php
            $routePoints = collect();
            if ($spk->route) {
                foreach ([1,2,3,4,5,6] as $i) {
                    if ($p = $spk->route->{'point'.$i}) {
                        $routePoints->push($p);
                    }
                }
            }
            $fuelStops = $routePoints->where('drv_codedesc', 'SPBU')->values();
            $hasFuelStop = $fuelStops->isNotEmpty();
            $bbmLogs = $spk->bbmLogs ?? collect();
            $bbmTotal = (float) $bbmLogs->sum('drv_total');
            $bbmPending = $bbmLogs->where('drv_approval_status', 'pending')->count();
        @endphp

        @if ($hasFuelStop || $bbmLogs->isNotEmpty())
            <section class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
                <header class="px-5 sm:px-6 py-4 border-b border-ink-200 flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-orange-100 text-orange-700 grid place-content-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h6v-7H3v7zm0-9h6V3H3v9zm8 9h10v-7H11v7zm0-9h10V3H11v9z"/></svg>
                        </span>
                        <h2 class="font-semibold">Konsumsi BBM (SPBU)</h2>
                        @if ($bbmPending > 0)
                            <span class="inline-flex items-center text-[11px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 ring-1 ring-inset ring-amber-200">
                                {{ $bbmPending }} menunggu review
                            </span>
                        @endif
                    </div>
                    <div class="text-xs text-ink-500">
                        Total:
                        <span class="text-ink-900 font-semibold">Rp {{ number_format($bbmTotal, 0, ',', '.') }}</span>
                    </div>
                </header>

                @if ($hasFuelStop)
                    <div class="px-5 sm:px-6 py-3 bg-orange-50/60 border-b border-orange-100 text-xs text-orange-800">
                        Route ini melewati
                        <strong>{{ $fuelStops->count() }} SPBU</strong>:
                        @foreach ($fuelStops as $fs)
                            <span class="inline-flex items-center gap-1 ml-1 font-mono">{{ $fs->drv_code_longlat }}</span>
                            <span class="text-orange-900">({{ $fs->drv_name }}){{ ! $loop->last ? ',' : '' }}</span>
                        @endforeach
                    </div>
                @endif

                @if ($bbmLogs->isEmpty())
                    <div class="p-6 text-center text-sm text-ink-500">
                        Driver belum submit pengisian BBM untuk SPK ini.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-ink-50 text-ink-600 text-left text-xs uppercase tracking-wide">
                                <tr>
                                    <th class="px-5 py-3 font-semibold">Waktu</th>
                                    <th class="px-5 py-3 font-semibold">SPBU</th>
                                    <th class="px-5 py-3 font-semibold">Jenis</th>
                                    <th class="px-5 py-3 font-semibold text-right">Liter</th>
                                    <th class="px-5 py-3 font-semibold text-right">Harga/L</th>
                                    <th class="px-5 py-3 font-semibold text-right">Total</th>
                                    <th class="px-5 py-3 font-semibold text-right">KM</th>
                                    <th class="px-5 py-3 font-semibold">Status</th>
                                    <th class="px-5 py-3 font-semibold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bbmLogs as $b)
                                    @php
                                        $stClasses = match ($b->drv_approval_status) {
                                            'approved' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
                                            'rejected' => 'bg-rose-100 text-rose-700 ring-rose-200',
                                            default    => 'bg-amber-100 text-amber-700 ring-amber-200',
                                        };
                                        $stLabel = match ($b->drv_approval_status) {
                                            'approved' => 'Disetujui',
                                            'rejected' => 'Ditolak',
                                            default    => 'Menunggu',
                                        };
                                    @endphp
                                    <tr class="border-t border-ink-100 align-top">
                                        <td class="px-5 py-3 text-xs text-ink-700 whitespace-nowrap">
                                            {{ $b->rec_datecreated?->wib()->format('d M H:i') }}
                                        </td>
                                        <td class="px-5 py-3">
                                            <div class="font-mono text-xs">{{ $b->drv_spbu_code }}</div>
                                            <div class="text-xs text-ink-500">{{ $b->spbu?->drv_name }}</div>
                                        </td>
                                        <td class="px-5 py-3 uppercase text-xs font-medium">{{ $b->drv_jenis_bbm }}</td>
                                        <td class="px-5 py-3 text-right font-mono">{{ number_format((float)$b->drv_liter, 2) }}</td>
                                        <td class="px-5 py-3 text-right font-mono">{{ number_format((float)$b->drv_harga_per_liter, 0, ',', '.') }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-semibold">{{ number_format((float)$b->drv_total, 0, ',', '.') }}</td>
                                        <td class="px-5 py-3 text-right font-mono text-xs">{{ $b->drv_km_meter ? number_format($b->drv_km_meter) : '—' }}</td>
                                        <td class="px-5 py-3">
                                            <span class="inline-flex items-center text-[11px] px-2 py-0.5 rounded-full ring-1 ring-inset {{ $stClasses }}">
                                                {{ $stLabel }}
                                            </span>
                                            @if ($b->drv_approved_at)
                                                <div class="text-[10px] text-ink-500 mt-1">
                                                    oleh {{ $b->drv_approved_by }}<br>
                                                    {{ $b->drv_approved_at->wib()->format('d M H:i') }}
                                                </div>
                                            @endif
                                            @if ($b->drv_rejection_reason)
                                                <div class="text-[10px] text-rose-700 mt-1">
                                                    {{ $b->drv_rejection_reason }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-right">
                                            @if ($b->drv_approval_status === 'pending')
                                                <form method="POST" action="{{ route('driver-hub.web.trips.bbm.decide', [$spk->id, $b->id]) }}"
                                                      onsubmit="return confirm('Approve pengisian BBM ini?');" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="action" value="approve">
                                                    <button type="submit"
                                                            class="inline-flex items-center gap-1 text-xs px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-medium">
                                                        ✓ Approve
                                                    </button>
                                                </form>
                                                <button type="button"
                                                        onclick="document.getElementById('reject-bbm-{{ $b->id }}').classList.toggle('hidden')"
                                                        class="inline-flex items-center gap-1 text-xs px-2.5 py-1 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 font-medium">
                                                    ✗ Tolak
                                                </button>
                                                <form method="POST" action="{{ route('driver-hub.web.trips.bbm.decide', [$spk->id, $b->id]) }}"
                                                      id="reject-bbm-{{ $b->id }}" class="hidden mt-2 text-left">
                                                    @csrf
                                                    <input type="hidden" name="action" value="reject">
                                                    <input type="text" name="reason" required maxlength="255"
                                                           placeholder="Alasan penolakan..."
                                                           class="w-full text-xs px-2 py-1 border border-rose-200 rounded-lg focus:ring-2 focus:ring-rose-200 focus:border-rose-400">
                                                    <button type="submit"
                                                            class="mt-1 w-full text-xs px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-medium">
                                                        Submit Penolakan
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-ink-400 text-xs">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </div>

    {{-- ============ SIDEBAR ============ --}}
    <aside class="space-y-5 lg:space-y-6">
        {{-- QR CARD --}}
        <div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
            <div class="bg-gradient-to-br from-ink-900 to-ink-700 px-5 py-4 text-white">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 14h2v2h-2zM14 18h2v2h-2zM18 18h2v2h-2z"/></svg>
                    <h3 class="font-semibold">QR Code SPK</h3>
                </div>
                <p class="text-xs text-ink-300 mt-1">Untuk discan driver saat scan-open & scan-close di pool.</p>
            </div>
            <div class="p-5 text-center">
                <div class="inline-block bg-white border-2 border-ink-100 rounded-xl p-3 shadow-soft">
                    <img src="{{ route('driver-hub.web.trips.qr', $spk->drv_spk_code) }}"
                         alt="QR {{ $spk->drv_spk_code }}"
                         class="w-44 sm:w-52 h-44 sm:h-52" />
                </div>
                <p class="mt-3 font-mono text-xs text-ink-700 font-semibold">{{ $spk->drv_spk_code }}</p>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <a href="{{ route('driver-hub.web.trips.qr', $spk->drv_spk_code) }}" target="_blank"
                       class="inline-flex items-center justify-center gap-1 text-xs px-3 py-2 rounded-lg border border-ink-200 hover:bg-ink-50 text-ink-700 font-medium">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        Buka
                    </a>
                    @if($spk->drv_status === 'closed')
                        <a href="{{ route('driver-hub.web.trips.print', $spk->id) }}" target="_blank"
                           class="inline-flex items-center justify-center gap-1 text-xs px-3 py-2 rounded-lg bg-ink-900 hover:bg-ink-800 text-white font-medium">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            Cetak
                        </a>
                    @else
                        <button type="button" disabled
                                class="inline-flex items-center justify-center gap-1 text-xs px-3 py-2 rounded-lg bg-ink-300 text-ink-100 font-medium cursor-not-allowed" title="SPK harus bersatus closed">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            Cetak
                        </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- STATUS TIMELINE --}}
        <div class="bg-white rounded-2xl border border-ink-200 shadow-card">
            <header class="px-5 py-4 border-b border-ink-200 flex items-center gap-2 flex-wrap">
                <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 grid place-content-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <h3 class="font-semibold">Alur Status</h3>
                @include('driver_hub::dispatcher.partials.status-badge', ['status' => $spk->drv_status])
                @include('driver_hub::dispatcher.partials.close-type-badge', ['spk' => $spk])
            </header>
            @if ($spk->drv_close_type === \App\Modules\DriverHub\Models\Spk::CLOSE_TYPE_REQUEST && $spk->closedViaRequest)
                <div class="mx-5 mt-4 bg-amber-50 border border-amber-200 rounded-lg p-3 text-xs text-amber-800 leading-relaxed">
                    <p class="font-semibold mb-1">SPK ini ditutup via permintaan close driver (bukan scan-close normal)</p>
                    <p><span class="text-amber-600">Alasan driver:</span> {{ $spk->closedViaRequest->drv_reason ?: '—' }}</p>
                    <p class="mt-0.5">
                        <span class="text-amber-600">Disetujui oleh:</span> {{ $spk->closedViaRequest->drv_approved_by ?: '—' }}
                        @if ($spk->closedViaRequest->drv_approved_at)
                            · {{ $spk->closedViaRequest->drv_approved_at->wib()->format('d M Y H:i') }}
                        @endif
                    </p>
                </div>
            @endif
            <div class="p-5">
                @php
                    // Index event terakhir per nama event (timestamp pertama kemunculan)
                    $eventTimes = $spk->events->groupBy('drv_event')->map(fn ($g) => $g->first()->rec_datecreated);

                    // Apakah rute lewat SPBU? posisi SPBU sebelum/sesudah DEPO?
                    $hasSpbuStep   = $spbuPts->isNotEmpty();
                    $spbuAfterDepo = $hasSpbuStep && $spk->routeSpbuAfterDepo();

                    $poolLabel = $poolPt ? ucfirst(strtolower($poolPt->drv_codedesc)) : 'Pool';
                    $fromLabel = $fromPt ? ucfirst(strtolower($fromPt->drv_codedesc)) : 'Pabrik';
                    $destLabel = $destPt ? ucfirst(strtolower($destPt->drv_codedesc)) : 'Depo';

                    // Daftarkan langkah secara linear; urutan SPBU vs DEPO mengikuti
                    // posisi nyata di route (sebelum atau sesudah DEPO).
                    $steps = [];
                    $steps[] = ['key' => 'issued',         'event' => null,             'label' => 'Diterbitkan',          'hint' => 'SPK siap dipakai driver'];
                    $steps[] = ['key' => 'scan_open',      'event' => 'scan_open',      'label' => "Berangkat dari {$poolLabel}",  'hint' => "Driver scan QR di " . strtolower($poolLabel)];
                    $steps[] = ['key' => 'arrived_pabrik', 'event' => 'arrived_pabrik', 'label' => "Sampai di {$fromLabel}", 'hint' => 'Geofence ASAL 200 m'];
                    $steps[] = ['key' => 'loaded',         'event' => 'loaded',         'label' => 'Selesai Muat',         'hint' => 'Slide tombol di lokasi muat'];
                    if ($hasSpbuStep && ! $spbuAfterDepo) {
                        // SPBU sebelum DEPO: muat → isi BBM → bongkar
                        $steps[] = ['key' => 'arrived_spbu', 'event' => 'arrived_spbu', 'label' => 'Sampai di SPBU',      'hint' => 'Geofence SPBU 200 m'];
                        $steps[] = ['key' => 'left_spbu',    'event' => 'left_spbu',    'label' => 'Selesai Isi BBM',     'hint' => 'BBM tersubmit & slide tombol'];
                    }
                    $steps[] = ['key' => 'arrived_depo',   'event' => 'arrived_depo',   'label' => "Sampai di {$destLabel}", 'hint' => 'Geofence TUJUAN 200 m'];
                    $steps[] = ['key' => 'unloaded',       'event' => 'unloaded',       'label' => 'Selesai Bongkar',      'hint' => 'Slide tombol di lokasi bongkar'];
                    if ($hasSpbuStep && $spbuAfterDepo) {
                        // SPBU setelah DEPO: bongkar → isi BBM → balik pool
                        $steps[] = ['key' => 'arrived_spbu', 'event' => 'arrived_spbu', 'label' => 'Sampai di SPBU',      'hint' => 'Geofence SPBU 200 m'];
                        $steps[] = ['key' => 'left_spbu',    'event' => 'left_spbu',    'label' => 'Selesai Isi BBM',     'hint' => 'BBM tersubmit & slide tombol'];
                    }
                    $steps[] = ['key' => 'scan_close',     'event' => 'scan_close',     'label' => "Kembali ke {$poolLabel}",      'hint' => "Driver scan QR di " . strtolower($poolLabel)];

                    // Tentukan progress: index step yang SUDAH selesai
                    $lastDone = -1;
                    if ($spk->drv_status !== \App\Modules\DriverHub\Models\Spk::STATUS_ISSUED) {
                        $lastDone = 0; // setidaknya "Diterbitkan" sudah lewat
                    }
                    foreach ($steps as $i => $s) {
                        if ($s['event'] && $eventTimes->has($s['event'])) {
                            $lastDone = $i;
                        }
                    }

                    // Step yang "sedang dikerjakan" = lastDone + 1 (kalau belum closed/cancelled/expired)
                    $terminalStatuses = [
                        \App\Modules\DriverHub\Models\Spk::STATUS_CLOSED,
                        \App\Modules\DriverHub\Models\Spk::STATUS_EXPIRED,
                        \App\Modules\DriverHub\Models\Spk::STATUS_CANCELLED,
                    ];
                    $isTerminal = in_array($spk->drv_status, $terminalStatuses, true);
                    $currentIdx = $isTerminal ? -1 : ($lastDone + 1);
                    if ($currentIdx >= count($steps)) $currentIdx = -1;

                    // Helper format durasi: "1 jam 23 menit", "45 menit 12 detik", "8 detik".
                    // Komponen 0 disembunyikan; detik disembunyikan kalau sudah ada jam (noise).
                    $fmtDur = function ($from, $to) {
                        if (! $from || ! $to) return null;
                        $sec = max(0, $to->getTimestamp() - $from->getTimestamp());
                        $h = intdiv($sec, 3600);
                        $m = intdiv($sec % 3600, 60);
                        $s = $sec % 60;
                        $parts = [];
                        if ($h > 0) $parts[] = $h . ' jam';
                        if ($m > 0) $parts[] = $m . ' menit';
                        if ($s > 0 && $h === 0) $parts[] = $s . ' detik';
                        return $parts ? implode(' ', $parts) : '0 detik';
                    };

                    // Klasifikasi warna durasi per tipe tahap supaya outlier kelihatan.
                    // - perjalanan (between geofences): hijau <90m, kuning 90–180m, merah >180m
                    // - berhenti / tunggu (di lokasi): hijau <60m, kuning 60–120m, merah >120m
                    $durColor = function (?int $sec, string $kind = 'travel') {
                        if ($sec === null) return 'text-ink-400';
                        $m = $sec / 60;
                        $thr = $kind === 'stop' ? [60, 120] : [90, 180];
                        if ($m <= $thr[0]) return 'text-emerald-600';
                        if ($m <= $thr[1]) return 'text-amber-600';
                        return 'text-rose-600';
                    };

                    // Tipe transisi tiap step (vs step sebelumnya): travel atau stop.
                    // Dipakai untuk warning warna.
                    $stepKinds = [
                        'scan_open'      => 'travel', // pool → pabrik
                        'arrived_pabrik' => 'travel',
                        'loaded'         => 'stop',   // di pabrik
                        'arrived_spbu'   => 'travel', // pabrik → spbu
                        'left_spbu'      => 'stop',   // di spbu
                        'arrived_depo'   => 'travel', // spbu/pabrik → depo
                        'unloaded'       => 'stop',   // di depo
                        'scan_close'     => 'travel', // depo → pool
                    ];

                    // Hitung durasi total trip (scan_open → scan_close, atau sampai sekarang).
                    $tripStart = $eventTimes->get('scan_open');
                    $tripEnd   = $eventTimes->get('scan_close')
                        ?? ($spk->drv_date_end ?? ($isTerminal ? null : now()));
                    $tripTotalDur = $fmtDur($tripStart, $tripEnd);
                @endphp

                @if ($tripStart)
                    <div class="mb-4 flex items-center justify-between gap-3 px-3 py-2 rounded-lg bg-ink-50 border border-ink-200">
                        <div class="text-[11px] text-ink-600">
                            <span class="uppercase tracking-wide text-ink-500">Total trip</span>
                            <span class="ml-1 font-semibold text-ink-900">{{ $tripTotalDur ?? '—' }}</span>
                        </div>
                        <div class="text-[10px] text-ink-500">
                            {{ $tripStart->wib()->format('d M H:i') }}
                            @if ($eventTimes->get('scan_close'))
                                → {{ $eventTimes->get('scan_close')->wib()->format('H:i') }}
                            @elseif (! $isTerminal)
                                → berjalan
                            @endif
                        </div>
                    </div>
                @endif
                <ol class="space-y-4 relative">
                    @foreach ($steps as $i => $s)
                        @php
                            $reached = $i <= $lastDone;
                            $current = $i === $currentIdx;
                            $ts = $s['event'] && $eventTimes->has($s['event']) ? $eventTimes->get($s['event']) : null;
                            // step "Diterbitkan" pakai rec_datecreated
                            if ($s['key'] === 'issued') $ts = $spk->rec_datecreated;

                            // Durasi dari step sebelumnya (cari step terdekat yg punya timestamp).
                            $prevTs = null;
                            for ($j = $i - 1; $j >= 0; $j--) {
                                $pk = $steps[$j]['key'];
                                $pe = $steps[$j]['event'];
                                if ($pk === 'issued') { $prevTs = $spk->rec_datecreated; break; }
                                if ($pe && $eventTimes->has($pe)) { $prevTs = $eventTimes->get($pe); break; }
                            }
                            $deltaSec = ($prevTs && $ts) ? max(0, $ts->getTimestamp() - $prevTs->getTimestamp()) : null;
                            $deltaTxt = $deltaSec !== null ? $fmtDur($prevTs, $ts) : null;

                            // Durasi "berjalan" untuk step current (dari prevTs sampai sekarang).
                            $runningSec = null; $runningTxt = null;
                            if ($current && $prevTs) {
                                $runningSec = max(0, now()->getTimestamp() - $prevTs->getTimestamp());
                                $runningTxt = $fmtDur($prevTs, now());
                            }
                            $kind = $stepKinds[$s['key']] ?? 'travel';
                        @endphp
                        <li class="flex items-start gap-3 relative">
                            {{-- konektor garis ke step berikutnya --}}
                            @if (! $loop->last)
                                <span class="absolute left-[9px] top-5 bottom-[-1rem] w-0.5
                                    {{ $reached ? 'bg-emerald-300' : 'bg-ink-200' }}"></span>
                            @endif
                            <span class="relative z-10 flex-none w-5 h-5 rounded-full grid place-content-center mt-0.5
                                {{ $current ? 'bg-brand-500 ring-4 ring-brand-100' : ($reached ? 'bg-emerald-500' : 'bg-ink-200') }}">
                                @if ($reached && ! $current)
                                    <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                @elseif ($current)
                                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                                @endif
                            </span>
                            <div class="flex-1 min-w-0 pb-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-sm {{ $current ? 'font-semibold text-brand-700' : ($reached ? 'text-ink-900 font-medium' : 'text-ink-400') }}">
                                        {{ $s['label'] }}
                                    </span>
                                    @if ($current)
                                        <span class="text-[10px] px-1.5 py-0.5 rounded-full bg-brand-100 text-brand-700 font-semibold uppercase tracking-wide">menunggu</span>
                                    @endif
                                    @if ($deltaTxt && $reached && $i > 0)
                                        <span class="text-[10px] px-1.5 py-0.5 rounded-full bg-ink-100 ring-1 ring-inset ring-ink-200 font-mono {{ $durColor($deltaSec, $kind) }}"
                                              title="{{ $kind === 'stop' ? 'Lama berhenti / tunggu' : 'Lama perjalanan' }}">
                                            {{ $kind === 'stop' ? '⏱' : '→' }} {{ $deltaTxt }}
                                        </span>
                                    @elseif ($runningTxt && $current)
                                        <span class="text-[10px] px-1.5 py-0.5 rounded-full bg-amber-50 ring-1 ring-inset ring-amber-200 font-mono {{ $durColor($runningSec, $kind) }}"
                                              title="Durasi berjalan sampai sekarang">
                                            ⏱ {{ $runningTxt }} berjalan
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[11px] {{ $reached ? 'text-ink-500' : 'text-ink-400' }} mt-0.5">{{ $s['hint'] }}</p>
                                @if ($ts)
                                    <p class="text-[10px] text-emerald-600 mt-0.5 font-medium">
                                        ✓ {{ $ts->wib()->format('d M Y H:i') }}
                                    </p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>

                @if ($isTerminal && $spk->drv_status === \App\Modules\DriverHub\Models\Spk::STATUS_CLOSED)
                    <div class="mt-4 flex items-start gap-2 px-3 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-800">
                        <svg class="w-4 h-4 flex-none text-emerald-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <div>
                            <span>SPK sudah selesai (closed) pada {{ $spk->drv_date_end?->wib()->format('d M Y H:i') ?: '—' }}.</span>
                            @if ($spk->drv_nomor_rekening)
                                <span class="block mt-1 font-medium">
                                    Nomor Rekening Driver: <span class="font-mono tracking-wide">{{ $spk->drv_nomor_rekening }}</span>
                                </span>
                            @else
                                <span class="block mt-1 text-emerald-600">Nomor rekening belum diisi oleh driver.</span>
                            @endif
                        </div>
                    </div>
                @elseif ($spk->drv_status === \App\Modules\DriverHub\Models\Spk::STATUS_EXPIRED)
                    <div class="mt-4 flex items-start gap-2 px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-[11px] text-rose-800">
                        <svg class="w-4 h-4 flex-none text-rose-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        <span>SPK kadaluarsa sebelum di-scan driver.</span>
                    </div>
                @elseif ($spk->drv_status === \App\Modules\DriverHub\Models\Spk::STATUS_CANCELLED)
                    <div class="mt-4 rounded-xl bg-ink-100 border border-ink-200 overflow-hidden">
                        <div class="flex items-center gap-2 px-3 py-2 text-[11px] text-ink-700 font-medium border-b border-ink-200">
                            <svg class="w-4 h-4 flex-none text-ink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            SPK Dibatalkan
                        </div>
                        <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 px-3 py-2 text-[11px]">
                            @if ($spk->drv_cancel_by)
                                <dt class="text-ink-500 font-medium whitespace-nowrap">Diajukan oleh</dt>
                                <dd class="font-mono text-ink-800">{{ $spk->drv_cancel_by }}</dd>
                            @endif
                            @if ($spk->drv_cancel_reason)
                                <dt class="text-ink-500 font-medium whitespace-nowrap">Alasan</dt>
                                <dd class="text-ink-800">{{ $spk->drv_cancel_reason }}</dd>
                            @endif
                            @if ($spk->drv_cancel_approved_by)
                                <dt class="text-ink-500 font-medium whitespace-nowrap">Disetujui oleh</dt>
                                <dd class="font-mono text-ink-800">{{ $spk->drv_cancel_approved_by }}</dd>
                            @endif
                            @if ($spk->drv_cancel_actioned_at)
                                <dt class="text-ink-500 font-medium whitespace-nowrap">Waktu</dt>
                                <dd class="text-ink-700">{{ $spk->drv_cancel_actioned_at->translatedFormat('d M Y, H:i') }}</dd>
                            @endif
                            @if (!$spk->drv_cancel_by)
                                {{-- Pembatalan paksa (force close) tanpa alat cancel baru --}}
                                <dt class="text-ink-500 font-medium whitespace-nowrap">Keterangan</dt>
                                <dd class="text-ink-800">{{ $spk->drv_note ?: 'Dibatalkan tanpa catatan.' }}</dd>
                            @endif
                        </dl>
                    </div>
                @else
                    <p class="mt-5 text-xs text-ink-500 leading-relaxed border-t border-ink-100 pt-4">
                        Setelah terbit, driver scan QR di pool untuk <strong>berangkat</strong>, lalu konfirmasi titik dengan slide-button (radius 30 m). Scan QR lagi di pool untuk <strong>menutup</strong> SPK.
                    </p>
                @endif
            </div>
        </div>



        {{-- ============ PANEL PEMBATALAN SPK ============ --}}
        @php
            $webUser        = Auth::guard('drvhub_web')->user();
            $cancelActive   = in_array($spk->drv_status, [
                \App\Modules\DriverHub\Models\Spk::STATUS_ISSUED,
                \App\Modules\DriverHub\Models\Spk::STATUS_ACCEPTED,
                \App\Modules\DriverHub\Models\Spk::STATUS_IN_PROGRESS,
            ]);
            $cancelPending  = $spk->drv_cancel_status === \App\Modules\DriverHub\Models\Spk::CANCEL_PENDING;
            $cancelRejected = $spk->drv_cancel_status === \App\Modules\DriverHub\Models\Spk::CANCEL_REJECTED;
            $isSpvOrAdmin   = $webUser && ($webUser->isSpv() || $webUser->isAdmin());
        @endphp

        @if ($cancelActive)
            {{-- Panel: pengajuan pembatalan masih pending --}}
            @if ($cancelPending)
                <div class="bg-white rounded-2xl border border-amber-300 shadow-card overflow-hidden"
                     x-data="{ modalApprove: false, modalReject: false }">
                    <div class="bg-amber-50 px-5 py-4 border-b border-amber-200 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2 text-amber-800 font-semibold text-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            Permohonan Pembatalan Menunggu Persetujuan SPV
                        </div>
                        <span class="text-xs text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full font-medium ring-1 ring-amber-200">Pending</span>
                    </div>
                    <div class="p-5 space-y-3">
                        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                            <dt class="text-ink-500 font-medium">Diajukan oleh</dt>
                            <dd class="font-mono text-ink-900">{{ $spk->drv_cancel_by }}</dd>
                            <dt class="text-ink-500 font-medium">Alasan</dt>
                            <dd class="text-ink-800">{{ $spk->drv_cancel_reason }}</dd>
                            @if ($spk->drv_cancel_requested_at)
                                <dt class="text-ink-500 font-medium">Waktu pengajuan</dt>
                                <dd class="text-ink-700">{{ $spk->drv_cancel_requested_at->translatedFormat('d M Y, H:i') }}</dd>
                            @endif
                        </dl>
                        @if ($isSpvOrAdmin)
                            <div class="flex gap-2 pt-1">
                                <button @click="modalApprove = true"
                                        class="flex-1 inline-flex justify-center items-center gap-1.5 px-3 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium rounded-lg transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    Setujui Pembatalan
                                </button>
                                <button @click="modalReject = true"
                                        class="flex-1 inline-flex justify-center items-center gap-1.5 px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    Tolak Pembatalan
                                </button>
                            </div>
                        @else
                            <p class="text-xs text-amber-700 bg-amber-50 rounded-lg px-3 py-2 border border-amber-200">
                                Menunggu SPV untuk menyetujui atau menolak permohonan ini.
                            </p>
                        @endif
                    </div>

                    {{-- Modal Approve --}}
                    <div x-show="modalApprove" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-ink-900/50 backdrop-blur-sm p-4">
                        <div @click.away="modalApprove = false" class="bg-white rounded-2xl w-full max-w-md shadow-2xl overflow-hidden" x-transition.scale.origin.bottom>
                            <form action="{{ route('driver-hub.web.trips.cancel.approve', $spk->id) }}" method="POST">
                                @csrf
                                <div class="px-6 py-4 border-b border-ink-100 flex items-center justify-between">
                                    <h3 class="font-bold text-rose-700 flex items-center gap-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Setujui Pembatalan SPK
                                    </h3>
                                    <button type="button" @click="modalApprove = false" class="text-ink-400 hover:text-ink-600"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                                </div>
                                <div class="p-6">
                                    <p class="text-sm text-ink-600 mb-2">Anda akan menyetujui pembatalan SPK <strong class="text-ink-900">{{ $spk->drv_spk_code }}</strong>.</p>
                                    <p class="text-xs text-ink-500 bg-ink-50 rounded-lg px-3 py-2 border border-ink-200">
                                        Alasan: <span class="font-medium text-ink-700">{{ $spk->drv_cancel_reason }}</span>
                                    </p>
                                </div>
                                <div class="px-6 py-4 bg-ink-50 border-t border-ink-100 flex justify-end gap-2">
                                    <button type="button" @click="modalApprove = false" class="px-4 py-2 text-sm font-medium text-ink-700 bg-white border border-ink-300 rounded-lg hover:bg-ink-50 transition">Batal</button>
                                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-rose-600 rounded-lg hover:bg-rose-700 transition">Ya, Setujui & Batalkan SPK</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- Modal Reject --}}
                    <div x-show="modalReject" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-ink-900/50 backdrop-blur-sm p-4">
                        <div @click.away="modalReject = false" class="bg-white rounded-2xl w-full max-w-md shadow-2xl overflow-hidden" x-transition.scale.origin.bottom>
                            <form action="{{ route('driver-hub.web.trips.cancel.reject', $spk->id) }}" method="POST">
                                @csrf
                                <div class="px-6 py-4 border-b border-ink-100 flex items-center justify-between">
                                    <h3 class="font-bold text-emerald-700 flex items-center gap-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        Tolak Permohonan Pembatalan
                                    </h3>
                                    <button type="button" @click="modalReject = false" class="text-ink-400 hover:text-ink-600"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                                </div>
                                <div class="p-6">
                                    <p class="text-sm text-ink-600 mb-4">SPK akan tetap aktif. Berikan alasan penolakan.</p>
                                    <label class="block mb-1 text-sm font-medium text-ink-700">Alasan Penolakan</label>
                                    <textarea name="reject_reason" rows="3" required
                                              class="w-full rounded-lg border border-ink-300 px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                                              placeholder="Misal: SPK masih bisa dilanjutkan, driver sudah dihubungi..."></textarea>
                                </div>
                                <div class="px-6 py-4 bg-ink-50 border-t border-ink-100 flex justify-end gap-2">
                                    <button type="button" @click="modalReject = false" class="px-4 py-2 text-sm font-medium text-ink-700 bg-white border border-ink-300 rounded-lg hover:bg-ink-50 transition">Batal</button>
                                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition">Tolak Pembatalan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

            @else
                {{-- Tidak ada pending — tampilkan tombol "Ajukan Pembatalan" --}}
                <div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden"
                     x-data="{ modalCancel: false }">
                    <div class="px-5 py-4 border-b border-ink-100 flex items-center gap-2 text-ink-700">
                        <svg class="w-4 h-4 text-ink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                        <h3 class="font-semibold text-sm">Pembatalan SPK</h3>
                    </div>
                    <div class="p-5">
                        @if ($cancelRejected)
                            <div class="mb-3 flex items-start gap-2 px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-800">
                                <svg class="w-4 h-4 flex-none text-rose-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>Permohonan pembatalan sebelumnya <strong>ditolak</strong> oleh <span class="font-mono">{{ $spk->drv_cancel_approved_by }}</span>: {{ $spk->drv_cancel_reject_reason }}</span>
                            </div>
                        @endif
                        <p class="text-sm text-ink-600 mb-3">Ajukan permohonan pembatalan SPK ke SPV. SPK tidak langsung dibatalkan sebelum disetujui.</p>
                        <button @click="modalCancel = true"
                                class="w-full inline-flex justify-center items-center gap-2 px-4 py-2 bg-ink-800 hover:bg-ink-700 text-white text-sm font-medium rounded-lg transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636"/></svg>
                            Ajukan Pembatalan ke SPV
                        </button>
                    </div>

                    {{-- Modal Cancel Request --}}
                    <div x-show="modalCancel" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-ink-900/50 backdrop-blur-sm p-4">
                        <div @click.away="modalCancel = false" class="bg-white rounded-2xl w-full max-w-md shadow-2xl overflow-hidden" x-transition.scale.origin.bottom>
                            <form action="{{ route('driver-hub.web.trips.cancel.request', $spk->id) }}" method="POST">
                                @csrf
                                <div class="px-6 py-4 border-b border-ink-100 flex items-center justify-between">
                                    <h3 class="font-bold text-ink-800 flex items-center gap-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636"/></svg>
                                        Ajukan Pembatalan SPK
                                    </h3>
                                    <button type="button" @click="modalCancel = false" class="text-ink-400 hover:text-ink-600"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                                </div>
                                <div class="p-6">
                                    <p class="text-sm text-ink-600 mb-4">Permohonan akan dikirim ke SPV. SPK baru dibatalkan setelah SPV menyetujui.</p>
                                    <label class="block mb-1 text-sm font-medium text-ink-700">Alasan Pembatalan <span class="text-rose-500">*</span></label>
                                    <textarea name="cancel_reason" rows="3" required
                                              class="w-full rounded-lg border border-ink-300 px-3 py-2 text-sm focus:ring-2 focus:ring-ink-500 focus:border-ink-500"
                                              placeholder="Misal: Truk rusak, driver sakit, tujuan berubah..."></textarea>
                                </div>
                                <div class="px-6 py-4 bg-ink-50 border-t border-ink-100 flex justify-end gap-2">
                                    <button type="button" @click="modalCancel = false" class="px-4 py-2 text-sm font-medium text-ink-700 bg-white border border-ink-300 rounded-lg hover:bg-ink-50 transition">Batal</button>
                                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-ink-800 rounded-lg hover:bg-ink-700 transition">Ajukan ke SPV</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        @endif

        {{-- ============ AKSI DARURAT (KAPAN SAJA) ============ --}}
        <div class="bg-white rounded-2xl border border-rose-200 shadow-card overflow-hidden mt-6">
            <div class="bg-rose-50 px-5 py-4 border-b border-rose-100 flex items-center gap-2 text-rose-800">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <h3 class="font-semibold">Aksi Darurat</h3>
            </div>
            <div class="p-5 space-y-3">
                <p class="text-xs text-ink-600 mb-1">Gunakan fungsi ini hanya untuk kondisi darurat (kecelakaan, mogok, dsb) untuk mengubah data SPK kapan saja.</p>
                <button type="button" @click="$dispatch('open-modal', 'modal-oper-supir')"
                        class="w-full inline-flex justify-center items-center gap-2 px-4 py-2 bg-white border-2 border-rose-200 hover:bg-rose-50 hover:border-rose-300 text-rose-700 text-sm font-medium rounded-lg transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    Oper Supir
                </button>
                <button type="button" @click="$dispatch('open-modal', 'modal-oper-armada')"
                        class="w-full inline-flex justify-center items-center gap-2 px-4 py-2 bg-white border-2 border-rose-200 hover:bg-rose-50 hover:border-rose-300 text-rose-700 text-sm font-medium rounded-lg transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    Oper Armada
                </button>
            </div>
        </div>
    </aside>
</div>

{{-- MODAL OPER SUPIR --}}
<div x-data="{ isOpen: false }"
     x-show="isOpen"
     @open-modal.window="if ($event.detail === 'modal-oper-supir') isOpen = true"
     @close.window="isOpen = false"
     x-cloak
     class="fixed inset-0 z-[60] flex items-center justify-center bg-ink-900/50 backdrop-blur-sm p-4">
    <div @click.away="isOpen = false" class="bg-white rounded-2xl w-full max-w-md shadow-2xl overflow-hidden" x-transition.scale.origin.bottom>
        <form method="POST" action="{{ route('driver-hub.web.trips.oper-supir', $spk->id) }}">
            @csrf
            <div class="px-6 py-4 border-b border-ink-100 flex items-center justify-between">
                <h3 class="font-bold text-rose-700 flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    Oper Supir (Darurat)
                </h3>
                <button type="button" @click="isOpen = false" class="text-ink-400 hover:text-ink-600"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            <div class="p-6 space-y-4">
                <p class="text-sm text-ink-500 mb-2">Pindahkan SPK ini ke supir lain. Aksi ini akan langsung mengubah data supir meskipun SPK sedang berjalan.</p>
                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1">Supir Pengganti <span class="text-rose-500">*</span></label>
                    @php
                        $activeDrivers = \App\Modules\DriverHub\Models\User::query()
                            ->where('usr_rolecode', 'driver')
                            ->where('rec_status', 1)
                            ->orderBy('usr_loginname')
                            ->get(['id', 'usr_loginname', 'usr_fullname']);
                    @endphp
                    @include('driver_hub::dispatcher.partials.driver-combobox', [
                        'inputName' => 'new_driver_id',
                        'drivers' => $activeDrivers,
                        'selectedId' => old('new_driver_id'),
                        'placeholder' => 'Cari nama / login supir...'
                    ])
                </div>
                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1">Alasan Oper Supir <span class="text-rose-500">*</span></label>
                    <textarea name="reason" rows="3" required class="w-full text-sm py-2 px-3 border border-ink-200 rounded-lg focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500" placeholder="Misal: Supir mengalami kecelakaan / sakit mendadak.">{{ old('reason') }}</textarea>
                </div>
            </div>
            <div class="px-6 py-4 bg-ink-50 border-t border-ink-100 flex justify-end gap-3">
                <button type="button" @click="isOpen = false" class="px-4 py-2 text-sm font-medium text-ink-700 bg-white border border-ink-200 rounded-lg hover:bg-ink-50 transition">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-rose-600 rounded-lg hover:bg-rose-700 transition shadow-sm">Oper Supir Sekarang</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL OPER ARMADA --}}
<div x-data="{ isOpen: false }"
     x-show="isOpen"
     @open-modal.window="if ($event.detail === 'modal-oper-armada') isOpen = true"
     @close.window="isOpen = false"
     x-cloak
     class="fixed inset-0 z-[60] flex items-center justify-center bg-ink-900/50 backdrop-blur-sm p-4">
    <div @click.away="isOpen = false" class="bg-white rounded-2xl w-full max-w-md shadow-2xl overflow-hidden" x-transition.scale.origin.bottom>
        <form method="POST" action="{{ route('driver-hub.web.trips.oper-armada', $spk->id) }}">
            @csrf
            <div class="px-6 py-4 border-b border-ink-100 flex items-center justify-between">
                <h3 class="font-bold text-rose-700 flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    Oper Armada (Darurat)
                </h3>
                <button type="button" @click="isOpen = false" class="text-ink-400 hover:text-ink-600"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            <div class="p-6 space-y-4">
                <p class="text-sm text-ink-500 mb-2">Pindahkan SPK ini ke kendaraan lain. Data kendaraan akan langsung diperbarui.</p>
                
                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1">Kendaraan Pengganti <span class="text-rose-500">*</span></label>
                    @php
                        // Get list of active vehicles
                        $activeVehicles = \Illuminate\Support\Facades\DB::connection('rcm')
                            ->table('ms_vehicle')
                            ->where('rec_status', 1)
                            ->select('Vh_Code', 'Vh_Brand', 'Vh_typechasiss')
                            ->orderBy('Vh_Code')
                            ->get();
                            
                        $vehicleOptions = $activeVehicles->map(function($v) {
                            return [
                                'id' => $v->Vh_Code,
                                'label' => $v->Vh_Code . ' (' . trim($v->Vh_Brand . ' ' . $v->Vh_typechasiss) . ')'
                            ];
                        })->values()->all();
                    @endphp
                    
                    <div class="relative w-full"
                         x-data="{
                             q: '',
                             open: false,
                             selectedId: '{{ old('new_vehicle_code') }}',
                             all: {{ json_encode($vehicleOptions) }},
                             get filtered() {
                                 const s = this.q.trim().toLowerCase();
                                 if (!s) return this.all.slice(0, 60);
                                 return this.all.filter(d => d.label.toLowerCase().includes(s)).slice(0, 60);
                             },
                             init() {
                                 if (this.selectedId) {
                                     const found = this.all.find(d => d.id === this.selectedId);
                                     if (found) this.q = found.label;
                                 }
                             },
                             pick(d) { this.selectedId = d.id; this.q = d.label; this.open = false; },
                             clear()  { this.selectedId = ''; this.q = ''; this.$refs.txt.focus(); }
                         }"
                         @click.outside="open = false"
                         @keydown.escape="open = false">
                    
                        <input type="hidden" name="new_vehicle_code" :value="selectedId" required>
                    
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-ink-400"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/>
                            </svg>
                            <input type="text"
                                   x-ref="txt"
                                   x-model="q"
                                   @focus="open = true"
                                   @input="open = true"
                                   @keydown.enter.prevent="if (filtered.length === 1) pick(filtered[0])"
                                   placeholder="Cari armada pengganti..."
                                   autocomplete="off"
                                   spellcheck="false"
                                   class="w-full text-sm pl-9 pr-8 py-2 border border-ink-200 rounded-lg focus:ring-2 focus:ring-brand-400 outline-none bg-white">
                            <button type="button"
                                    x-show="q"
                                    @click.prevent="clear()"
                                    tabindex="-1"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 text-ink-300 hover:text-rose-500 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    
                        <div x-show="open && (filtered.length > 0)"
                             x-cloak
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="opacity-0 -translate-y-1 scale-[.98]"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             class="absolute z-[60] mt-1 w-full min-w-[220px] bg-white border border-ink-200 rounded-xl shadow-pop max-h-60 overflow-y-auto">
                    
                            <template x-for="d in filtered" :key="d.id">
                                <button type="button"
                                        @mousedown.prevent="pick(d)"
                                        class="w-full text-left px-3 py-2 text-sm text-ink-700 hover:bg-brand-50 hover:text-brand-700 transition-colors first:rounded-t-xl last:rounded-b-xl"
                                        :class="selectedId === d.id && 'bg-brand-50 text-brand-700 font-semibold'">
                                    <span x-text="d.label"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink-700 mb-1">Alasan Oper Armada <span class="text-rose-500">*</span></label>
                    <textarea name="reason" rows="3" required class="w-full text-sm py-2 px-3 border border-ink-200 rounded-lg focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500" placeholder="Misal: Kendaraan mogok / perbaikan darurat.">{{ old('reason') }}</textarea>
                </div>
            </div>

            <div class="px-6 py-4 bg-ink-50 border-t border-ink-100 flex justify-end gap-3">
                <button type="button" @click="isOpen = false" class="px-4 py-2 text-sm font-medium text-ink-700 bg-white border border-ink-200 rounded-lg hover:bg-ink-50 transition">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-rose-600 rounded-lg hover:bg-rose-700 transition shadow-sm">Oper Armada Sekarang</button>
            </div>
        </form>
    </div>
</div>




<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('wajibBbmToggle', (initialState) => ({
            isWajib: initialState,
            loading: false,
            async toggle() {
                if (this.loading) return;
                this.loading = true;
                const newState = !this.isWajib;
                
                try {
                    const response = await fetch(`{{ route('driver-hub.web.trips.toggle-bbm', $spk->id) }}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ drv_wajib_bbm: newState })
                    });
                    
                    if (response.ok) {
                        const data = await response.json();
                        this.isWajib = data.drv_wajib_bbm == 1;
                    } else {
                        alert('Gagal memperbarui status Wajib BBM.');
                    }
                } catch (err) {
                    console.error(err);
                    alert('Terjadi kesalahan jaringan.');
                } finally {
                    this.loading = false;
                }
            }
        }));
    });
</script>

<style>
    .route-flow__item {
        opacity: 0;
        transform: translateY(8px);
        animation: routeFlowIn 380ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
    @keyframes routeFlowIn {
        to { opacity: 1; transform: translateY(0); }
    }
    .route-flow__bullet {
        transition: transform 200ms ease, box-shadow 200ms ease;
    }
    .route-flow__item:hover .route-flow__bullet {
        transform: scale(1.12);
    }
    .route-flow__pulse {
        animation: routeFlowPulse 1.8s ease-out infinite;
    }
    @keyframes routeFlowPulse {
        0%   { transform: scale(1); opacity: 0.6; }
        70%  { transform: scale(1.6); opacity: 0; }
        100% { transform: scale(1.6); opacity: 0; }
    }
    .route-flow__progress {
        background-size: 200% 100%;
        animation: routeFlowShimmer 4s linear infinite;
    }
    @keyframes routeFlowShimmer {
        0%   { background-position: 0% 50%; }
        100% { background-position: 200% 50%; }
    }
    @media (prefers-reduced-motion: reduce) {
        .route-flow__item { opacity: 1; transform: none; animation: none; }
        .route-flow__pulse, .route-flow__progress { animation: none; }
        .route-flow__item:hover .route-flow__bullet { transform: none; }
    }
</style>

{{-- LEAFLET MAPS FOR TRACKING --}}
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const mapEl = document.getElementById('tracking-map');
        if (!mapEl) return;

        // Inisialisasi Peta
        const map = L.map('tracking-map');

        // Tambah Layer OpenStreetMap
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);

        const bounds = L.latLngBounds();
        let pointCount = 0;

        // Custom icon untuk titik POI
        const createIcon = (color) => {
            return L.divIcon({
                className: 'custom-div-icon',
                html: `<div style="background-color: ${color}; width: 14px; height: 14px; border-radius: 50%; border: 2px solid white; box-shadow: 0 1px 3px rgba(0,0,0,0.4);"></div>`,
                iconSize: [14, 14],
                iconAnchor: [7, 7]
            });
        };

        const icons = {
            'POOL': createIcon('#64748b'),
            'PABRIK': createIcon('#10b981'),
            'DEPO': createIcon('#f43f5e'),
            'SPBU': createIcon('#f97316'),
            'DEFAULT': createIcon('#0f172a')
        };

        // Render Titik Master Rute
        const routePoints = @json($items ?? []);
        routePoints.forEach(function(item) {
            const p = item.point;
            if (p.drv_latitude && p.drv_longitude) {
                const latlng = [p.drv_latitude, p.drv_longitude];
                const markerIcon = icons[p.drv_codedesc] || icons['DEFAULT'];
                
                L.marker(latlng, { icon: markerIcon })
                    .bindPopup(`<b>${p.drv_name}</b><br>${p.drv_codedesc}`)
                    .addTo(map);
                
                bounds.extend(latlng);
                pointCount++;
            }
        });

        let trackingPolyline = null;
        let startMarker = null;
        let endMarker = null;

        const drawTrackingLine = (trackingData) => {
            // Hapus line lama jika ada
            if (trackingPolyline) { map.removeLayer(trackingPolyline); }
            if (startMarker) { map.removeLayer(startMarker); }
            if (endMarker) { map.removeLayer(endMarker); }

            if (trackingData.length > 0) {
                const latlngs = trackingData.map(t => [parseFloat(t.lat), parseFloat(t.lng)]);
                
                // Gambar polyline
                trackingPolyline = L.polyline(latlngs, {
                    color: '#3b82f6', // blue-500
                    weight: 4,
                    opacity: 0.8,
                    smoothFactor: 1
                }).addTo(map);
                
                bounds.extend(trackingPolyline.getBounds());

                // Tambahkan marker awal dan akhir dari GPS
                const startPoint = latlngs[0];
                const endPoint = latlngs[latlngs.length - 1];

                startMarker = L.circleMarker(startPoint, { color: '#22c55e', fillColor: '#22c55e', fillOpacity: 1, radius: 5 })
                    .bindPopup('Start GPS')
                    .addTo(map);
                    
                endMarker = L.circleMarker(endPoint, { color: '#ef4444', fillColor: '#ef4444', fillOpacity: 1, radius: 5 })
                    .bindPopup('Lokasi Terakhir')
                    .addTo(map);
            }
        };

        // Initial draw dari data blade
        const initialTrackingData = @json($trackingPoints);
        drawTrackingLine(initialTrackingData);
        if (initialTrackingData.length > 0) {
            pointCount += initialTrackingData.length;
        }

        // Sesuaikan view peta
        if (pointCount > 0) {
            map.fitBounds(bounds, { padding: [30, 30] });
        } else {
            // Default center jika kosong (Indonesia)
            map.setView([-2.5489, 118.0149], 5);
        }

        // --- Auto Refresh Logic ---
        // Fetch setiap 60 detik (60000ms) untuk auto-update
        const spkId = {{ $spk->id }};
        const fetchTrackingData = async () => {
            try {
                const response = await fetch(`{{ url('driver-hub/trips') }}/${spkId}/tracking-data`);
                if (response.ok) {
                    const data = await response.json();
                    if (data && data.length > 0) {
                        drawTrackingLine(data);
                    }
                }
            } catch (error) {
                console.error("Gagal refresh tracking data", error);
            }
        };

        setInterval(fetchTrackingData, 60000);
    });
</script>
@endsection
