@extends('driver_hub::dispatcher.layout')
@section('title', 'CO Planning — ' . $batch->drv_batch_code)
@section('page_title', 'Detail Batch Import')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span>
    <a href="{{ route('driver-hub.web.coplanning.index') }}" class="hover:text-ink-900">CO Planning</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700 font-mono">{{ $batch->drv_batch_code }}</span>
@endsection

@section('content')

@php
    $clientJson = json_encode($clientOptions);
    $routeVehicleJson = json_encode($routeVehicleOptions);
    $vehicleJson = json_encode($vehicleOptions);
    $driverJson = json_encode($driverOptions);
    $helperJson = json_encode($helperOptions);

    // Data buat pre-fill modal "Rencanakan" kalau dispatcher pilih 1 baris
    // yang SUDAH punya rencana (bukan cuma bulk-assign ke baris baru) —
    // keyed by drv_coplan_d_id supaya gampang dicari di JS via `selected[0]`.
    $planInitMap = $pulledMap->mapWithKeys(function ($a, $detailId) {
        $dateIso = '';
        if ($a->drv_date) {
            try {
                $dateIso = \Carbon\Carbon::createFromFormat('d/m/Y', trim($a->drv_date))->format('Y-m-d');
            } catch (\Throwable $e) {
                $dateIso = '';
            }
        }
        return [$detailId => [
            'drv_client_code'        => (string) $a->drv_client_code,
            'drv_client_name'        => (string) $a->drv_client_name,
            'drv_route_vehicle_code' => (string) $a->drv_route_vehicle_code,
            'drv_route_vehicle_name' => (string) $a->drv_route_vehicle_name,
            'drv_vehicle_code'       => (string) $a->drv_vehicle_code,
            'drv_vehicle_name'       => (string) $a->drv_vehicle_name,
            'drv_driver_code'        => (string) $a->drv_driver_code,
            'drv_driver_name'        => (string) $a->drv_driver_name,
            'drv_helper_code'        => (string) $a->drv_helper_code,
            'drv_helper_name'        => (string) $a->drv_helper_name,
            'drv_date'               => $dateIso,
            'drv_product'            => (string) $a->drv_product,
            'drv_from'               => (string) $a->drv_from,
            'drv_to'                 => (string) $a->drv_to,
            'drv_qty'                => $a->drv_qty !== null ? (string) $a->drv_qty : '',
            'drv_window'             => (string) $a->drv_window,
            'drv_week'               => (string) $a->drv_week,
        ]];
    });
@endphp

{{-- ===== HERO SUMMARY ===== --}}
<section class="mb-5 rounded-2xl bg-gradient-to-br from-ink-900 via-ink-800 to-brand-700 text-white p-5 sm:p-6 shadow-pop relative overflow-hidden">
    <div class="absolute -right-10 -top-10 w-48 h-48 rounded-full bg-brand-500/20 blur-3xl"></div>
    <div class="absolute -left-16 -bottom-16 w-56 h-56 rounded-full bg-white/5 blur-3xl"></div>
    <div class="relative grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="sm:col-span-2">
            <p class="text-xs uppercase tracking-widest text-brand-200 font-semibold flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
                Kode Batch
            </p>
            <h2 class="mt-1 text-2xl font-bold font-mono break-all">{{ $batch->drv_batch_code }}</h2>
            <p class="mt-2 text-sm text-ink-200 flex items-center gap-1.5">
                <svg class="w-4 h-4 text-ink-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 4h6m2 5H7a2 2 0 01-2-2V4a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V20a2 2 0 01-2 2z"/></svg>
                {{ $batch->drv_file_name ?: '—' }}
            </p>
            @if ($batch->drv_period_start && $batch->drv_period_end)
                <p class="mt-1 text-sm text-ink-200 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-ink-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    Periode {{ $batch->drv_period_start->format('d M Y') }} – {{ $batch->drv_period_end->format('d M Y') }}
                </p>
            @endif
        </div>
        <div class="flex sm:flex-col sm:items-end justify-between sm:justify-center gap-1 text-sm text-ink-200">
            <p class="flex items-center gap-1.5"><span class="text-ink-400">Total baris</span> <span class="font-semibold text-white">{{ number_format($batch->drv_total_rows) }}</span></p>
            <p class="flex items-center gap-1.5"><span class="text-ink-400">Diimpor oleh</span> <span class="font-semibold text-white">{{ $batch->rec_usercreated ?: '—' }}</span></p>
            <p class="flex items-center gap-1.5"><span class="text-ink-400">Tanggal</span> <span class="font-semibold text-white">{{ $batch->rec_datecreated?->wib()->format('d M Y H:i') ?: '—' }}</span></p>
        </div>
    </div>
