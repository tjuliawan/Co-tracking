@extends('driver_hub::dispatcher.layout')
@section('title', 'Master Titik')
@section('page_title', 'Master Titik (POOL / PABRIK / DEPO)')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Master Titik</span>
@endsection

@section('page_actions')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('driver-hub.web.master.longlat.template') }}"
           class="inline-flex items-center gap-1.5 text-sm border border-ink-200 hover:bg-ink-50 text-ink-700 px-4 py-2 rounded-lg font-medium">
            ⬇ Template CSV
        </a>
        <a href="{{ route('driver-hub.web.master.longlat.import.form') }}"
           class="inline-flex items-center gap-1.5 text-sm border border-brand-300 text-brand-700 hover:bg-brand-50 px-4 py-2 rounded-lg font-medium">
            Import CSV
        </a>
        <a href="{{ route('driver-hub.web.master.longlat.create') }}"
           class="inline-flex items-center gap-1.5 text-sm bg-gradient-to-br from-brand-500 to-brand-600 hover:from-brand-600 hover:to-brand-700 text-white px-4 py-2 rounded-lg font-medium shadow-brand transition">
            + Tambah Titik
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
    <form method="GET" class="p-4 sm:p-5 border-b border-ink-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-stretch">
        <div class="relative sm:col-span-2 lg:col-span-7">
            <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari kode / nama / alamat…" class="w-full text-sm pl-9 pr-3 py-2" style="padding-left: 2.5rem;">
        </div>
        <select name="codedesc" class="text-sm lg:col-span-3 py-2">
            <option value="">Semua tipe</option>
            @foreach ($codedescOptions as $opt)
                <option value="{{ $opt }}" @selected($codedesc === $opt)>{{ $opt }}</option>
            @endforeach
        </select>
        <div class="flex gap-2 lg:col-span-2">
            <button class="bg-ink-900 hover:bg-ink-800 text-white px-4 py-2 rounded-lg text-sm flex-1 font-medium">Cari</button>
            <a href="{{ route('driver-hub.web.master.longlat.index') }}" class="border border-ink-200 hover:bg-ink-50 px-3 py-2 rounded-lg text-sm">Reset</a>
        </div>
    </form>

    @if ($rows->isEmpty())
        <div class="p-12 text-center text-sm text-ink-500">
            Belum ada titik. Klik <span class="font-medium text-ink-700">+ Tambah Titik</span> untuk menambahkan.
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-ink-50 text-ink-600 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="text-left px-4 py-3">Kode</th>
                        <th class="text-left px-4 py-3">Tipe</th>
                        <th class="text-left px-4 py-3">Nama</th>
                        <th class="text-left px-4 py-3">Koordinat</th>
                        <th class="text-left px-4 py-3">Alamat</th>
                        <th class="text-center px-4 py-3">Status</th>
                        <th class="text-right px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                    @foreach ($rows as $row)
                        @php
                            $badge = match ($row->drv_codedesc) {
                                'POOL'   => 'bg-sky-100 text-sky-800',
                                'PABRIK' => 'bg-amber-100 text-amber-800',
                                'DEPO'   => 'bg-emerald-100 text-emerald-800',
                                default  => 'bg-ink-100 text-ink-700',
                            };
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-mono text-ink-900">{{ $row->drv_code_longlat }}</td>
                            <td class="px-4 py-3"><span class="inline-block text-xs px-2 py-0.5 rounded-full {{ $badge }}">{{ $row->drv_codedesc }}</span></td>
                            <td class="px-4 py-3 font-medium text-ink-900">{{ $row->drv_name }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-ink-600">{{ number_format((float) $row->drv_latitude, 6) }}, {{ number_format((float) $row->drv_longitude, 6) }}</td>
                            <td class="px-4 py-3 text-ink-600 max-w-xs truncate">{{ $row->drv_address }}</td>
                            <td class="px-4 py-3 text-center">
                                @if ($row->rec_status)
                                    <span class="inline-block text-xs px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Aktif</span>
                                @else
                                    <span class="inline-block text-xs px-2 py-0.5 rounded-full bg-ink-100 text-ink-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('driver-hub.web.master.longlat.edit', $row->id) }}"
                                       class="text-xs text-brand-700 hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('driver-hub.web.master.longlat.destroy', $row->id) }}"
                                          onsubmit="return confirm('Hapus titik {{ $row->drv_code_longlat }}?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-ink-100">
            {{ $rows->links() }}
        </div>
    @endif
</div>
@endsection
