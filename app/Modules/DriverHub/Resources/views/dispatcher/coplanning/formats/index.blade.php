@extends('driver_hub::dispatcher.layout')
@php $currentFormatLabel = $isUnassigned ? 'Direncanakan — Belum Ditempatkan' : ($formats[$formatCode] ?? $formatCode); @endphp
@section('title', 'Format CO Planning')
@section('page_title', 'Format Olahan: ' . $currentFormatLabel)
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span>
    <a href="{{ route('driver-hub.web.coplanning.index') }}" class="hover:text-ink-900">CO Planning</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Format Olahan</span>
@endsection

@section('content')

@php
    $clientJson = json_encode($clientOptions);
    $routeVehicleJson = json_encode($routeVehicleOptions);
    $vehicleJson = json_encode($vehicleOptions);
    $driverJson = json_encode($driverOptions);
    $helperJson = json_encode($helperOptions);

    $batchOptions = [];
    $selectedBatchLabel = '';
    if (isset($batches) && $batches->isNotEmpty()) {
        $batchOptions = $batches->map(function($b) {
            $label = $b->drv_batch_code;
            if ($b->drv_period_start && $b->drv_period_end) {
                $label .= ' (' . $b->drv_period_start->format('d/m') . '–' . $b->drv_period_end->format('d/m') . ')';
            }
            return ['id' => $b->id, 'label' => $label];
        })->values()->all();
        
        if (isset($batch) && $batch) {
            $selectedBatchLabel = $batch->drv_batch_code;
            if ($batch->drv_period_start && $batch->drv_period_end) {
                $selectedBatchLabel .= ' (' . $batch->drv_period_start->format('d/m') . '–' . $batch->drv_period_end->format('d/m') . ')';
            }
        }
    }
    $batchJson = json_encode($batchOptions);
@endphp

{{-- ===== SWITCHER BATCH — semua panel & tabel di bawah scoped ke batch ini ===== --}}
@if ($batches->isNotEmpty())
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <form id="batch-form" method="GET" action="{{ route('driver-hub.web.coplanning.formats.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="format_code" value="{{ $formatCode }}">
            <label class="text-sm text-ink-600 flex items-center gap-1.5">
                <svg class="w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
                Batch:
            </label>
            <div class="relative w-[28rem]" x-data="batchCombo({{ $batchJson }}, '{{ $batch?->id }}', '{{ addslashes($selectedBatchLabel) }}')" @click.outside="open = false" @scroll.window="open = false">
                <input type="hidden" name="batch" :value="selectedId">
                <input type="text" x-model="q" @focus="openDropdown($el)" placeholder="Cari batch…"
                       class="w-full border border-ink-200 rounded-lg px-3 py-1.5 text-sm font-mono focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                <div x-show="open" x-cloak :style="{ top: dropdownTop + 'px', left: dropdownLeft + 'px' }" class="fixed z-50 w-[28rem] max-h-56 overflow-y-auto bg-white border border-ink-200 rounded-lg shadow-lg">
                    <template x-for="d in filtered" :key="d.id">
                        <div @click="pick(d)" class="px-3 py-2 text-sm hover:bg-brand-50 cursor-pointer font-mono" x-text="d.label"></div>
                    </template>
                </div>
            </div>
        </form>

        <a href="{{ route('driver-hub.web.coplanning.formats.export', array_filter(['format_code' => $formatCode, 'batch' => $batch?->id])) }}"
           class="bg-white border border-ink-200 hover:bg-ink-50 text-ink-700 text-xs font-semibold px-3.5 py-1.5 rounded-lg flex items-center gap-1.5 shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Export Semua Format ke Excel
        </a>
    </div>
@endif