</section>

<div x-data="coplanDnD(@js($formats), @js($planInitMap))">

    {{-- ===== TOOLBAR AKSI MASSAL — muncul begitu ada baris terpilih ===== --}}
    <div x-show="selected.length > 0" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="sticky top-2 z-20 mb-4 bg-gradient-to-r from-ink-900 to-ink-800 text-white rounded-xl px-4 py-3 shadow-pop ring-1 ring-white/10 flex flex-wrap items-center gap-2">
        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-brand-500 text-xs font-bold" x-text="selected.length"></span>
        <span class="text-sm font-medium mr-1">baris dipilih:</span>
        <button type="button" @click="openPlanModal()"
                class="bg-sky-500 hover:bg-sky-400 text-white text-xs font-semibold px-3 py-1.5 rounded-lg whitespace-nowrap transition-colors flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            Rencanakan...
        </button>
        <template x-for="[code, label] in Object.entries(formats)" :key="code">
            <button type="button" @click="pullSelected(code)"
                    class="bg-white/10 hover:bg-brand-500 hover:shadow-brand text-white text-xs font-medium px-3 py-1.5 rounded-lg whitespace-nowrap transition-colors"
                    x-text="'→ ' + label"></button>
        </template>
        <button type="button" @click="selected = []" class="ml-auto text-white/60 hover:text-white text-xs flex items-center gap-1">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            Batal pilih
        </button>
    </div>

    {{-- ===== MODAL "RENCANAKAN" — isi Driver/Vehicle/Helper/dll ke semua baris terpilih sekaligus =====
         `<template x-if>` (bukan x-show) SENGAJA dipakai — supaya tiap kali modal dibuka, seluruh isinya
         (termasuk masterCombo() nested di tiap field) di-buat ULANG dari nol dan baca `planInit` yang
         terbaru. Kalau baris terpilih cuma 1 dan sudah punya rencana, field-nya otomatis ke-isi nilai
         yang sudah ada (bukan kosong) — kalau lebih dari 1 baris, tetap kosong (mode bulk-assign nilai baru). ===== --}}
    <template x-if="showPlanModal">
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-ink-900/50" @click="showPlanModal = false"></div>
        <div class="relative bg-white rounded-2xl shadow-pop w-full max-w-3xl max-h-[90vh] overflow-y-auto">
            <form @submit.prevent="submitPlan()" x-ref="planForm">
                <div class="px-5 py-4 border-b border-ink-200 flex items-center justify-between">
                    <div>
                        <h3 class="font-semibold text-ink-900">Rencanakan Baris Terpilih</h3>
                        <p class="text-xs text-ink-500 mt-0.5">
                            <span x-text="selected.length"></span> baris dipilih —
                            <span x-show="Object.keys(planInit).length">field terisi dari rencana baris ini, ubah kalau perlu.</span>
                            <span x-show="!Object.keys(planInit).length">kosongkan field yang tidak mau diubah, nilai lama akan tetap.</span>
                        </p>
                    </div>
                    <button type="button" @click="showPlanModal = false" class="text-ink-400 hover:text-ink-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-ink-600 mb-1">Client</label>
                        <div class="relative" x-data="masterCombo({{ $clientJson }}, planInit.drv_client_code || '', planInit.drv_client_name || '')" @click.outside="open = false" @scroll.window="open = false">
                            <input type="hidden" name="drv_client_code" :value="selectedId">
                            <input type="hidden" name="drv_client_name" :value="selectedLabel">
                            <input type="text" x-model="q" @focus="openDropdown($el)" placeholder="Pilih client…"
                                   class="w-full border border-ink-200 rounded-md px-2.5 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                            <div x-show="open" x-cloak :style="{ top: dropdownTop + 'px', left: dropdownLeft + 'px' }" class="fixed z-[60] w-72 max-h-56 overflow-y-auto bg-white border border-ink-200 rounded-lg shadow-lg">
                                <template x-for="d in filtered" :key="d.id">
                                    <div @click="pick(d)" class="px-3 py-1.5 text-sm hover:bg-brand-50 cursor-pointer" x-text="d.label"></div>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600 mb-1">Route Vehicle</label>
                        <div class="relative" x-data="masterCombo({{ $routeVehicleJson }}, planInit.drv_route_vehicle_code || '', planInit.drv_route_vehicle_name || '')" @click.outside="open = false" @scroll.window="open = false">
                            <input type="hidden" name="drv_route_vehicle_code" :value="selectedId">
                            <input type="hidden" name="drv_route_vehicle_name" :value="selectedLabel">
                            <input type="text" x-model="q" @focus="openDropdown($el)" placeholder="Pilih route vehicle…"
                                   class="w-full border border-ink-200 rounded-md px-2.5 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                            <div x-show="open" x-cloak :style="{ top: dropdownTop + 'px', left: dropdownLeft + 'px' }" class="fixed z-[60] w-96 max-h-56 overflow-y-auto bg-white border border-ink-200 rounded-lg shadow-lg">
                                <template x-for="d in filtered" :key="d.id">
                                    <div @click="pick(d)" class="px-3 py-1.5 text-sm hover:bg-brand-50 cursor-pointer" x-text="d.label"></div>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600 mb-1">Vehicle</label>
                        <div class="relative" x-data="masterCombo({{ $vehicleJson }}, planInit.drv_vehicle_code || '', planInit.drv_vehicle_name || '')" @click.outside="open = false" @scroll.window="open = false">
                            <input type="hidden" name="drv_vehicle_code" :value="selectedId">
                            <input type="hidden" name="drv_vehicle_name" :value="selectedLabel">
                            <input type="text" x-model="q" @focus="openDropdown($el)" placeholder="Pilih kendaraan…"
                                   class="w-full border border-ink-200 rounded-md px-2.5 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                            <div x-show="open" x-cloak :style="{ top: dropdownTop + 'px', left: dropdownLeft + 'px' }" class="fixed z-[60] w-72 max-h-56 overflow-y-auto bg-white border border-ink-200 rounded-lg shadow-lg">
                                <template x-for="d in filtered" :key="d.id">
                                    <div @click="pick(d)" class="px-3 py-1.5 text-sm hover:bg-brand-50 cursor-pointer" x-text="d.label"></div>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600 mb-1">Driver</label>
                        <div class="relative" x-data="masterCombo({{ $driverJson }}, planInit.drv_driver_code || '', planInit.drv_driver_name || '')" @click.outside="open = false" @scroll.window="open = false">
                            <input type="hidden" name="drv_driver_code" :value="selectedId">
                            <input type="hidden" name="drv_driver_name" :value="selectedLabel">
                            <input type="text" x-model="q" @focus="openDropdown($el)" placeholder="Pilih driver…"
                                   class="w-full border border-ink-200 rounded-md px-2.5 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                            <div x-show="open" x-cloak :style="{ top: dropdownTop + 'px', left: dropdownLeft + 'px' }" class="fixed z-[60] w-72 max-h-56 overflow-y-auto bg-white border border-ink-200 rounded-lg shadow-lg">
                                <template x-for="d in filtered" :key="d.id">
                                    <div @click="pick(d)" class="px-3 py-1.5 text-sm hover:bg-brand-50 cursor-pointer" x-text="d.label"></div>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600 mb-1">Helper</label>
                        <div class="relative" x-data="masterCombo({{ $helperJson }}, planInit.drv_helper_code || '', planInit.drv_helper_name || '')" @click.outside="open = false" @scroll.window="open = false">
                            <input type="hidden" name="drv_helper_code" :value="selectedId">
                            <input type="hidden" name="drv_helper_name" :value="selectedLabel">
                            <input type="text" x-model="q" @focus="openDropdown($el)" placeholder="Pilih helper…"
                                   class="w-full border border-ink-200 rounded-md px-2.5 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                            <div x-show="open" x-cloak :style="{ top: dropdownTop + 'px', left: dropdownLeft + 'px' }" class="fixed z-[60] w-72 max-h-56 overflow-y-auto bg-white border border-ink-200 rounded-lg shadow-lg">
                                <template x-for="d in filtered" :key="d.id">
                                    <div @click="pick(d)" class="px-3 py-1.5 text-sm hover:bg-brand-50 cursor-pointer" x-text="d.label"></div>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600 mb-1">Date</label>
                        <input type="date" name="drv_date" :value="planInit.drv_date || ''" class="w-full border border-ink-200 rounded-md px-2.5 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600 mb-1">Product</label>
                        <input type="text" name="drv_product" :value="planInit.drv_product || ''" class="w-full border border-ink-200 rounded-md px-2.5 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600 mb-1">From</label>
                        <input type="text" name="drv_from" :value="planInit.drv_from || ''" class="w-full border border-ink-200 rounded-md px-2.5 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600 mb-1">To</label>
                        <input type="text" name="drv_to" :value="planInit.drv_to || ''" class="w-full border border-ink-200 rounded-md px-2.5 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600 mb-1">Qty</label>
                        <input type="text" name="drv_qty" :value="planInit.drv_qty || ''" class="w-full border border-ink-200 rounded-md px-2.5 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600 mb-1">Window</label>
                        <input type="text" name="drv_window" :value="planInit.drv_window || ''" class="w-full border border-ink-200 rounded-md px-2.5 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-ink-600 mb-1">Week</label>
                        <input type="text" name="drv_week" :value="planInit.drv_week || ''" class="w-full border border-ink-200 rounded-md px-2.5 py-1.5 text-sm focus:border-brand-400 focus:ring-1 focus:ring-brand-200">
                    </div>
                </div>
                <div class="px-5 py-4 border-t border-ink-200 flex items-center justify-end gap-2">
                    <button type="button" @click="showPlanModal = false" class="px-4 py-2 rounded-lg text-sm text-ink-600 hover:bg-ink-50">Batal</button>
                    <button type="submit" :disabled="planSubmitting"
                            class="bg-gradient-to-br from-sky-500 to-sky-600 hover:from-sky-600 hover:to-sky-700 disabled:opacity-60 text-white px-4 py-2 rounded-lg text-sm font-medium shadow-brand">
                        <span x-show="!planSubmitting">Terapkan ke <span x-text="selected.length"></span> Baris</span>
                        <span x-show="planSubmitting" x-cloak>Menyimpan…</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    </template>

    {{-- ===== DROP ZONES ===== --}}
    <section class="mb-5">
        <div class="flex flex-wrap items-center justify-between gap-1 mb-2.5">
            <h3 class="text-sm font-semibold text-ink-900 flex items-center gap-1.5">
                <svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                Tarik baris ke format tujuan
            </h3>
            <p class="text-xs text-ink-500">Klik beberapa baris untuk pilih banyak, lalu drag atau pakai tombol di toolbar.</p>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
            @foreach ($formats as $code => $label)
                @php $zoneCount = (int) ($formatCounts[$code] ?? 0); @endphp
                <div @dragover.prevent="dragOverZone = '{{ $code }}'"
                     @dragleave="dragOverZone = null"
                     @drop="dropOn($event, '{{ $code }}')"
                     :class="dragOverZone === '{{ $code }}' ? 'border-brand-500 bg-brand-50 scale-[1.03] shadow-brand' : 'border-dashed border-ink-300 bg-ink-50/60 hover:border-brand-300 hover:bg-brand-50/40'"
                     class="relative rounded-2xl border-2 p-4 text-center transition-all duration-150">
                    @if ($zoneCount > 0)
                        <span class="absolute -top-2 -right-2 min-w-[20px] h-5 px-1 inline-flex items-center justify-center rounded-full bg-emerald-500 text-white text-[10px] font-bold shadow-sm">{{ $zoneCount }}</span>
                    @endif
                    <svg class="w-5 h-5 mx-auto mb-1 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <p class="font-semibold text-ink-900 text-xs leading-tight">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ===== TABEL ===== --}}
    <section class="bg-white rounded-2xl border border-ink-200 shadow-soft overflow-hidden">
        <header class="px-5 py-4 border-b border-ink-200 flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-semibold text-ink-900 flex items-center gap-1.5">
                <svg class="w-4 h-4 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                Data Baris
            </h3>
            <p class="text-xs text-ink-500 bg-ink-50 px-2.5 py-1 rounded-full">
                {{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} dari {{ $rows->total() }}
            </p>
        </header>

        <div class="px-5 py-3 border-b border-ink-100 bg-ink-50/50">
            <form method="GET" action="{{ route('driver-hub.web.coplanning.show', $batch->id) }}" class="flex flex-wrap items-end gap-3">
                <div class="w-full sm:w-auto flex-1 min-w-[150px]">
                    <label class="block text-[10px] font-semibold text-ink-500 uppercase tracking-wider mb-1">Status / Format</label>
                    <select name="f_format" class="w-full border border-ink-200 rounded-lg text-sm py-1.5 px-3 focus:border-brand-400 focus:ring-1 focus:ring-brand-200 bg-white outline-none">
                        <option value="">Semua Status</option>
                        <option value="unpulled" {{ request('f_format') === 'unpulled' ? 'selected' : '' }}>Belum Ditarik</option>
                        <optgroup label="Sudah Ditarik ke Format:">
                            @foreach($formats as $code => $label)
                                <option value="{{ $code }}" {{ request('f_format') === $code ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>
                <div class="w-full sm:w-auto flex-1 min-w-[150px]">
                    <label class="block text-[10px] font-semibold text-ink-500 uppercase tracking-wider mb-1">Planned Window</label>
                    <input type="text" name="f_window" value="{{ request('f_window') }}" placeholder="Cari window..."
                           class="w-full border border-ink-200 rounded-lg text-sm py-1.5 px-3 focus:border-brand-400 focus:ring-1 focus:ring-brand-200 outline-none">
                </div>
                <div class="w-full sm:w-auto flex-1 min-w-[150px]">
                    <label class="block text-[10px] font-semibold text-ink-500 uppercase tracking-wider mb-1">Nama</label>
                    <input type="text" name="f_nama" value="{{ request('f_nama') }}" placeholder="Cari Source/Dest Name..."
                           class="w-full border border-ink-200 rounded-lg text-sm py-1.5 px-3 focus:border-brand-400 focus:ring-1 focus:ring-brand-200 outline-none">
                </div>
                <div class="w-full sm:w-auto flex-1 min-w-[150px]">
                    <label class="block text-[10px] font-semibold text-ink-500 uppercase tracking-wider mb-1">Lokasi</label>
                    <input type="text" name="f_lokasi" value="{{ request('f_lokasi') }}" placeholder="Cari lokasi..."
                           class="w-full border border-ink-200 rounded-lg text-sm py-1.5 px-3 focus:border-brand-400 focus:ring-1 focus:ring-brand-200 outline-none">
                </div>
                <div class="w-full sm:w-auto flex-1 min-w-[150px]">
                    <label class="block text-[10px] font-semibold text-ink-500 uppercase tracking-wider mb-1">Shipment ID</label>
                    <input type="text" name="f_shipment" value="{{ request('f_shipment') }}" placeholder="Cari shipment..."
                           class="w-full border border-ink-200 rounded-lg text-sm py-1.5 px-3 focus:border-brand-400 focus:ring-1 focus:ring-brand-200 outline-none">
                </div>
                <div class="flex items-center gap-2 pt-1">
                    <button type="submit" class="bg-white border border-ink-200 text-ink-700 hover:bg-ink-50 hover:text-ink-900 px-4 py-1.5 rounded-lg text-sm font-medium transition-colors shadow-sm">
                        Filter
                    </button>
                    @if(request()->hasAny(['f_format', 'f_window', 'f_lokasi', 'f_nama', 'f_shipment']))
                        <a href="{{ route('driver-hub.web.coplanning.show', $batch->id) }}" class="text-xs text-ink-500 hover:text-ink-700 underline px-2">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        @if ($rows->isEmpty())
            <div class="p-16 text-center text-ink-400">
                <svg class="w-10 h-10 mx-auto mb-2 text-ink-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 4h6m2 5H7a2 2 0 01-2-2V4a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V20a2 2 0 01-2 2z"/></svg>
                <p class="text-sm">Tidak ada baris data pada batch ini.</p>
            </div>
        @else
        @php
            if (!function_exists('sortableHeader')) {
                function sortableHeader($label, $column) {
                    $sortBy = request('sort_by', 'id');
                    $sortDir = request('sort_dir', 'asc');
                    $newDir = ($sortBy === $column && $sortDir === 'asc') ? 'desc' : 'asc';
                    $url = request()->fullUrlWithQuery(['sort_by' => $column, 'sort_dir' => $newDir]);
                    
                    $icon = '';
                    if ($sortBy === $column) {
                        $icon = $sortDir === 'asc' ? ' &uarr;' : ' &darr;';
                    }
                    
                    return "<a href=\"{$url}\" class=\"hover:text-brand-600 block\">{$label}{$icon}</a>";
                }
            }
        @endphp
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-ink-50 text-ink-600 text-xs uppercase tracking-wide sticky top-0 z-[1]">
                    @if ($batch->drv_source_format === 'tiv')
                    <tr>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Status', 'id') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('PK', 'drv_pk') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Order Release Id', 'drv_order_id') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Shipment Id', 'drv_shipment_id') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('SO/STO No', 'drv_so_sto_no') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Dispatch No', 'drv_dispatch_no') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Indicator', 'drv_indicator') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Early Pickup Date', 'drv_planned_pickup') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Late Pickup Date', 'drv_late_pickup') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Pick Up Window', 'drv_planned_window') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Movement Type', 'drv_movement_type') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Source Location Id', 'drv_source_location_id') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Source Location Name', 'drv_source_name') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Dest Location Id', 'drv_dest_location_id') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Dest Location Name', 'drv_dest_name') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Order Type', 'drv_order_type') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Cancellation Reason', 'drv_cancellation_reason') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Service Provider Id', 'drv_service_provider_id') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Transporter Name', 'drv_transporter_name') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Equipment Group Id', 'drv_equipment_group_id') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Delivery Type', 'drv_delivery_type') !!}</th>
                        <th class="px-3 py-2 text-right whitespace-nowrap">{!! sortableHeader('Total Item Package Count', 'drv_total_item_package_count') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Insert User', 'drv_insert_user') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Domain Name', 'drv_domain_name') !!}</th>
                    </tr>
                    @else
                    <tr>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Status', 'id') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Source Name', 'drv_source_name') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Dest Name', 'drv_dest_name') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Planned PickUp', 'drv_planned_pickup') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Order Id', 'drv_order_id') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Shipment Id', 'drv_shipment_id') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Planned Window', 'drv_planned_window') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Material Desc', 'drv_material_desc') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Order Type', 'drv_order_type') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Truck Type', 'drv_truck_type') !!}</th>
                        <th class="px-3 py-2 text-right whitespace-nowrap">{!! sortableHeader('Planned Qty', 'drv_planned_qty') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('No Pol', 'drv_no_pol') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Lokasi', 'drv_lokasi') !!}</th>
                        <th class="px-3 py-2 text-left whitespace-nowrap">{!! sortableHeader('Keterangan', 'drv_keterangan') !!}</th>
                    </tr>
                    @endif
                </thead>
                <tbody class="divide-y divide-ink-100">
                    @foreach ($rows as $r)
                        @php
                            $pulled = $pulledMap->get($r->id);
                            $placed = $pulled && $pulled->drv_format_code !== null;
                            $planned = $pulled && $pulled->drv_format_code === null;
                        @endphp
                        @if ($placed)
                            <tr class="bg-ink-50/50 border-l-4 border-transparent transition-colors" id="row-{{ $r->id }}">
                        @else
                            <tr class="border-l-4 transition-colors"
                                :class="selected.includes({{ $r->id }})
                                    ? '!bg-brand-100 border-l-brand-500'
                                    : '{{ $planned ? 'bg-sky-50/50' : '' }} cursor-grab active:cursor-grabbing hover:bg-brand-50/40 odd:bg-white even:bg-ink-50/30 border-transparent'"
                                draggable="true"
                                @click="toggle({{ $r->id }})"
                                @dragstart="dragStart($event, {{ $r->id }})"
                                id="row-{{ $r->id }}">
                        @endif
                            <td class="px-3 py-2 whitespace-nowrap">
                                @if ($placed)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-medium">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        {{ $formats[$pulled->drv_format_code] ?? $pulled->drv_format_code }}
                                    </span>
                                    <form method="POST" action="{{ route('driver-hub.web.coplanning.formats.unplace', $pulled->id) }}" class="inline"
                                          onclick="event.stopPropagation()" onsubmit="return confirm('Batalkan penempatan baris ini? Data yang sudah diisi (Driver/Vehicle/dll) tetap tersimpan, baris kembali jadi Direncanakan.');">
                                        @csrf
                                        <button type="submit" class="text-rose-500 hover:text-rose-700 text-xs ml-1" title="Batalkan penempatan">&times;</button>
                                    </form>
                                @elseif ($planned)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-700 text-[11px] font-medium">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Direncanakan
                                    </span>
                                    @if ($pulled->drv_driver_name)
                                        <span class="block text-[10px] text-ink-400 mt-0.5 truncate max-w-[8rem]">{{ $pulled->drv_driver_name }}</span>
                                    @endif
                                @else
                                    <span x-show="!selected.includes({{ $r->id }})" x-cloak class="inline-flex items-center gap-1 text-ink-300 text-xs">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9h8M8 15h8M6 5h12a1 1 0 011 1v12a1 1 0 01-1 1H6a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>
                                        belum ditarik
                                    </span>
                                    <span x-show="selected.includes({{ $r->id }})" x-cloak class="inline-flex items-center gap-1 text-brand-700 text-xs font-semibold">
                                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd"/></svg>
                                        dipilih
                                    </span>
                                @endif
                            </td>
                            @if ($batch->drv_source_format === 'tiv')
                                <td class="px-3 py-2 font-mono whitespace-nowrap">{{ $r->drv_pk ?: '—' }}</td>
                                <td class="px-3 py-2 font-mono whitespace-nowrap">{{ $r->drv_order_id ?: '—' }}</td>
                                <td class="px-3 py-2 font-mono whitespace-nowrap">{{ $r->drv_shipment_id ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_so_sto_no ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_dispatch_no ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_indicator ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_planned_pickup ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_late_pickup ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_planned_window ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_movement_type ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_source_location_id ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_source_name ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_dest_location_id ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_dest_name ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_order_type ?: '—' }}</td>
                                <td class="px-3 py-2">{{ $r->drv_cancellation_reason ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_service_provider_id ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_transporter_name ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_equipment_group_id ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_delivery_type ?: '—' }}</td>
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ $r->drv_total_item_package_count !== null ? number_format((int) $r->drv_total_item_package_count) : '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_insert_user ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_domain_name ?: '—' }}</td>
                            @else
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_source_name ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_dest_name ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_planned_pickup ?: '—' }}</td>
                                <td class="px-3 py-2 font-mono whitespace-nowrap">{{ $r->drv_order_id ?: '—' }}</td>
                                <td class="px-3 py-2 font-mono whitespace-nowrap">{{ $r->drv_shipment_id ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_planned_window ?: '—' }}</td>
                                <td class="px-3 py-2">{{ $r->drv_material_desc ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_order_type ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_truck_type ?: '—' }}</td>
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ $r->drv_planned_qty !== null ? number_format((float) $r->drv_planned_qty, 0) : '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_no_pol ?: '—' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $r->drv_lokasi ?: '—' }}</td>
                                <td class="px-3 py-2">{{ $r->drv_keterangan ?: '—' }}</td>
                            @endif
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
</div>

