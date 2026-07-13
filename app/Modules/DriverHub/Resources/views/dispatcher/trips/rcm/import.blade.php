@extends('driver_hub::dispatcher.layout')
@section('title', 'Import SPK dari RCM')
@section('page_title', 'Import SPK dari RCM')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span>
    <a href="{{ route('driver-hub.web.trips.index') }}" class="hover:text-ink-900">SPK</a>
    <span class="px-1.5 text-ink-300">/</span>
    <a href="{{ route('driver-hub.web.trips.rcm.browse') }}" class="hover:text-ink-900">RCM</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Import</span>
@endsection

@section('content')

@if ($already)
    <div class="mb-5 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 shadow-soft flex items-start gap-3">
        <div class="w-9 h-9 rounded-full bg-amber-100 grid place-content-center flex-none">
            <svg class="w-4 h-4 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
        </div>
        <div class="flex-1">
            <p class="text-sm font-medium">SPK <span class="font-mono font-semibold">{{ $already->drv_spk_code }}</span> sudah pernah di-import.</p>
            <p class="text-xs text-amber-800 mt-0.5">Status saat ini: @include('driver_hub::dispatcher.partials.status-badge', ['status' => $already->drv_status])</p>
            <a href="{{ route('driver-hub.web.trips.show', $already->id) }}" class="inline-flex items-center gap-1 mt-2 text-sm font-medium text-amber-900 hover:underline">Lihat detail SPK →</a>
        </div>
    </div>
@endif

