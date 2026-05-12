@extends('driver_hub::dispatcher.layout')
@section('title', 'SPK ' . $wo->code)
@section('page_title', 'SPK ' . $wo->code)
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-slate-900">Dashboard</a>
    <span class="px-1.5">/</span>
    <a href="{{ route('driver-hub.web.trips.index') }}" class="hover:text-slate-900">SPK</a>
    <span class="px-1.5">/</span><span class="text-slate-700 font-mono">{{ $wo->code }}</span>
@endsection

@section('page_actions')
    <a href="{{ route('driver-hub.web.trips.index') }}" class="text-sm text-slate-600 hover:text-slate-900 px-3 py-2 rounded-lg border border-slate-300">← Kembali</a>
    <a href="{{ route('driver-hub.web.trips.single.create') }}" class="text-sm bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-lg font-medium">+ Buat SPK lain</a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- ====== KOLOM KIRI: DETAIL ====== --}}
    <div class="lg:col-span-2 space-y-6">

        <section class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <p class="text-xs uppercase tracking-wider text-slate-500">Kode SPK</p>
                    <h2 class="text-xl font-mono font-semibold">{{ $wo->code }}</h2>
                    <p class="text-xs text-slate-500 mt-1">Diterbitkan {{ $wo->issued_at?->format('d M Y H:i') }} oleh {{ $wo->issuer?->full_name ?? '—' }}</p>
                </div>
                <span class="badge badge-{{ $wo->status }}">{{ $wo->status }}</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="rounded-lg bg-slate-50 p-3">
                    <p class="text-xs uppercase text-slate-500">Pool scan</p>
                    <p class="font-medium">{{ $wo->pool?->name }} ({{ $wo->pool?->code }})</p>
                    <p class="text-xs text-slate-500">Radius geofence: {{ $wo->pool?->radius_m }} m</p>
                </div>
                <div class="rounded-lg bg-slate-50 p-3">
                    <p class="text-xs uppercase text-slate-500">Berlaku sampai</p>
                    <p class="font-medium">{{ $wo->expires_at?->format('d M Y H:i') }}</p>
                </div>
                <div class="rounded-lg bg-slate-50 p-3">
                    <p class="text-xs uppercase text-slate-500">Required truck type</p>
                    <p class="font-medium">{{ $wo->required_truck_type ?: '—' }}</p>
                </div>
                <div class="rounded-lg bg-slate-50 p-3">
                    <p class="text-xs uppercase text-slate-500">Allow reassign</p>
                    <p class="font-medium">{{ $wo->allow_reassign ? 'Ya' : 'Tidak' }}</p>
                </div>
                <div class="md:col-span-2 rounded-lg bg-slate-50 p-3">
                    <p class="text-xs uppercase text-slate-500">Rute</p>
                    <p class="font-medium">{{ $wo->route_summary }}</p>
                </div>
            </div>
        </section>

        <section class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <h3 class="font-semibold mb-3">Saran Driver & Truck</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-xs uppercase text-slate-500">Suggested driver</p>
                    <p class="font-medium">{{ $wo->suggestedDriver?->full_name ?: '—' }}</p>
                    @if ($wo->suggestedDriver)
                        <p class="text-slate-500 text-xs">{{ $wo->suggestedDriver->username }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs uppercase text-slate-500">Suggested truck</p>
                    <p class="font-medium">{{ $wo->suggestedTruck?->plate_number ?: '—' }}</p>
                    @if ($wo->suggestedTruck)
                        <p class="text-slate-500 text-xs">{{ $wo->suggestedTruck->truck_type }}</p>
                    @endif
                </div>
            </div>
        </section>

        @if ($wo->delivery)
        <section class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-semibold">Delivery <span class="font-mono text-slate-700">{{ $wo->delivery->code }}</span></h3>
                <span class="badge badge-{{ $wo->delivery->status === 'delivered' ? 'closed' : 'issued' }}">{{ $wo->delivery->status }}</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm mb-4">
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                    <p class="text-xs uppercase text-emerald-700 font-semibold">Pickup</p>
                    <p class="font-medium">{{ $wo->delivery->pickup_label ?: '—' }}</p>
                    <p class="text-slate-600 text-xs">{{ $wo->delivery->pickup_address }}</p>
                </div>
                <div class="rounded-lg border border-rose-200 bg-rose-50 p-3">
                    <p class="text-xs uppercase text-rose-700 font-semibold">Drop</p>
                    <p class="font-medium">{{ $wo->delivery->drop_label ?: optional($wo->delivery->customer)->name ?: '—' }}</p>
                    <p class="text-slate-600 text-xs">{{ $wo->delivery->drop_address }}</p>
                </div>
            </div>

            @if ($wo->delivery->items->count())
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-slate-600 bg-slate-50">
                        <tr>
                            <th class="py-2 px-3 font-medium">SKU</th>
                            <th class="py-2 px-3 font-medium">Item</th>
                            <th class="py-2 px-3 font-medium text-right">Qty</th>
                            <th class="py-2 px-3 font-medium text-right">Berat (kg)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($wo->delivery->items as $it)
                        <tr class="border-t border-slate-100">
                            <td class="py-2 px-3 font-mono text-xs">{{ $it->sku ?: '—' }}</td>
                            <td class="py-2 px-3">{{ $it->item_name }}</td>
                            <td class="py-2 px-3 text-right">{{ $it->quantity }}</td>
                            <td class="py-2 px-3 text-right">{{ $it->weight_kg ?: '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <p class="text-xs text-slate-500">Tidak ada item terdaftar.</p>
            @endif
        </section>
        @endif
    </div>

    {{-- ====== KOLOM KANAN: QR / MANUAL ====== --}}
    <aside class="space-y-4">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 text-center">
            <h3 class="font-semibold">QR SPK</h3>
            <p class="text-xs text-slate-500 mb-4">Driver scan QR ini di pool untuk OPEN trip.</p>

            <div id="qr" class="grid place-content-center mx-auto p-3 bg-white rounded-lg border border-slate-200" style="width:240px;height:240px;"></div>

            <p class="mt-3 text-[10px] text-slate-500 break-all font-mono">{{ $wo->qr_token }}</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 text-center">
            <p class="text-xs uppercase tracking-wide text-slate-500">Manual code (fallback)</p>
            <p class="text-3xl font-mono font-bold tracking-widest mt-1">{{ $wo->manual_code }}</p>
            <p class="text-xs text-slate-500 mt-2">Dipakai kalau scanner tidak bisa membaca QR.</p>
        </div>
    </aside>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
    new QRCode(document.getElementById('qr'), {
        text: @json($wo->qr_token),
        width: 220,
        height: 220,
        correctLevel: QRCode.CorrectLevel.M
    });
</script>
@endsection