{{-- ===== SWITCHER FORMAT (grid rapi, dengan jumlah baris per format) ===== --}}
<div class="mb-5 grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2">
    <a href="{{ route('driver-hub.web.coplanning.formats.index', array_filter(['format_code' => \App\Modules\DriverHub\Http\Controllers\Web\CoPlanningController::UNASSIGNED_PSEUDO_FORMAT, 'batch' => $batch?->id])) }}"
       class="flex flex-col items-center justify-center text-center gap-0.5 px-2 py-2.5 rounded-xl border text-xs font-medium transition-colors
              {{ $isUnassigned
                    ? 'bg-sky-600 border-sky-600 text-white shadow-brand'
                    : 'bg-white border-dashed border-sky-300 text-sky-700 hover:border-sky-400' }}">
        <span class="leading-tight">Direncanakan</span>
        <span class="text-[10px] {{ $isUnassigned ? 'text-sky-100' : 'text-sky-400' }}">{{ (int) ($formatTotals[\App\Modules\DriverHub\Http\Controllers\Web\CoPlanningController::UNASSIGNED_PSEUDO_FORMAT] ?? 0) }} baris</span>
    </a>
    @foreach ($formats as $code => $label)
        <a href="{{ route('driver-hub.web.coplanning.formats.index', array_filter(['format_code' => $code, 'batch' => $batch?->id])) }}"
           class="flex flex-col items-center justify-center text-center gap-0.5 px-2 py-2.5 rounded-xl border text-xs font-medium transition-colors
                  {{ $code === $formatCode
                        ? 'bg-brand-600 border-brand-600 text-white shadow-brand'
                        : 'bg-white border-ink-200 text-ink-600 hover:border-brand-300 hover:text-brand-700' }}">
            <span class="leading-tight">{{ $label }}</span>
            <span class="text-[10px] {{ $code === $formatCode ? 'text-brand-100' : 'text-ink-400' }}">{{ (int) ($formatTotals[$code] ?? 0) }} baris</span>
        </a>
    @endforeach
</div>

<div x-data="formatGrid(
        @js($driverCoverage['drivers']), @js($rows->pluck('drv_driver_code')->all()),
        @js($vehicleCoverage['vehicles']), @js($rows->pluck('drv_vehicle_code')->all()),
        @js($helperCoverage['helpers']), @js($rows->pluck('drv_helper_code')->all())
    )">