{{-- ===== Hero header ===== --}}
<section class="mb-5 rounded-2xl bg-gradient-to-br from-ink-900 via-ink-800 to-sky-700 text-white p-5 sm:p-6 shadow-pop relative overflow-hidden">
    <div class="absolute -right-10 -top-10 w-48 h-48 rounded-full bg-sky-500/20 blur-3xl"></div>
    <div class="relative">
        <p class="text-xs uppercase tracking-widest text-sky-200 font-semibold">SPK dari Sistem RCM</p>
        <h2 class="mt-1 text-2xl sm:text-3xl font-bold font-mono break-all">{{ $rcm->kporderdn_spk }}</h2>
        <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
            <span class="inline-flex items-center gap-1.5 text-xs px-2.5 py-0.5 rounded-full bg-white/10 ring-1 ring-inset ring-white/20">CO {{ $rcm->kporderdn_cocode }}</span>
            @if ($rcm->kporderdn_DN_final_code)
                <span class="inline-flex items-center gap-1.5 text-xs px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-100 ring-1 ring-inset ring-emerald-400/30">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>DN <span class="font-mono">{{ $rcm->kporderdn_DN_final_code }}</span>
                </span>
            @else
                <span class="inline-flex items-center text-xs px-2.5 py-0.5 rounded-full bg-white/10 text-sky-200 ring-1 ring-inset ring-white/20">DN belum terbit</span>
            @endif
            <span class="text-xs text-sky-200">·</span>
            <span class="text-xs text-sky-100">{{ $rcm->rec_areacode }} / {{ $rcm->rec_comcode }}</span>
        </div>
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 lg:gap-6">

    {{-- LEFT: snapshot RCM (read-only) --}}
    <aside class="space-y-5 lg:space-y-6 min-w-0">
        @php
            // Resolve nama driver agar tampil sebagai nama (Drv_FistName),
            // bukan kode `kporderdn_Driver_code` yang sering aneh (mis. 01-02-0200).
            $drvPlanId   = trim((string) ($rcm->kporderdn_Driver_code ?? ''));
            $drvActualId = trim((string) ($rcm->kporderdn_Drivercodereal ?? ''));
            $fmtDriver = function ($id) use ($rcmDriverNameMap) {
                if ($id === '') return '—';
                $name = $rcmDriverNameMap[$id] ?? null;
                return ($name && $name !== $id) ? $name . ' (' . $id . ')' : $id;
            };
            $drvPlanLabel   = $fmtDriver($drvPlanId);
            $drvActualLabel = $fmtDriver($drvActualId);

            $rcmSections = [
                ['Identitas & Tanggal', 'amber', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', [
                    ['CO Final',         $rcm->kporderdn_co_final_code ?: '—'],
                    ['Tanggal SPK',      $rcm->kporderdn_codate],
                    ['Tanggal DN',       $rcm->kporderdn_DN_date ?: '—'],
                    ['Tanggal Mulai',    $rcm->kporderdn_date_start ?: '—'],
                    ['Tanggal Selesai',  $rcm->kporderdn_date_end ?: '—'],
                ]],
                ['Driver & Helper', 'sky', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', [
                    ['Driver',           $drvPlanLabel],
                    ['Driver Aktual',    $drvActualLabel],
                    ['Helper',           $rcm->kporderdn_Helper_code ?: '—'],
                    ['Helper Aktual',    $rcm->kporderdn_Helpercodereal ?: '—'],
                ]],
                ['Kendaraan', 'indigo', 'M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1', [
                    ['Nopol Plan',       $rcm->kporderdn_vhcodeplan ?: '—'],
                    ['Nopol Aktual',     $rcm->kporderdn_vhcodereal ?: '—'],
                    ['Jenis Truck',      ($rcm->kporderdn_typetruck ?: '—').' / '.($rcm->kporderdn_subtypetruck ?: '—')],
                    ['No. Tanker',       $rcm->kporderdn_tankerno ?: '—'],
                    ['Segel Isi',        $rcm->kporderdn_segelisi ?: '—'],
                    ['Segel Kosong',     $rcm->kporderdn_segelkosong ?: '—'],
                ]],
                ['Rute', 'emerald', 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z', [
                    ['Kode Rute',        $rcm->kporderdn_route_vhcl_code ?: '—'],
                    ['Rute Aktual',      $rcm->kporderdn_route_vhcl_code_real ?: '—'],
                    ['Titik Asal',       $rcm->kporderdn_fromcode ?: '—'],
                    ['Vendor',           $rcm->kporderdn_vendorcode ?: '—'],
                    ['Total Jarak',      ($rcm->kporderdn_total_distance ?: '—').' km'],
                ]],
                ['Uang Jalan & BBM', 'rose', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1', [
                    ['Kode UJ',          $rcm->kporderdn_Uang_jalan_code ?: '—'],
                    ['Nilai UJ',         'Rp '.number_format((float)($rcm->kporderdn_Uang_jalan_value ?? 0), 0, ',', '.')],
                    ['Status UJ',        $rcm->kporderdn_Uang_jalan_status ?: '—'],
                    ['Kode BBM',         $rcm->kporderdn_BBM_code ?: '—'],
                    ['No. Bon BBM',      $rcm->kporderdn_BBM_bonno ?: '—'],
                    ['Qty BBM',          $rcm->kporderdn_BBM_qty ?: '—'],
                    ['Nilai BBM',        'Rp '.number_format((float)($rcm->kporderdn_BBM_value ?? 0), 0, ',', '.')],
                    ['Total BBM',        'Rp '.number_format((float)($rcm->kporderdn_BBM_totalvalue ?? 0), 0, ',', '.')],
                    ['Tanggal BBM',      $rcm->kporderdn_datebbm ?: '—'],
                ]],
                ['Muatan & KM', 'violet', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', [
                    ['Qty DN',           $rcm->kporderdn_DN_product_qty ?: '0'],
                    ['KM Awal',          $rcm->kporderdn_KM_start ?: '—'],
                    ['KM Akhir',         $rcm->kporderdn_KM_end ?: '—'],
                    ['Jam Masuk Pabrik', $rcm->kporderdn_jammasukpabrik ?: '—'],
                    ['Jam Keluar Pabrik',$rcm->kporderdn_jamkeluarpabrik ?: '—'],
                    ['Kode QC',          $rcm->kporderdn_QC_code ?: '—'],
                ]],
                ['Operator & Status', 'slate', 'M9 12l2 2 4-4M21 12a9 9 0 11-18 0 9 9 0 0118 0z', [
                    ['Operator Mulai',   $rcm->kporderdn_operator_start ?: '—'],
                    ['Operator Selesai', $rcm->kporderdn_operator_end ?: '—'],
                    ['Order Customer',   $rcm->kporderdn_Client_order ?: '—'],
                    ['Status SPK',       $rcm->kporderdn_KP_order_status ?: '—'],
                    ['Status CO',        $rcm->kporderdn_costatus ?: '—'],
                    ['Dibuat',           ($rcm->rec_usercreated ?: '—').' · '.$rcm->rec_datecreated],
                    ['Diubah',           ($rcm->rec_userupdate ?: '—').' · '.$rcm->rec_dateupdate],
                ]],
            ];
        @endphp

        @foreach ($rcmSections as $i => [$title, $color, $iconPath, $rows])
            <details class="bg-white rounded-2xl border border-ink-200 shadow-card group" @if($i < 2) open @endif>
                <summary class="px-5 py-3.5 cursor-pointer flex items-center gap-3 select-none">
                    <span class="w-8 h-8 rounded-lg bg-{{ $color }}-100 text-{{ $color }}-700 grid place-content-center flex-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/></svg>
                    </span>
                    <span class="font-semibold text-sm flex-1">{{ $title }}</span>
                    <svg class="w-4 h-4 text-ink-400 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </summary>
                <dl class="px-5 pb-5 pt-1 grid grid-cols-2 gap-y-3 gap-x-4 text-xs border-t border-ink-100">
                    @foreach ($rows as [$k, $v])
                        <div>
                            <dt class="text-ink-500 text-[10px] uppercase tracking-wide mb-0.5">{{ $k }}</dt>
                            <dd class="text-ink-900 break-words">{{ $v ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </details>
        @endforeach

        @if ($rcm->kporderdn_Order_note)
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-sm text-amber-900">
                <p class="text-xs uppercase tracking-wide font-semibold mb-1">Catatan dari RCM</p>
                <p class="whitespace-pre-wrap">{{ $rcm->kporderdn_Order_note }}</p>
            </div>
        @endif

        <section class="bg-white rounded-2xl border border-ink-200 shadow-card">
            <header class="px-5 py-4 border-b border-ink-200 flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-brand-100 text-brand-700 grid place-content-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <h2 class="font-semibold text-sm">Pencocokan Otomatis</h2>
                <p class="text-xs text-ink-500">Sistem mencoba menyambung data RCM ke data lokal.</p>
            </header>
            <div class="p-5 space-y-4 text-xs">
                <div>
                    <div class="text-ink-500 font-medium mb-1">Driver</div>
                    @if ($autoDriver)
                        <div class="flex items-center gap-2 text-emerald-700">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-emerald-100 text-emerald-700">✓</span>
                            <div>
                                <div class="font-medium">{{ $autoDriver->usr_fullname ?: $autoDriver->usr_loginname }}</div>
                                <div class="text-ink-400 text-[10px]">Kode driver RCM: {{ $autoDriver->rcm_drv_id }}</div>
                            </div>
                        </div>
                    @else
                        @php
                            $rcmDrvId = trim((string) ($rcm->kporderdn_Driver_code ?? ''));
                            $rcmDrvNm = $rcmDriverNameMap[$rcmDrvId] ?? null;
                        @endphp
                        <div class="flex items-start gap-2 text-rose-600 mb-3">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-rose-100 text-rose-700 flex-shrink-0">!</span>
                            <div>
                                <div class="font-medium">Driver belum terdaftar di sistem</div>
                                <div class="text-ink-700 text-[11px] mt-0.5">
                                    @if ($rcmDrvNm && $rcmDrvNm !== $rcmDrvId)
                                        <span class="font-medium">{{ $rcmDrvNm }}</span>
                                        <span class="text-ink-400 font-mono ml-1">({{ $rcmDrvId }})</span>
                                    @else
                                        <span class="font-mono">{{ $rcmDrvId ?: '—' }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @if ($rcmDrvId !== '')
                            {{-- Buat user baru --}}
                            <form method="POST" action="{{ route('driver-hub.web.drivers.rcm.provision') }}"
                                  class="mb-2"
                                  onsubmit="return confirm('Buat akun driver baru untuk kode {{ $rcmDrvId }}?\n\nPassword sementara: Password123 — minta driver ganti saat login pertama.');">
                                @csrf
                                <input type="hidden" name="rcm_drv_id" value="{{ $rcmDrvId }}">
                                <input type="hidden" name="kporderdn_spk" value="{{ $rcm->kporderdn_spk }}">
                                <button type="submit"
                                        class="w-full text-xs px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-medium">
                                    + Buat akun driver baru
                                </button>
                            </form>

                            <details class="text-[11px]">
                                <summary class="cursor-pointer text-brand-600 hover:text-brand-700">
                                    Atau hubungkan ke akun yang sudah ada…
                                </summary>
                                <form method="POST" action="{{ route('driver-hub.web.drivers.rcm.link') }}"
                                      class="mt-2 space-y-2"
                                      onsubmit="return confirm('Hubungkan akun terpilih ke kode driver {{ $rcmDrvId }}?');">
                                    @csrf
                                    <input type="hidden" name="rcm_drv_id" value="{{ $rcmDrvId }}">
                                    <input type="hidden" name="kporderdn_spk" value="{{ $rcm->kporderdn_spk }}">
                                    <select name="user_id" required class="w-full rounded border-ink-300 text-xs">
                                        <option value="">— pilih akun driver —</option>
                                        @foreach ($drivers as $d)
                                            @if (empty($d->rcm_drv_id))
                                                <option value="{{ $d->id }}">{{ $d->usr_fullname ?: $d->usr_loginname }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <button type="submit"
                                            class="w-full text-xs px-3 py-1.5 rounded border border-brand-600 text-brand-700 hover:bg-brand-50">
                                        Hubungkan
                                    </button>
                                </form>
                            </details>
                        @else
                            <div class="text-ink-500 text-[11px]">Data RCM tidak mencantumkan driver. Silakan pilih manual di form sebelah kanan.</div>
                        @endif
                    @endif
                </div>

                <div class="pt-3 border-t border-ink-100">
                    <div class="text-ink-500 font-medium mb-1">Rute</div>
                    @if ($route)
                        <div class="flex items-start gap-2 text-emerald-700 mb-1">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex-shrink-0">✓</span>
                            <div class="font-medium">{{ $route->drv_route_desc ?? $route->route_vhcl_code }}</div>
                        </div>
                        <ol class="pl-7 list-decimal text-ink-600 space-y-0.5">
                            @foreach ($routePoints as $p)
                                <li>
                                    <span class="inline-flex items-center gap-1.5">
                                        @php
                                            $typeColor = match ($p->drv_codedesc) {
                                                'POOL'   => 'bg-slate-100 text-slate-700',
                                                'PABRIK' => 'bg-emerald-100 text-emerald-700',
                                                'DEPO'   => 'bg-rose-100 text-rose-700',
                                                'SPBU'   => 'bg-orange-100 text-orange-700',
                                                default  => 'bg-ink-100 text-ink-700',
                                            };
                                        @endphp
                                        <span class="text-[10px] px-1.5 py-0.5 rounded {{ $typeColor }} font-semibold uppercase">{{ $p->drv_codedesc }}</span>
                                        <span>{{ $p->drv_name }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <div class="flex items-start gap-2 text-rose-700">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-rose-100 text-rose-700 flex-shrink-0 font-bold text-xs">✕</span>
                            <div class="text-[11px]">
                                <span class="font-semibold block mb-0.5">Rute belum ada di master rute.</span>
                                Tambahkan rute <span class="font-mono font-semibold">{{ $rcm->kporderdn_route_vhcl_code }}</span> ke master rute terlebih dahulu, lalu kembali import SPK ini.
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </aside>

    {{-- RIGHT: form import --}}
    <form method="POST" action="{{ route('driver-hub.web.trips.rcm.import.store') }}" class="lg:col-span-2 space-y-5 lg:space-y-6">
        @csrf
        <input type="hidden" name="kporderdn_spk" value="{{ $rcm->kporderdn_spk }}">

        @if ($errors->any())
            <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 flex items-start gap-3">
                <span class="w-8 h-8 rounded-full bg-rose-100 grid place-content-center flex-none">
                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.07 19h13.86a2 2 0 001.74-3l-6.93-12a2 2 0 00-3.48 0L3.33 16a2 2 0 001.74 3z"/></svg>
                </span>
                <div class="flex-1">
                    <p class="text-sm font-semibold text-rose-800">Ada {{ $errors->count() }} kesalahan pada form:</p>
                    <ul class="mt-1 text-xs text-rose-700 list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- ===== Penugasan & Titik Perjalanan ===== --}}
        <section class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
            <header class="px-5 sm:px-6 py-4 border-b border-ink-200 flex items-start gap-3">
                <span class="w-9 h-9 rounded-lg bg-brand-100 text-brand-700 grid place-content-center flex-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l5.553 2.776A1 1 0 0022 18.882V8.118a1 1 0 00-1.447-.894L15 10m0 7V10m-6-3l6 3"/></svg>
                </span>
                <div>
                    <h2 class="font-semibold">Penugasan & Titik Perjalanan</h2>
                    <p class="text-xs text-ink-500 mt-0.5">Driver & titik diambil otomatis dari SPK RCM dan master rute.</p>
                </div>
            </header>

            <div class="p-5 sm:p-6 space-y-5">
                {{-- Driver --}}
                <div>
                    <label class="text-xs font-semibold text-ink-700 uppercase tracking-wide flex items-center gap-1.5 mb-1.5">
                        <svg class="w-3.5 h-3.5 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        Driver <span class="text-rose-500 normal-case">*</span>
                    </label>

                    @if ($autoDriver)
                        {{-- Driver sudah ada di SPK RCM → tampilkan read-only, tidak perlu dispatcher pilih ulang. --}}
                        <input type="hidden" name="driver_id" value="{{ $autoDriver->id }}">
                        <div class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg border border-emerald-200 bg-emerald-50/60">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 flex-shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-emerald-900 truncate">
                                        {{ $autoDriver->usr_fullname ?: $autoDriver->usr_loginname }}
                                    </div>
                                    <div class="text-[11px] text-emerald-700/80">Otomatis dari SPK RCM</div>
                                </div>
                            </div>
                            <details class="text-[11px] flex-shrink-0">
                                <summary class="cursor-pointer text-brand-600 hover:text-brand-700 select-none">ganti</summary>
                                @include('driver_hub::dispatcher.partials.driver-combobox', [
                                    'drivers'          => $drivers,
                                    'selectedDriverId' => $autoDriver->id,
                                    'inputName'        => 'driver_id',
                                    'wrapperClass'     => 'mt-2 w-56 text-xs',
                                ])
                            </details>
                        </div>
                    @else
                        @include('driver_hub::dispatcher.partials.driver-combobox', [
                            'drivers'          => $drivers,
                            'selectedDriverId' => old('driver_id'),
                            'inputName'        => 'driver_id',
                            'wrapperClass'     => 'w-full text-sm',
                        ])
                    @endif
                    @error('driver_id') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Pool / Asal / Tujuan: tampilan saja, otomatis dari rute SPK --}}
                @php
                    $poolPoint = $autoPool ? collect($routePoints)->firstWhere('drv_code_longlat', $autoPool) : null;
                    $fromPoint = $autoFrom ? collect($routePoints)->firstWhere('drv_code_longlat', $autoFrom) : null;
                    $destPoint = $autoDest ? collect($routePoints)->firstWhere('drv_code_longlat', $autoDest) : null;
                    $spbuPoints = collect($routePoints)->where('drv_codedesc', 'SPBU')->values();
                @endphp

                @if ($autoPool)
                    <input type="hidden" name="pool_dest_code" value="{{ $autoPool }}">
                @endif
                @if ($autoFrom)
                    <input type="hidden" name="from_dest_code" value="{{ $autoFrom }}">
                @endif
                @if ($autoDest)
                    <input type="hidden" name="dest_code" value="{{ $autoDest }}">
                @endif

                @if ($route && count($routePoints))
                    @php
                        $autoSpbu = collect($routePoints)->where('drv_codedesc', 'SPBU')->values();
                        $totalStops = count($routePoints) + ($autoPool && $poolPoint ? 1 : 0);
                    @endphp
                    <div>
                        <label class="text-xs font-semibold text-ink-700 uppercase tracking-wide flex items-center gap-1.5 mb-3">
                            <svg class="w-3.5 h-3.5 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Alur Titik Perjalanan
                            <span class="ml-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-semibold normal-case tracking-normal">
                                <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                                otomatis dari rute {{ $route->route_vhcl_code }}
                            </span>
                            <span class="ml-auto text-[10px] text-ink-500 normal-case tracking-normal">{{ $totalStops }} titik</span>
                        </label>

                        {{-- Timeline: mobile = vertikal, sm+ = horizontal --}}
                        <div class="route-flow relative">
                            {{-- Horizontal (sm+): rail bg --}}
                            <div class="hidden sm:block absolute left-0 right-0 top-7 h-0.5 bg-gradient-to-r from-slate-200 via-ink-200 to-slate-200 rounded-full"></div>
                            {{-- Horizontal (sm+): rail progress overlay (animated) --}}
                            <div class="hidden sm:block absolute left-0 top-7 h-0.5 rounded-full bg-gradient-to-r from-emerald-400 via-sky-400 to-rose-400 route-flow__progress" style="width: 100%;"></div>

                            <ol class="relative flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 sm:gap-2">
                                @php
                                    $items = collect($routePoints)->map(fn($p) => ['point' => $p, 'isReturn' => false])->all();
                                    if ($autoPool && $poolPoint) {
                                        $items[] = ['point' => $poolPoint, 'isReturn' => true];
                                    }
                                @endphp
                                @foreach ($items as $idx => $it)
                                    @php
                                        $p = $it['point'];
                                        $isReturn = $it['isReturn'];
                                        $delay = $idx * 80;
                                        $bullet = match ($p->drv_codedesc) {
                                            'POOL'   => ['ring' => 'ring-slate-300', 'dot' => 'bg-slate-500', 'glow' => 'shadow-slate-200'],
                                            'PABRIK' => ['ring' => 'ring-emerald-300', 'dot' => 'bg-emerald-500', 'glow' => 'shadow-emerald-200'],
                                            'DEPO'   => ['ring' => 'ring-rose-300', 'dot' => 'bg-rose-500', 'glow' => 'shadow-rose-200'],
                                            'SPBU'   => ['ring' => 'ring-orange-300', 'dot' => 'bg-orange-500', 'glow' => 'shadow-orange-200'],
                                            default  => ['ring' => 'ring-ink-300', 'dot' => 'bg-ink-500', 'glow' => 'shadow-ink-200'],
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
                                            if ($p->drv_code_longlat === $autoPool)      { $role = 'Pool'; $isActive = true; }
                                            elseif ($p->drv_code_longlat === $autoFrom)  { $role = 'Asal'; $isActive = true; }
                                            elseif ($p->drv_code_longlat === $autoDest)  { $role = 'Tujuan'; $isActive = true; }
                                            elseif ($p->drv_codedesc === 'SPBU')         { $role = 'Isi BBM'; $isActive = true; }
                                        } else {
                                            $role = 'Kembali'; $isActive = true;
                                        }
                                    @endphp
                                    <li class="route-flow__item relative flex sm:flex-col sm:items-center gap-3 sm:gap-2 sm:flex-1 sm:min-w-0"
                                        style="animation-delay: {{ $delay }}ms;">
                                        {{-- Vertical connector (mobile only) --}}
                                        @if (! $loop->last)
                                            <span class="sm:hidden absolute left-3.5 top-8 bottom-[-0.75rem] w-px bg-gradient-to-b from-ink-200 to-transparent"></span>
                                        @endif

                                        {{-- Bullet --}}
                                        <div class="relative flex-none">
                                            <span class="route-flow__bullet relative grid place-content-center w-7 h-7 rounded-full bg-white ring-2 {{ $bullet['ring'] }} shadow-md {{ $bullet['glow'] }}">
                                                <span class="w-2.5 h-2.5 rounded-full {{ $bullet['dot'] }} {{ $isReturn ? 'opacity-70' : '' }}"></span>
                                                @if ($isActive && ! $isReturn)
                                                    <span class="route-flow__pulse absolute inset-0 rounded-full ring-2 {{ $bullet['ring'] }}"></span>
                                                @endif
                                            </span>
                                            <span class="absolute -top-1.5 -right-1.5 inline-flex items-center justify-center w-4 h-4 rounded-full bg-ink-900 text-white text-[9px] font-bold ring-2 ring-white">
                                                {{ $isReturn ? '↺' : $loop->iteration }}
                                            </span>
                                        </div>

                                        {{-- Card --}}
                                        <div class="route-flow__card flex-1 min-w-0 sm:flex-none sm:w-full sm:text-center">
                                            <div class="flex sm:justify-center items-center gap-1.5 flex-wrap">
                                                <span class="text-[10px] px-1.5 py-0.5 rounded font-semibold uppercase tracking-wide {{ $chipColor }}">
                                                    {{ $p->drv_codedesc }}
                                                </span>
                                                @if ($role)
                                                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-ink-900 text-white font-medium">{{ $role }}</span>
                                                @endif
                                            </div>
                                            <div class="mt-1 text-xs sm:text-[11px] font-semibold text-ink-900 leading-tight break-words sm:line-clamp-2" title="{{ $p->drv_name }}">
                                                {{ $p->drv_name }}
                                            </div>
                                            @if ($p->drv_code_longlat && ! $isReturn)
                                                <div class="mt-0.5 text-[10px] text-ink-400 font-mono truncate" title="{{ $p->drv_code_longlat }}">
                                                    {{ $p->drv_code_longlat }}
                                                </div>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>

                        {{-- Ringkasan peran --}}
                        <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px]">
                            <div class="px-2.5 py-2 rounded-lg bg-slate-50 border border-slate-200">
                                <div class="text-[9px] uppercase tracking-wide text-slate-500 font-semibold">
                                    Titik Scan
                                    @if ($poolPoint && $poolPoint->drv_codedesc !== 'POOL')
                                        <span class="ml-1 text-brand-600">({{ $poolPoint->drv_codedesc }})</span>
                                    @endif
                                </div>
                                <div class="text-slate-800 font-medium truncate mt-0.5" title="{{ $poolPoint?->drv_name }}">{{ $poolPoint?->drv_name ?? '—' }}</div>
                            </div>
                            <div class="px-2.5 py-2 rounded-lg bg-emerald-50 border border-emerald-200">
                                <div class="text-[9px] uppercase tracking-wide text-emerald-700 font-semibold">Asal</div>
                                <div class="text-emerald-900 font-medium truncate mt-0.5" title="{{ $fromPoint?->drv_name }}">{{ $fromPoint?->drv_name ?? '—' }}</div>
                            </div>
                            <div class="px-2.5 py-2 rounded-lg bg-rose-50 border border-rose-200">
                                <div class="text-[9px] uppercase tracking-wide text-rose-700 font-semibold">Tujuan</div>
                                @if ($destPoint)
                                    <div class="text-rose-900 font-medium truncate mt-0.5" title="{{ $destPoint->drv_name }}">{{ $destPoint->drv_name }}</div>
                                @else
                                    <div class="text-sky-700 font-medium mt-0.5 text-[10px]">Tanpa tujuan <span class="text-sky-500">(water tanker)</span></div>
                                @endif
                            </div>
                            <div class="px-2.5 py-2 rounded-lg bg-orange-50 border border-orange-200">
                                <div class="text-[9px] uppercase tracking-wide text-orange-700 font-semibold">SPBU</div>
                                <div class="text-orange-900 font-medium truncate mt-0.5" title="{{ $autoSpbu->pluck('drv_name')->implode(', ') }}">
                                    {{ $autoSpbu->count() }} titik{{ $autoSpbu->isNotEmpty() ? ' · ' . $autoSpbu->pluck('drv_name')->implode(', ') : '' }}
                                </div>
                            </div>
                        </div>

                        @if ($autoSpbu->isNotEmpty())
                            <div class="mt-3 flex items-start gap-2 px-3 py-2 rounded-lg bg-orange-50 border border-orange-200 text-[11px] text-orange-900">
                                <svg class="w-4 h-4 flex-none text-orange-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                <span>Driver akan diminta mengisi form BBM saat tiba di SPBU.</span>
                            </div>
                        @endif

                        @if (! $autoFrom)
                            <div class="mt-3 flex items-start gap-2 px-3 py-2 rounded-lg bg-amber-50 border border-amber-200 text-[11px] text-amber-800">
                                <svg class="w-4 h-4 flex-none text-amber-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                <div><strong>Catatan:</strong> Titik asal (PABRIK) belum terdeteksi di rute. Pastikan master rute memiliki titik bertipe PABRIK.</div>
                            </div>
                        @endif
                        @if (! $autoDest)
                            <div class="mt-3 flex items-start gap-2 px-3 py-2 rounded-lg bg-sky-50 border border-sky-200 text-[11px] text-sky-800">
                                <svg class="w-4 h-4 flex-none text-sky-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <div>Rute ini tidak memiliki titik tujuan (DEPO) — normal untuk <strong>rute water tanker</strong> yang memuat di pabrik lalu langsung kembali. Driver akan scan-close setelah selesai muat (<em>loaded</em>).</div>
                            </div>
                        @endif

                        @error('pool_dest_code') <p class="text-xs text-rose-600 mt-2">{{ $message }}</p> @enderror
                        @error('from_dest_code') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        @error('dest_code') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @else
                    {{-- Rute belum ada di master → blokir import, arahkan ke master rute --}}
                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 flex items-start gap-3">
                        <div class="w-9 h-9 rounded-full bg-rose-100 grid place-content-center flex-none">
                            <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-rose-800">Rute belum terdaftar di master rute</p>
                            <p class="text-xs text-rose-700 mt-1">
                                Kode rute <span class="font-mono font-bold">{{ $rcm->kporderdn_route_vhcl_code ?: '(kosong)' }}</span>
                                tidak ditemukan di master rute. SPK ini tidak dapat di-import sebelum rute ditambahkan.
                            </p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a href="{{ route('driver-hub.web.master.route.create') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-lg transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                    Tambah Rute ke Master
                                </a>
                                <a href="{{ route('driver-hub.web.master.route.index') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-rose-300 text-rose-700 hover:bg-rose-100 text-xs font-semibold rounded-lg transition">
                                    Lihat Master Rute
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        {{-- ===== Pengaturan ===== --}}
        <section class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
            <header class="px-5 sm:px-6 py-4 border-b border-ink-200 flex items-start gap-3">
                <span class="w-9 h-9 rounded-lg bg-slate-100 text-slate-700 grid place-content-center flex-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
                <div>
                    <h2 class="font-semibold">Pengaturan</h2>
                    <p class="text-xs text-ink-500 mt-0.5">Atur masa berlaku SPK dan opsi tambahan.</p>
                </div>
            </header>
            <div class="p-5 sm:p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs font-semibold text-ink-700 uppercase tracking-wide mb-1.5 block">Berlaku Sampai</label>
                        <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}"
                               class="w-full text-sm rounded-lg border-ink-300 focus:border-brand-500 focus:ring-brand-500">
                        <p class="text-[11px] text-ink-500 mt-1">Kosongkan untuk default 8 jam dari sekarang.</p>
                    </div>
                    <div class="space-y-3">
                        <label class="flex items-start gap-2.5 p-3 rounded-xl border border-ink-200 bg-ink-50/40 cursor-pointer hover:bg-ink-50 transition">
                            <input type="checkbox" name="allow_reassign" value="1" @checked(old('allow_reassign'))
                                   class="mt-0.5 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                            <span class="text-sm">
                                <span class="font-medium text-ink-900 block">Izinkan ganti driver</span>
                                <span class="text-xs text-ink-500">Driver dapat diubah setelah SPK dibuat.</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 p-3 rounded-xl border border-ink-200 bg-ink-50/40 cursor-pointer hover:bg-ink-50 transition">
                            <input type="checkbox" name="wajib_bbm" value="1" @checked(old('wajib_bbm'))
                                   class="mt-0.5 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                            <span class="text-sm">
                                <span class="font-medium text-ink-900 block">Wajib Isi BBM</span>
                                <span class="text-xs text-ink-500">Kunci lokasi BBM agar driver wajib verifikasi titik SPBU.</span>
                            </span>
                        </label>
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-ink-700 uppercase tracking-wide mb-1.5 block">Catatan Dispatcher</label>
                    <textarea name="note" rows="3"
                              placeholder="Tambahkan catatan internal untuk SPK ini (opsional)…"
                              class="w-full text-sm rounded-lg border-ink-300 focus:border-brand-500 focus:ring-brand-500">{{ old('note') }}</textarea>
                </div>
            </div>
        </section>

        {{-- Action bar --}}
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-2">
            <a href="{{ route('driver-hub.web.trips.rcm.browse') }}"
               class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-lg border border-ink-300 text-sm font-medium text-ink-700 hover:bg-ink-50">
                Batal
            </a>
            @if ($route)
                <button type="submit"
                        class="inline-flex items-center justify-center gap-1.5 bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold shadow-brand">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                    Import SPK
                </button>
            @else
                <span class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-lg bg-ink-200 text-ink-400 text-sm font-semibold cursor-not-allowed select-none"
                      title="Tambahkan rute ke master terlebih dahulu">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                    Import Tidak Tersedia
                </span>
            @endif
        </div>
    </form>
</div>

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
@endsection
