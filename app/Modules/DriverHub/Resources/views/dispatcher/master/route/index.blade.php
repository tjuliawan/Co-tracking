@extends('driver_hub::dispatcher.layout')
@section('title', 'Master Rute')
@section('page_title', 'Master Rute')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Master Rute</span>
@endsection

@section('page_actions')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('driver-hub.web.master.route.template') }}"
           class="inline-flex items-center gap-1.5 text-sm border border-ink-200 hover:bg-ink-50 text-ink-700 px-4 py-2 rounded-lg font-medium">
            ⬇ Template CSV
        </a>
        <a href="{{ route('driver-hub.web.master.route.import.form') }}"
           class="inline-flex items-center gap-1.5 text-sm border border-brand-300 text-brand-700 hover:bg-brand-50 px-4 py-2 rounded-lg font-medium">
            Import CSV
        </a>
        <a href="{{ route('driver-hub.web.master.route.create') }}"
           class="inline-flex items-center gap-1.5 text-sm bg-gradient-to-br from-brand-500 to-brand-600 hover:from-brand-600 hover:to-brand-700 text-white px-4 py-2 rounded-lg font-medium shadow-brand transition">
            + Tambah Rute
        </a>
    </div>
@endsection

@section('content')
@if (session('success'))
    <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-2 rounded-lg text-sm">
        {{ session('success') }}
    </div>
@endif