<div class="mb-6 grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
    <div class="bg-white rounded-2xl border border-ink-200 shadow-soft p-5">
        <h3 class="text-sm font-semibold text-ink-900 mb-3 flex items-center gap-1.5">
            <svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
            Jumlah Rute per Driver
        </h3>
        <div class="flex items-center gap-2 mb-2 border border-ink-200 rounded-lg px-3 py-1.5 focus-within:border-brand-300 focus-within:ring-1 focus-within:ring-brand-100">
            <svg class="shrink-0 text-ink-400" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
            <input type="text" x-model="driverSearch" placeholder="Cari nama driver…"
                   class="w-full min-w-0 text-xs outline-none bg-transparent">
        </div>
        <p class="text-[11px] text-ink-400 mb-1.5">Diurutkan dari yang paling sering dipakai.</p>
        <div class="max-h-56 overflow-y-auto divide-y divide-ink-100">
            <template x-for="d in driversSorted" :key="d.id">
                <div class="flex items-center justify-between py-1.5 text-sm">
                    <span class="text-ink-700" x-text="d.name"></span>
                    <span class="font-mono font-semibold text-xs px-2 py-0.5 rounded-full"
                          :class="(liveCounts[d.id] || 0) === 0 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-700'"
                          x-text="liveCounts[d.id] || 0"></span>
                </div>
            </template>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-ink-200 shadow-soft p-5">
        <h3 class="text-sm font-semibold text-ink-900 mb-3 flex items-center gap-1.5">
            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 17h8m-8 0a2 2 0 11-4 0m4 0a2 2 0 10-4 0m12 0a2 2 0 11-4 0m4 0a2 2 0 10-4 0M3 17V9l2-5h10l4 5v8m-16 0h2m14 0h-2M5 9h14"/></svg>
            Jumlah Rute per Vehicle
        </h3>
        <div class="flex items-center gap-2 mb-2 border border-ink-200 rounded-lg px-3 py-1.5 focus-within:border-amber-300 focus-within:ring-1 focus-within:ring-amber-100">
            <svg class="shrink-0 text-ink-400" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
            <input type="text" x-model="vehicleUsedSearch" placeholder="Cari nomor polisi…"
                   class="w-full min-w-0 text-xs outline-none bg-transparent">
        </div>
        <p class="text-[11px] text-ink-400 mb-1.5">Diurutkan dari yang paling sering dipakai.</p>
        <div class="max-h-56 overflow-y-auto divide-y divide-ink-100">
            <template x-for="v in vehiclesSorted" :key="v.id">
                <div class="flex items-center justify-between py-1.5 text-sm">
                    <span class="text-ink-700" x-text="v.name"></span>
                    <span class="font-mono font-semibold text-xs px-2 py-0.5 rounded-full"
                          :class="(liveVehicleCounts[v.id] || 0) === 0 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-700'"
                          x-text="liveVehicleCounts[v.id] || 0"></span>
                </div>
            </template>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-ink-200 shadow-soft p-5">
        <h3 class="text-sm font-semibold text-ink-900 mb-3 flex items-center gap-1.5">
            <svg class="w-4 h-4 text-violet-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            Jumlah Rute per Helper
        </h3>
        <div class="flex items-center gap-2 mb-2 border border-ink-200 rounded-lg px-3 py-1.5 focus-within:border-violet-300 focus-within:ring-1 focus-within:ring-violet-100">
            <svg class="shrink-0 text-ink-400" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
            <input type="text" x-model="helperSearch" placeholder="Cari nama helper…"
                   class="w-full min-w-0 text-xs outline-none bg-transparent">
        </div>
        <p class="text-[11px] text-ink-400 mb-1.5">Diurutkan dari yang paling sering dipakai.</p>
        <div class="max-h-56 overflow-y-auto divide-y divide-ink-100">
            <template x-for="h in helpersSorted" :key="h.id">
                <div class="flex items-center justify-between py-1.5 text-sm">
                    <span class="text-ink-700" x-text="h.name"></span>
                    <span class="font-mono font-semibold text-xs px-2 py-0.5 rounded-full"
                          :class="(liveHelperCounts[h.id] || 0) === 0 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-700'"
                          x-text="liveHelperCounts[h.id] || 0"></span>
                </div>
            </template>
        </div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-ink-200 shadow-soft overflow-hidden">
    <header class="px-5 py-4 border-b border-ink-200 flex flex-wrap items-center justify-between gap-3">
        <h3 class="font-semibold text-ink-900 flex items-center gap-1.5">
            <svg class="w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            {{ $currentFormatLabel }}
        </h3>
        <div class="flex items-center gap-2">
            <p class="text-xs text-ink-500 bg-ink-50 px-2.5 py-1 rounded-full">
                {{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} dari {{ $rows->total() }}
            </p>
            @if (! $rows->isEmpty())
                <button type="submit" form="bulk-edit-form"
                        class="bg-gradient-to-br from-brand-500 to-brand-600 hover:from-brand-600 hover:to-brand-700 text-white text-xs font-semibold px-3.5 py-1.5 rounded-lg shadow-brand flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Simpan Semua Perubahan
                </button>
            @endif
        </div>
    </header>

    @if ($rows->isEmpty())
        <div class="p-16 text-center text-ink-400">
            <svg class="w-10 h-10 mx-auto mb-2 text-ink-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            <p class="text-sm">Belum ada baris yang diolah ke format ini.</p>
            @if ($isUnassigned)
                <p class="text-xs mt-1">Buka halaman Data Baris, pilih baris, lalu klik "Rencanakan..." untuk mulai isi Driver/Vehicle/Helper/dll.</p>
            @else
                <p class="text-xs mt-1">Buka batch import lalu tarik baris ke kotak "{{ $currentFormatLabel }}".</p>
            @endif
        </div>
    @else
    <p class="px-5 pt-3 text-xs text-ink-500 bg-sky-50 border-b border-sky-100 py-2 flex items-center gap-1.5">
        <svg class="w-3.5 h-3.5 text-sky-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        Isi langsung di tabel seperti Excel — semua baris bisa diedit bersamaan, lalu klik "Simpan Semua Perubahan" sekali untuk menyimpan semuanya.
    </p>
    <form id="bulk-edit-form" method="POST" action="{{ route('driver-hub.web.coplanning.formats.bulk-update') }}">
        @csrf
        <input type="hidden" name="format_code" value="{{ $formatCode }}">
        <input type="hidden" name="batch" value="{{ $batch?->id }}">
        <div class="overflow-x-auto">
            <table class="min-w-max text-sm">
                <thead class="bg-ink-50 text-ink-600 text-xs uppercase tracking-wide sticky top-0 z-[1]">
                    <tr>
                        <th class="px-3 py-2.5 text-left whitespace-nowrap">Co</th>
                        <th class="px-3 py-2.5 text-left whitespace-nowrap">Client</th>
                        <th class="px-3 py-2.5 text-left whitespace-nowrap">Date</th>
                        <th class="px-3 py-2.5 text-left whitespace-nowrap">Product</th>
                        <th class="px-3 py-2.5 text-left whitespace-nowrap">From</th>
                        <th class="px-3 py-2.5 text-left whitespace-nowrap">To</th>
                        <th class="px-3 py-2.5 text-left whitespace-nowrap">Route Vehicle</th>
                        <th class="px-3 py-2.5 text-right whitespace-nowrap">Qty</th>
                        <th class="px-3 py-2.5 text-left whitespace-nowrap">Vehicle</th>
                        <th class="px-3 py-2.5 text-left whitespace-nowrap">Driver</th>
                        <th class="px-3 py-2.5 text-left whitespace-nowrap">Helper</th>
                        <th class="px-3 py-2.5 text-left whitespace-nowrap">Window</th>
                        <th class="px-3 py-2.5 text-left whitespace-nowrap">Week</th>
                        <th class="px-3 py-2.5 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                    @foreach ($rows as $i => $r)
                        @php $incomplete = ! $r->drv_client_code || ! $r->drv_driver_code || ! $r->drv_vehicle_code; @endphp
                        <tr class="odd:bg-white even:bg-ink-50/30 border-l-4 {{ $incomplete ? 'border-amber-300' : 'border-transparent' }}" id="row-{{ $r->id }}">
                            <td class="px-3 py-2">
                                <input type="hidden" name="rows[{{ $i }}][id]" value="{{ $r->id }}">
                                <input type="text" name="rows[{{ $i }}][drv_co]" value="{{ $r->drv_co }}"
                                       class="w-32 font-mono text-xs border border-ink-200 rounded-md px-2 py-1.5 focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                            </td>
                            <td class="px-3 py-2">
                                <div class="relative w-52" x-data="masterCombo({{ $clientJson }}, '{{ $r->drv_client_code }}', '{{ addslashes((string) $r->drv_client_name) }}')" @click.outside="open = false" @scroll.window="open = false">
                                    <input type="hidden" name="rows[{{ $i }}][drv_client_code]" :value="selectedId">
                                    <input type="hidden" name="rows[{{ $i }}][drv_client_name]" :value="selectedLabel">
                                    <input type="text" x-model="q" @focus="openDropdown($el)" placeholder="Pilih client…"
                                           class="w-full border border-ink-200 rounded-md px-2 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                                    <div x-show="open" x-cloak :style="{ top: dropdownTop + 'px', left: dropdownLeft + 'px' }" class="fixed z-50 w-72 max-h-56 overflow-y-auto bg-white border border-ink-200 rounded-lg shadow-lg">
                                        <template x-for="d in filtered" :key="d.id">
                                            <div @click="pick(d)" class="px-3 py-1.5 text-sm hover:bg-brand-50 cursor-pointer" x-text="d.label"></div>
                                        </template>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2">
                                @php
                                    $dateIso = '';
                                    if ($r->drv_date) {
                                        try {
                                            $dateIso = \Carbon\Carbon::createFromFormat('d/m/Y', trim($r->drv_date))->format('Y-m-d');
                                        } catch (\Throwable $e) {
                                            $dateIso = '';
                                        }
                                    }
                                @endphp
                                <input type="date" name="rows[{{ $i }}][drv_date]" value="{{ $dateIso }}"
                                       class="w-36 border border-ink-200 rounded-md px-2 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" name="rows[{{ $i }}][drv_product]" value="{{ $r->drv_product }}"
                                       class="w-56 border border-ink-200 rounded-md px-2 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" name="rows[{{ $i }}][drv_from]" value="{{ $r->drv_from }}"
                                       class="w-44 border border-ink-200 rounded-md px-2 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" name="rows[{{ $i }}][drv_to]" value="{{ $r->drv_to }}"
                                       class="w-44 border border-ink-200 rounded-md px-2 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                            </td>
                            <td class="px-3 py-2">
                                <div class="relative w-[28rem]" x-data="masterCombo({{ $routeVehicleJson }}, '{{ $r->drv_route_vehicle_code }}', '{{ addslashes((string) $r->drv_route_vehicle_name) }}')" @click.outside="open = false" @scroll.window="open = false">
                                    <input type="hidden" name="rows[{{ $i }}][drv_route_vehicle_code]" :value="selectedId">
                                    <input type="hidden" name="rows[{{ $i }}][drv_route_vehicle_name]" :value="selectedLabel">
                                    <input type="text" x-model="q" @focus="openDropdown($el)" placeholder="Pilih route vehicle…"
                                           class="w-full border border-ink-200 rounded-md px-2 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                                    <div x-show="open" x-cloak :style="{ top: dropdownTop + 'px', left: dropdownLeft + 'px' }" class="fixed z-50 w-[32rem] max-h-56 overflow-y-auto bg-white border border-ink-200 rounded-lg shadow-lg">
                                        <template x-for="d in filtered" :key="d.id">
                                            <div @click="pick(d)" class="px-3 py-1.5 text-sm hover:bg-brand-50 cursor-pointer" x-text="d.label"></div>
                                        </template>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" name="rows[{{ $i }}][drv_qty]" value="{{ $r->drv_qty }}"
                                       class="w-24 text-right border border-ink-200 rounded-md px-2 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                            </td>
                            <td class="px-3 py-2">
                                <div class="relative w-52" x-data="masterCombo({{ $vehicleJson }}, '{{ $r->drv_vehicle_code }}', '{{ addslashes((string) $r->drv_vehicle_name) }}')" @click.outside="open = false" @scroll.window="open = false">
                                    <input type="hidden" name="rows[{{ $i }}][drv_vehicle_code]" :value="selectedId">
                                    <input type="hidden" name="rows[{{ $i }}][drv_vehicle_name]" :value="selectedLabel">
                                    <input type="text" x-model="q" @focus="openDropdown($el)" placeholder="Pilih kendaraan…"
                                           class="w-full border border-ink-200 rounded-md px-2 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                                    <div x-show="open" x-cloak :style="{ top: dropdownTop + 'px', left: dropdownLeft + 'px' }" class="fixed z-50 w-72 max-h-56 overflow-y-auto bg-white border border-ink-200 rounded-lg shadow-lg">
                                        <template x-for="d in filtered" :key="d.id">
                                            <div @click="pick(d); rowVehicle[{{ $i }}] = d.id" class="px-3 py-1.5 text-sm hover:bg-brand-50 cursor-pointer" x-text="d.label"></div>
                                        </template>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2">
                                <div class="relative w-52" x-data="masterCombo({{ $driverJson }}, '{{ $r->drv_driver_code }}', '{{ addslashes((string) $r->drv_driver_name) }}')" @click.outside="open = false" @scroll.window="open = false">
                                    <input type="hidden" name="rows[{{ $i }}][drv_driver_code]" :value="selectedId">
                                    <input type="hidden" name="rows[{{ $i }}][drv_driver_name]" :value="selectedLabel">
                                    <input type="text" x-model="q" @focus="openDropdown($el)" placeholder="Pilih driver…"
                                           class="w-full border border-ink-200 rounded-md px-2 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                                    <div x-show="open" x-cloak :style="{ top: dropdownTop + 'px', left: dropdownLeft + 'px' }" class="fixed z-50 w-72 max-h-56 overflow-y-auto bg-white border border-ink-200 rounded-lg shadow-lg">
                                        <template x-for="d in filtered" :key="d.id">
                                            <div @click="pick(d); rowDriver[{{ $i }}] = d.id" class="px-3 py-1.5 text-sm hover:bg-brand-50 cursor-pointer" x-text="d.label"></div>
                                        </template>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2">
                                <div class="relative w-52" x-data="masterCombo({{ $helperJson }}, '{{ $r->drv_helper_code }}', '{{ addslashes((string) $r->drv_helper_name) }}')" @click.outside="open = false" @scroll.window="open = false">
                                    <input type="hidden" name="rows[{{ $i }}][drv_helper_code]" :value="selectedId">
                                    <input type="hidden" name="rows[{{ $i }}][drv_helper_name]" :value="selectedLabel">
                                    <input type="text" x-model="q" @focus="openDropdown($el)" placeholder="Pilih helper…"
                                           class="w-full border border-ink-200 rounded-md px-2 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                                    <div x-show="open" x-cloak :style="{ top: dropdownTop + 'px', left: dropdownLeft + 'px' }" class="fixed z-50 w-72 max-h-56 overflow-y-auto bg-white border border-ink-200 rounded-lg shadow-lg">
                                        <template x-for="d in filtered" :key="d.id">
                                            <div @click="pick(d); rowHelper[{{ $i }}] = d.id" class="px-3 py-1.5 text-sm hover:bg-brand-50 cursor-pointer" x-text="d.label"></div>
                                        </template>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" name="rows[{{ $i }}][drv_window]" value="{{ $r->drv_window }}"
                                       class="w-28 border border-ink-200 rounded-md px-2 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" name="rows[{{ $i }}][drv_week]" value="{{ $r->drv_week }}"
                                       class="w-24 border border-ink-200 rounded-md px-2 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                            </td>
                            <td class="px-3 py-2 text-center whitespace-nowrap">
                                <button type="button" onclick="deleteFormatRow({{ $r->id }})"
                                        class="px-2 py-1 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-medium transition-colors">Hapus</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </form>

    <div class="px-5 py-3 border-t border-ink-100 bg-ink-50/60">
        {{ $rows->links() }}
    </div>
    @endif
</div>

</div>{{-- /x-data="formatGrid(...)" --}}

@endsection

@push('scripts')
@include('driver_hub::dispatcher.coplanning.partials.master-combo-script')
<script>
    /**
     * Panel "Jumlah Rute per Driver/Vehicle/Helper" harus ikut berubah
     * begitu dispatcher ganti pilihan di tabel, WALAU belum diklik "Simpan
     * Semua Perubahan". `baseline` (dari server) = jumlah rute di luar
     * baris yang sedang tampil di halaman ini; rowDriver/rowVehicle/
     * rowHelper = pilihan saat ini per baris (reaktif, diisi combobox) —
     * liveCounts gabungkan keduanya tiap kali berubah. Ketiganya polanya
     * identik, cuma beda sumber datanya.
     */
    function formatGrid(drivers, rowDriverInit, vehicles, rowVehicleInit, helpers, rowHelperInit) {
        return {
            drivers: drivers,
            rowDriver: rowDriverInit,
            driverSearch: '',
            get liveCounts() {
                const counts = {};
                for (const d of this.drivers) counts[d.id] = d.baseline;
                for (const rd of this.rowDriver) {
                    if (rd) counts[rd] = (counts[rd] || 0) + 1;
                }
                return counts;
            },
            get driversSorted() {
                const s = this.driverSearch.trim().toLowerCase();
                const list = s ? this.drivers.filter(d => d.name.toLowerCase().includes(s)) : this.drivers;
                return [...list].sort((a, b) => (this.liveCounts[b.id] || 0) - (this.liveCounts[a.id] || 0));
            },

            vehicles: vehicles,
            rowVehicle: rowVehicleInit,
            vehicleUsedSearch: '',
            get liveVehicleCounts() {
                const counts = {};
                for (const v of this.vehicles) counts[v.id] = v.baseline;
                for (const rv of this.rowVehicle) {
                    if (rv) counts[rv] = (counts[rv] || 0) + 1;
                }
                return counts;
            },
            get vehiclesSorted() {
                const s = this.vehicleUsedSearch.trim().toLowerCase();
                const list = s ? this.vehicles.filter(v => v.name.toLowerCase().includes(s)) : this.vehicles;
                return [...list].sort((a, b) => (this.liveVehicleCounts[b.id] || 0) - (this.liveVehicleCounts[a.id] || 0));
            },

            helpers: helpers,
            rowHelper: rowHelperInit,
            helperSearch: '',
            get liveHelperCounts() {
                const counts = {};
                for (const h of this.helpers) counts[h.id] = h.baseline;
                for (const rh of this.rowHelper) {
                    if (rh) counts[rh] = (counts[rh] || 0) + 1;
                }
                return counts;
            },
            get helpersSorted() {
                const s = this.helperSearch.trim().toLowerCase();
                const list = s ? this.helpers.filter(h => h.name.toLowerCase().includes(s)) : this.helpers;
                return [...list].sort((a, b) => (this.liveHelperCounts[b.id] || 0) - (this.liveHelperCounts[a.id] || 0));
            },
        };
    }

    /**
     * Dropdown-nya sengaja position:fixed (bukan absolute) + top/left
     * dihitung dari getBoundingClientRect() saat fokus — supaya lolos dari
     * clipping div "overflow-x-auto" pembungkus tabel (kalau absolute, z-index
     * berapa pun tetap ke-crop sama overflow ancestor-nya). Ditutup otomatis
     * kalau halaman di-scroll (@scroll.window) karena posisi fixed itu tidak
     * ikut bergeser mengikuti input begitu discroll.
     */
    function batchCombo(all, initId, initLabel) {
        return {
            q: initLabel || '',
            open: false,
            selectedId: initId || '',
            selectedLabel: initLabel || '',
            all: all,
            dropdownTop: 0,
            dropdownLeft: 0,
            get filtered() {
                const s = this.q.trim().toLowerCase();
                if (!s) return this.all.slice(0, 50);
                return this.all.filter(d => d.label.toLowerCase().includes(s)).slice(0, 50);
            },
            openDropdown(el) {
                const r = el.getBoundingClientRect();
                this.dropdownTop = r.bottom + 4;
                this.dropdownLeft = r.left;
                this.open = true;
                setTimeout(() => el.select(), 50);
            },
            pick(d) {
                this.selectedId = d.id;
                this.selectedLabel = d.label;
                this.q = d.label;
                this.open = false;
                document.getElementById('batch-form').submit();
            },
        };
    }

    async function deleteFormatRow(id) {
        if (!confirm('Hapus baris ini dari format?')) return;
        try {
            const response = await fetch(`{{ url('driver-hub/coplanning-formats') }}/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
            });
            if (!response.ok) {
                alert('Gagal menghapus baris.');
                return;
            }
            document.getElementById(`row-${id}`)?.remove();
        } catch (err) {
            console.error(err);
            alert('Terjadi kesalahan jaringan.');
        }
    }
</script>
@endpush
