@extends('driver_hub::dispatcher.layout')
@section('title', 'Pilih SPK dari RCM')
@section('page_title', 'Pilih SPK dari RCM')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span>
    <a href="{{ route('driver-hub.web.trips.index') }}" class="hover:text-ink-900">SPK</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Pilih dari RCM</span>
@endsection

@section('content')
{{-- Keyboard shortcut: "/" → fokus ke search --}}
<script>
document.addEventListener('keydown', function(e) {
    if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'SELECT') {
        e.preventDefault();
        document.getElementById('rcm-search').focus();
    }
});
</script>

<div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
    {{-- Filter bar --}}
    <form id="rcm-filter-form" method="GET"
          class="p-4 sm:p-5 border-b border-ink-200 space-y-3">

        {{-- Baris 1: Search + Tombol --}}
        <div class="flex gap-2">
            {{-- Search --}}
            <div class="relative w-full sm:w-auto flex-1 min-w-[200px]">
                <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
                <input id="rcm-search" type="text" name="q" value="{{ $filters['q'] }}"
                       placeholder="Cari No. SPK, CO, nama driver, kendaraan… (tekan / untuk fokus)"
                       autocomplete="off"
                       class="w-full text-sm pl-9 pr-8 py-2 rounded-lg border border-ink-300 focus:border-brand-500 focus:ring-1 focus:ring-brand-300 outline-none transition"
                       style="padding-left: 2.5rem;">
                {{-- Clear search --}}
                @if ($filters['q'])
                    <button type="button" onclick="clearField('rcm-search')"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-ink-400 hover:text-ink-700">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                @endif
            </div>
            {{-- Submit (fallback manual) --}}
            <button type="submit"
                    class="bg-ink-900 hover:bg-ink-800 text-white px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap">
                Cari
            </button>
            {{-- Reset semua --}}
            @if ($filters['q'] || $filters['areacode'] || $filters['date'] || $filters['window'] !== '')
                <a href="{{ route('driver-hub.web.trips.rcm.browse') }}"
                   class="inline-flex items-center justify-center px-3 py-2 rounded-lg text-sm text-ink-600 bg-ink-100 hover:bg-ink-200 font-medium"
                   title="Reset semua filter">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </a>
            @endif
        </div>

        {{-- Baris 2: Filter sekunder --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2">
            {{-- Kode area --}}
            <div class="relative">
                <input id="filter-area" type="text" name="area_code" value="{{ $filters['areacode'] }}"
                       placeholder="Kode area"
                       class="w-full text-sm px-3 py-2 pr-7 rounded-lg border border-ink-300 focus:border-brand-500 focus:ring-1 focus:ring-brand-300 outline-none transition">
                @if ($filters['areacode'])
                    <button type="button" onclick="clearField('filter-area')"
                            class="absolute right-2 top-1/2 -translate-y-1/2 text-ink-400 hover:text-ink-700">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                @endif
            </div>
            {{-- Filter tanggal --}}
            <div class="relative">
                <input id="filter-date" type="date" name="date" value="{{ $filters['date'] }}"
                       class="w-full text-sm px-3 py-2 pr-7 rounded-lg border border-ink-300 focus:border-brand-500 focus:ring-1 focus:ring-brand-300 outline-none transition"
                       title="Filter tanggal CO">
                @if ($filters['date'])
                    <button type="button" onclick="clearField('filter-date')"
                            class="absolute right-2 top-1/2 -translate-y-1/2 text-ink-400 hover:text-ink-700">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                @endif
            </div>
            {{-- Filter window --}}
            <div class="relative">
                <select id="filter-window" name="window"
                        class="w-full text-sm px-3 py-2 rounded-lg border border-ink-300 focus:border-brand-500 focus:ring-1 focus:ring-brand-300 outline-none transition appearance-none">
                    <option value="">Semua Window</option>
                    @for ($w = 1; $w <= 12; $w++)
                        @php $wPad = str_pad($w, 2, '0', STR_PAD_LEFT); @endphp
                        <option value="{{ $wPad }}" @selected($filters['window'] === $wPad)>
                            Window {{ $wPad }}
                        </option>
                    @endfor
                </select>
                <svg class="w-3.5 h-3.5 absolute right-2.5 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>
        </div>

        {{-- Baris 3: Active filter chips + total --}}
        <div class="flex items-center justify-between gap-2 flex-wrap">
            <div class="flex items-center gap-1.5 flex-wrap">
                {{-- Chip per filter aktif --}}
                @if ($filters['q'])
                    <span class="inline-flex items-center gap-1 text-xs bg-brand-50 text-brand-700 px-2 py-0.5 rounded-full ring-1 ring-brand-200 font-medium">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
                        "{{ Str::limit($filters['q'], 20) }}"
                    </span>
                @endif
                @if ($filters['areacode'])
                    <span class="inline-flex items-center gap-1 text-xs bg-brand-50 text-brand-700 px-2 py-0.5 rounded-full ring-1 ring-brand-200 font-medium">
                        Area: {{ $filters['areacode'] }}
                    </span>
                @endif
                @if ($filters['date'])
                    <span class="inline-flex items-center gap-1 text-xs bg-brand-50 text-brand-700 px-2 py-0.5 rounded-full ring-1 ring-brand-200 font-medium">
                        {{ \Carbon\Carbon::parse($filters['date'])->translatedFormat('d M Y') }}
                    </span>
                @endif
                @if ($filters['window'] !== '')
                    <span class="inline-flex items-center gap-1 text-xs bg-brand-50 text-brand-700 px-2 py-0.5 rounded-full ring-1 ring-brand-200 font-medium">
                        Win {{ $filters['window'] }}
                    </span>
                @endif
            </div>
            <span class="text-xs text-ink-500 whitespace-nowrap">
                <span class="font-semibold text-ink-700">{{ number_format($page->total()) }}</span> SPK ditemukan
                · diurutkan terbaru
            </span>
        </div>
    </form>

    {{-- JS: auto-submit debounce + clearField --}}
    <script>
    (function () {
        var timer;
        var form = document.getElementById('rcm-filter-form');

        // Debounce 500ms untuk input teks (search, area)
        ['rcm-search', 'filter-area'].forEach(function (id) {
            var el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { form.submit(); }, 500);
            });
        });

        // Auto-submit langsung untuk date & window (tidak perlu debounce)
        ['filter-date', 'filter-window'].forEach(function (id) {
            var el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('change', function () { form.submit(); });
        });
    })();

    function clearField(id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.value = '';
        document.getElementById('rcm-filter-form').submit();
    }
    </script>

    @if ($page->isEmpty())
        <div class="p-12 sm:p-16 text-center">
            <div class="mx-auto w-14 h-14 rounded-full bg-ink-100 grid place-content-center mb-3">
                <svg class="w-7 h-7 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
            </div>
            <p class="text-sm text-ink-600 font-medium">Tidak ada SPK yang cocok dengan filter</p>
            <p class="text-xs text-ink-500 mt-1">Coba ubah kata kunci atau rentang tanggal.</p>
        </div>
    @else
        {{-- Desktop table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-ink-50 text-ink-600 text-left text-xs uppercase tracking-wide">
                    <tr>
                        <th class="px-5 py-3 font-semibold">No. SPK</th>
                        <th class="px-5 py-3 font-semibold">CO / DN</th>
                        <th class="px-5 py-3 font-semibold">
                            Tanggal
                            <svg class="w-3 h-3 inline-block ml-0.5 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5" title="Diurutkan terbaru"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </th>
                        <th class="px-4 py-3 font-semibold text-center">Win</th>
                        <th class="px-5 py-3 font-semibold">Driver</th>
                        <th class="px-5 py-3 font-semibold">Kendaraan</th>
                        <th class="px-5 py-3 font-semibold">Area</th>
                        <th class="px-5 py-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($page as $r)
                        <tr class="border-t border-ink-100 hover:bg-ink-50/60 transition">
                            <td class="px-5 py-3 font-mono font-semibold text-ink-900 align-top">{{ $r->kporderdn_spk }}</td>
                            <td class="px-5 py-3 align-top">
                                <div class="font-medium text-ink-900">{{ $r->kporderdn_cocode }}</div>
                                <div class="text-xs text-ink-500">{{ $r->kporderdn_DN_final_code ?: '— DN belum terbit' }}</div>
                            </td>
                            <td class="px-5 py-3 text-xs text-ink-700 whitespace-nowrap align-top">
                                {{ \Illuminate\Support\Carbon::parse($r->kporderdn_codate)->format('d M Y') }}
                                <div class="text-ink-500">{{ \Illuminate\Support\Carbon::parse($r->kporderdn_codate)->format('H:i') }}</div>
                            </td>
                            <td class="px-4 py-3 text-center align-top">
                                @if ($r->kporderdn_win)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-brand-100 text-brand-700 text-xs font-bold ring-1 ring-brand-200">
                                        {{ $r->kporderdn_win }}
                                    </span>
                                @else
                                    <span class="text-ink-400 text-xs">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 align-top">
                                @php $drvId = trim((string) ($r->kporderdn_Driver_code ?? '')); @endphp
                                @if ($drvId === '')
                                    —
                                @else
                                    <div class="font-medium text-ink-900 leading-tight">
                                        {{ $driverNames[$drvId] ?? $drvId }}
                                    </div>
                                    @if (!empty($driverNames[$drvId]) && $driverNames[$drvId] !== $drvId)
                                        <div class="text-[10px] text-ink-400 font-mono leading-tight">{{ $drvId }}</div>
                                    @endif
                                @endif
                            </td>
                            <td class="px-5 py-3 align-top">
                                <div class="font-mono">{{ $r->kporderdn_vhcodeplan ?: '—' }}</div>
                                <div class="text-xs text-ink-500">{{ $r->kporderdn_typetruck }}</div>
                            </td>
                            <td class="px-5 py-3 text-xs align-top">
                                <div>{{ $r->rec_areacode }}</div>
                                <div class="text-ink-500">{{ $r->rec_comcode }}</div>
                            </td>
                            <td class="px-5 py-3 text-right align-top">
                                @if (isset($imported[$r->kporderdn_spk]))
                                    <span class="inline-flex items-center gap-1 text-xs bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-full font-medium ring-1 ring-inset ring-emerald-200">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        Sudah Diimpor
                                    </span>
                                @else
                                    <a href="{{ route('driver-hub.web.trips.rcm.import.form', $r->kporderdn_spk) }}"
                                       class="inline-flex items-center gap-1 text-xs bg-brand-600 hover:bg-brand-700 text-white px-3 py-1.5 rounded-lg font-medium whitespace-nowrap">
                                        Import
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile cards --}}
        <ul class="md:hidden divide-y divide-ink-100">
            @foreach ($page as $r)
                <li class="p-4">
                    <div class="flex items-start justify-between gap-3 mb-2">
                        <div class="min-w-0">
                            <p class="font-mono font-semibold text-ink-900">{{ $r->kporderdn_spk }}</p>
                            <p class="text-xs text-ink-500 mt-0.5">CO: {{ $r->kporderdn_cocode }}</p>
                            @if ($r->kporderdn_DN_final_code)
                                <p class="text-xs text-emerald-700 font-medium">DN: <span class="font-mono">{{ $r->kporderdn_DN_final_code }}</span></p>
                            @endif
                        </div>
                        @if (isset($imported[$r->kporderdn_spk]))
                            <span class="inline-flex items-center gap-1 text-[11px] bg-emerald-100 text-emerald-700 px-2 py-1 rounded-full font-medium ring-1 ring-inset ring-emerald-200">✓ Imported</span>
                        @else
                            <a href="{{ route('driver-hub.web.trips.rcm.import.form', $r->kporderdn_spk) }}"
                               class="text-xs bg-brand-600 hover:bg-brand-700 text-white px-3 py-1.5 rounded-lg font-medium whitespace-nowrap">Import →</a>
                        @endif
                    </div>
                    <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-xs text-ink-700">
                        <div><span class="text-ink-500">Tanggal:</span> {{ \Illuminate\Support\Carbon::parse($r->kporderdn_codate)->format('d M Y H:i') }}</div>
                        <div>
                            <span class="text-ink-500">Window:</span>
                            @if ($r->kporderdn_win)
                                <span class="font-semibold text-brand-700">{{ $r->kporderdn_win }}</span>
                            @else
                                <span class="text-ink-400">—</span>
                            @endif
                        </div>
                        <div><span class="text-ink-500">Area:</span> {{ $r->rec_areacode }}</div>
                        <div><span class="text-ink-500">Driver:</span>
                            @php $drvId = trim((string) ($r->kporderdn_Driver_code ?? '')); @endphp
                            @if ($drvId === '')
                                —
                            @else
                                {{ $driverNames[$drvId] ?? $drvId }}
                                @if (!empty($driverNames[$drvId]) && $driverNames[$drvId] !== $drvId)
                                    <span class="text-[10px] text-ink-400 font-mono">({{ $drvId }})</span>
                                @endif
                            @endif
                        </div>
                        <div><span class="text-ink-500">Kendaraan:</span> <span class="font-mono">{{ $r->kporderdn_vhcodeplan ?: '—' }}</span></div>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="p-4 border-t border-ink-100">{{ $page->links() }}</div>
    @endif
</div>
@endsection