@endsection

@push('scripts')
@include('driver_hub::dispatcher.coplanning.partials.master-combo-script')
<script>
    function coplanDnD(formats, pulledData) {
        return {
            selected: [],
            dragOverZone: null,
            formats: formats,
            pulledData: pulledData,
            showPlanModal: false,
            planSubmitting: false,
            /**
             * Field prefill modal "Rencanakan" — cuma kalau PERSIS 1 baris
             * dipilih dan baris itu sudah punya rencana (lihat pulledData,
             * dikirim dari $planInitMap di controller). Kalau lebih dari 1
             * baris dipilih, sengaja dikosongkan lagi (mode bulk-assign nilai
             * baru ke banyak baris sekaligus, bukan edit 1 baris).
             */
            get planInit() {
                if (this.selected.length !== 1) return {};
                return this.pulledData[this.selected[0]] || {};
            },
            toggle(id) {
                const i = this.selected.indexOf(id);
                if (i === -1) this.selected.push(id); else this.selected.splice(i, 1);
            },
            dragStart(event, id) {
                if (!this.selected.includes(id)) this.selected = [id];
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', JSON.stringify(this.selected));
            },
            dropOn(event, formatCode) {
                this.dragOverZone = null;
                let ids = [];
                try { ids = JSON.parse(event.dataTransfer.getData('text/plain')); } catch (e) { return; }
                this.pull(ids, formatCode);
            },
            pullSelected(formatCode) {
                this.pull(this.selected, formatCode);
            },
            async pull(ids, formatCode) {
                if (!Array.isArray(ids) || ids.length === 0) return;

                try {
                    const response = await fetch('{{ route('driver-hub.web.coplanning.pull-to-format') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ detail_ids: ids, format_code: formatCode }),
                    });
                    if (!response.ok) {
                        alert('Gagal menarik baris ke format.');
                        return;
                    }
                    this.selected = [];
                    window.location.reload();
                } catch (err) {
                    console.error(err);
                    alert('Terjadi kesalahan jaringan.');
                }
            },
            openPlanModal() {
                if (this.selected.length === 0) return;
                this.showPlanModal = true;
            },
            async submitPlan() {
                if (this.selected.length === 0 || this.planSubmitting) return;
                this.planSubmitting = true;

                try {
                    const fd = new FormData(this.$refs.planForm);
                    for (const id of this.selected) fd.append('detail_ids[]', id);

                    const response = await fetch('{{ route('driver-hub.web.coplanning.bulk-plan') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body: fd,
                    });
                    if (!response.ok) {
                        alert('Gagal menyimpan rencana.');
                        this.planSubmitting = false;
                        return;
                    }
                    this.showPlanModal = false;
                    this.selected = [];
                    window.location.reload();
                } catch (err) {
                    console.error(err);
                    alert('Terjadi kesalahan jaringan.');
                    this.planSubmitting = false;
                }
            },
        };
    }
</script>
@endpush