@if (session('import_errors') && count(session('import_errors')) > 0)
    <div class="mb-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-lg text-sm">
        <div class="px-4 py-2 font-medium border-b border-amber-200">Baris yang dilewati saat import ({{ count(session('import_errors')) }})</div>
        <ul class="max-h-56 overflow-y-auto text-xs px-4 py-2 space-y-1">
            @foreach (session('import_errors') as $err)
                <li>Baris {{ $err['row'] }}@if (!empty($err['code'])) (<code>{{ $err['code'] }}</code>)@endif: {{ $err['message'] }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
    <form method="GET" class="p-4 sm:p-5 border-b border-ink-200 grid grid-cols-1 sm:grid-cols-12 gap-3 items-stretch">
        <div class="relative sm:col-span-10">
            <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari kode rute / deskripsi…" class="w-full text-sm pl-9 pr-3 py-2" style="padding-left: 2.5rem;">
        </div>
        <div class="flex gap-2 sm:col-span-2">
            <button class="bg-ink-900 hover:bg-ink-800 text-white px-4 py-2 rounded-lg text-sm flex-1 font-medium">Cari</button>
            <a href="{{ route('driver-hub.web.master.route.index') }}" class="border border-ink-200 hover:bg-ink-50 px-3 py-2 rounded-lg text-sm">Reset</a>
        </div>
    </form>

    @if ($rows->isEmpty())
        <div class="p-12 text-center text-sm text-ink-500">
            Belum ada rute. Klik <span class="font-medium text-ink-700">+ Tambah Rute</span> untuk menambahkan.
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm" id="route-table">
                <thead class="bg-ink-50 text-ink-600 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="text-left px-4 py-3 w-5"></th>
                        <th class="text-left px-4 py-3">Kode Rute</th>
                        <th class="text-left px-4 py-3">Deskripsi</th>
                        <th class="text-left px-4 py-3">Sequence Titik</th>
                        <th class="text-center px-4 py-3">Status</th>
                        <th class="text-right px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                    @foreach ($rows as $row)
                        @php
                            $pts = collect([$row->point1, $row->point2, $row->point3, $row->point4, $row->point5, $row->point6])->filter()->values();
                            $detailId = 'route-detail-' . $row->id;
                        @endphp

                        {{-- Main row --}}
                        <tr class="hover:bg-ink-50/60 cursor-pointer route-main-row" data-target="{{ $detailId }}" title="Klik untuk lihat detail titik rute">
                            <td class="pl-4 pr-0 py-3 w-5 text-ink-400">
                                <span class="route-toggle-icon transition-transform duration-200 inline-block text-xs">▶</span>
                            </td>
                            <td class="px-4 py-3 font-mono text-ink-900">{{ $row->route_vhcl_code }}</td>
                            <td class="px-4 py-3 text-ink-700">{{ $row->drv_route_desc ?? '—' }}</td>
                            <td class="px-4 py-3 text-ink-500 text-xs">
                                @if ($pts->isEmpty())
                                    <span class="text-ink-400 italic">Belum ada titik</span>
                                @else
                                    <div class="flex flex-wrap items-center gap-1">
                                        @foreach ($pts as $i => $p)
                                            @php
                                                $badgeColor = match ($p->drv_codedesc) {
                                                    'POOL'   => 'bg-slate-100 text-slate-700',
                                                    'PABRIK' => 'bg-emerald-100 text-emerald-700',
                                                    'DEPO'   => 'bg-rose-100 text-rose-700',
                                                    'SPBU'   => 'bg-orange-100 text-orange-700',
                                                    default  => 'bg-ink-100 text-ink-600',
                                                };
                                            @endphp
                                            @if ($i > 0)<span class="text-ink-300">→</span>@endif
                                            <span class="inline-flex items-center gap-1 text-[10px] px-1.5 py-0.5 rounded {{ $badgeColor }} font-semibold uppercase">
                                                {{ $p->drv_codedesc }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($row->rec_status)
                                    <span class="inline-block text-xs px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Aktif</span>
                                @else
                                    <span class="inline-block text-xs px-2 py-0.5 rounded-full bg-ink-100 text-ink-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2" onclick="event.stopPropagation()">
                                    <a href="{{ route('driver-hub.web.master.route.edit', $row->id) }}"
                                       class="text-xs text-brand-700 hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('driver-hub.web.master.route.destroy', $row->id) }}"
                                          onsubmit="return confirm('Hapus rute {{ $row->route_vhcl_code }}?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        {{-- Detail row (hidden by default) --}}
                        <tr id="{{ $detailId }}" class="route-detail-row hidden bg-gradient-to-b from-ink-50/80 to-white">
                            <td colspan="6" class="px-4 pb-4 pt-2">
                                @if ($pts->isEmpty())
                                    <p class="text-xs text-ink-400 italic">Belum ada titik terdaftar untuk rute ini.</p>
                                @else
                                    <p class="text-[10px] uppercase tracking-widest text-ink-400 font-semibold mb-3">Detail Titik Rute — {{ $row->route_vhcl_code }}</p>
                                    <div class="flex flex-wrap gap-3">
                                        @foreach ($pts as $i => $p)
                                            @php
                                                $ptBadge = match ($p->drv_codedesc) {
                                                    'POOL'   => ['badge' => 'bg-slate-100 text-slate-700 ring-slate-200', 'card' => 'border-slate-200 bg-slate-50/60', 'dot' => 'bg-slate-500'],
                                                    'PABRIK' => ['badge' => 'bg-emerald-100 text-emerald-700 ring-emerald-200', 'card' => 'border-emerald-200 bg-emerald-50/60', 'dot' => 'bg-emerald-500'],
                                                    'DEPO'   => ['badge' => 'bg-rose-100 text-rose-700 ring-rose-200', 'card' => 'border-rose-200 bg-rose-50/60', 'dot' => 'bg-rose-500'],
                                                    'SPBU'   => ['badge' => 'bg-orange-100 text-orange-700 ring-orange-200', 'card' => 'border-orange-200 bg-orange-50/60', 'dot' => 'bg-orange-500'],
                                                    default  => ['badge' => 'bg-ink-100 text-ink-600 ring-ink-200', 'card' => 'border-ink-200 bg-ink-50/60', 'dot' => 'bg-ink-400'],
                                                };
                                            @endphp
                                            <div class="flex items-start gap-2.5 border {{ $ptBadge['card'] }} rounded-xl p-3 min-w-[140px] max-w-[200px]">
                                                {{-- Nomor urut --}}
                                                <div class="flex-none flex flex-col items-center gap-1">
                                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-ink-900 text-white text-[10px] font-bold flex-none">{{ $i + 1 }}</span>
                                                    @if ($i < $pts->count() - 1)
                                                        <span class="w-px flex-1 min-h-[12px] bg-ink-200 block"></span>
                                                    @endif
                                                </div>
                                                <div class="min-w-0">
                                                    {{-- Codedesc badge --}}
                                                    <span class="inline-flex items-center gap-1 text-[9px] px-1.5 py-0.5 rounded ring-1 {{ $ptBadge['badge'] }} font-bold uppercase tracking-wide mb-1">
                                                        <span class="w-1.5 h-1.5 rounded-full {{ $ptBadge['dot'] }}"></span>
                                                        {{ $p->drv_codedesc }}
                                                    </span>
                                                    {{-- Nama --}}
                                                    <div class="text-xs font-semibold text-ink-900 leading-tight">{{ $p->drv_name }}</div>
                                                    {{-- Kode --}}
                                                    <div class="text-[10px] font-mono text-ink-500 mt-0.5">{{ $p->drv_code_longlat }}</div>
                                                    {{-- Koordinat --}}
                                                    @if ($p->drv_latitude && $p->drv_longitude)
                                                        <div class="text-[9px] text-ink-400 mt-1 tabular-nums">
                                                            {{ number_format((float)$p->drv_latitude, 6) }},
                                                            {{ number_format((float)$p->drv_longitude, 6) }}
                                                        </div>
                                                    @else
                                                        <div class="text-[9px] text-amber-500 mt-1">⚠ Koordinat belum diisi</div>
                                                    @endif
                                                </div>
                                            </div>
                                            @if ($i < $pts->count() - 1)
                                                <div class="self-center text-ink-300 text-sm font-light mt-1">→</div>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <script>
            document.querySelectorAll('.route-main-row').forEach(function (row) {
                row.addEventListener('click', function () {
                    var targetId = row.getAttribute('data-target');
                    var detailRow = document.getElementById(targetId);
                    var icon = row.querySelector('.route-toggle-icon');
                    if (detailRow) {
                        var isHidden = detailRow.classList.toggle('hidden');
                        if (icon) icon.style.transform = isHidden ? 'rotate(0deg)' : 'rotate(90deg)';
                    }
                });
            });
        </script>
        <div class="p-4 border-t border-ink-100">
            {{ $rows->links() }}
        </div>
    @endif
</div>
@endsection
