@extends('driver_hub::dispatcher.layout')
@section('title', 'Daftar SPK')
@section('page_title', 'Daftar SPK')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Daftar SPK</span>
@endsection

@section('page_actions')
    <a href="{{ route('driver-hub.web.trips.single.create') }}"
       class="inline-flex items-center gap-1.5 text-sm bg-gradient-to-br from-brand-500 to-brand-600 hover:from-brand-600 hover:to-brand-700 text-white px-4 py-2 rounded-lg font-medium shadow-brand transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        <span class="hidden sm:inline">Buat Single Trip</span><span class="sm:hidden">Buat</span>
    </a>
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">

    {{-- Filters --}}
    <form method="GET" class="p-4 border-b border-ink-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="relative sm:col-span-2 lg:col-span-1">
            <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari kode SPK / manual code…"
                   class="w-full pl-9 text-sm">
        </div>

        <select name="status" class="text-sm">
            <option value="">Semua status</option>
            @foreach ($statuses as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
            @endforeach
        </select>

        <select name="branch_id" class="text-sm">
            <option value="">Semua branch</option>
            @foreach ($branches as $b)
                <option value="{{ $b->id }}" @selected((string) $branchId === (string) $b->id)>{{ $b->name }} ({{ $b->code }})</option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button class="bg-ink-900 hover:bg-ink-800 text-white px-4 py-2 rounded-lg text-sm flex-1 transition">Filter</button>
            <a href="{{ route('driver-hub.web.trips.index') }}" class="border border-ink-200 hover:bg-ink-50 px-4 py-2 rounded-lg text-sm transition">Reset</a>
        </div>
    </form>

    @if ($workOrders->isEmpty())
        <div class="p-12 text-center">
            <div class="mx-auto w-14 h-14 rounded-full bg-ink-100 grid place-content-center mb-3">
                <svg class="w-7 h-7 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <p class="text-sm text-ink-500">Tidak ada SPK yang cocok.</p>
        </div>
    @else
        {{-- Desktop table --}}
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-ink-50 text-ink-600 text-left">
                    <tr>
                        <th class="px-5 py-3 font-medium">Kode SPK</th>
                        <th class="px-5 py-3 font-medium">Branch / Pool</th>
                        <th class="px-5 py-3 font-medium">Pickup → Drop</th>
                        <th class="px-5 py-3 font-medium">Driver / Truck</th>
                        <th class="px-5 py-3 font-medium">Diterbitkan</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($workOrders as $wo)
                        <tr class="border-t border-ink-100 hover:bg-ink-50/50 transition">
                            <td class="px-5 py-3">
                                <p class="font-mono text-ink-900 font-semibold">{{ $wo->code }}</p>
                                <p class="text-xs text-ink-500">Manual: <span class="font-mono">{{ $wo->manual_code }}</span></p>
                            </td>
                            <td class="px-5 py-3">
                                <p>{{ $wo->pool?->branch?->name ?: '—' }}</p>
                                <p class="text-xs text-ink-500">{{ $wo->pool?->name }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <p class="text-xs flex items-center gap-1.5">
                                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    {{ $wo->delivery?->pickup_label ?: '—' }}
                                </p>
                                <p class="text-xs flex items-center gap-1.5 mt-0.5">
                                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    {{ $wo->delivery?->drop_label ?: '—' }}
                                </p>
                            </td>
                            <td class="px-5 py-3">
                                <p>{{ $wo->suggestedDriver?->full_name ?: '—' }}</p>
                                <p class="text-xs text-ink-500 font-mono">{{ $wo->suggestedTruck?->plate_number ?: '—' }}</p>
                            </td>
                            <td class="px-5 py-3 text-ink-600 whitespace-nowrap">
                                {{ $wo->issued_at?->format('d M Y') }}<br>
                                <span class="text-xs text-ink-500">{{ $wo->issued_at?->format('H:i') }}</span>
                            </td>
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

        {{-- Mobile / tablet cards --}}
        <ul class="lg:hidden divide-y divide-ink-100">
            @foreach ($workOrders as $wo)
                <li>
                    <a href="{{ route('driver-hub.web.trips.show', $wo->id) }}" class="block p-4 hover:bg-ink-50/60 transition">
                        <div class="flex items-start justify-between gap-3 mb-2">
                            <div class="min-w-0">
                                <p class="font-mono font-semibold text-ink-900">{{ $wo->code }}</p>
                                <p class="text-[11px] text-ink-500">Manual <span class="font-mono">{{ $wo->manual_code }}</span></p>
                            </div>
                            <span class="badge badge-{{ $wo->status }}">{{ $wo->status }}</span>
                        </div>

                        <div class="space-y-1.5 text-sm">
                            <p class="flex items-start gap-2">
                                <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 mt-1.5 flex-none"></span>
                                <span class="text-ink-700 truncate">{{ $wo->delivery?->pickup_label ?: '—' }}</span>
                            </p>
                            <p class="flex items-start gap-2">
                                <span class="inline-block w-2 h-2 rounded-full bg-rose-500 mt-1.5 flex-none"></span>
                                <span class="text-ink-700 truncate">{{ $wo->delivery?->drop_label ?: '—' }}</span>
                            </p>
                        </div>

                        <div class="mt-3 pt-3 border-t border-ink-100 flex items-center justify-between text-xs text-ink-500">
                            <span>{{ $wo->pool?->name ?: '—' }} · {{ $wo->suggestedDriver?->full_name ?: 'No driver' }}</span>
                            <span>{{ $wo->issued_at?->format('d M H:i') }}</span>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="p-4 border-t border-ink-200">
            {{ $workOrders->links() }}
        </div>
    @endif
</div>
@endsection
