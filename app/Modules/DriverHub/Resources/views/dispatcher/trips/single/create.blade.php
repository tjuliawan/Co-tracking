@extends('driver_hub::dispatcher.layout')
@section('title', 'Buat Single Trip')
@section('page_title', 'Buat Single Trip')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-slate-900">Dashboard</a>
    <span class="px-1.5">/</span>
    <a href="{{ route('driver-hub.web.trips.index') }}" class="hover:text-slate-900">SPK</a>
    <span class="px-1.5">/</span><span class="text-slate-700">Single Trip</span>
@endsection

@section('content')
<form method="POST" action="{{ route('driver-hub.web.trips.single.store') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    @csrf

    {{-- ============ KOLOM KIRI: FORM ============ --}}
    <div class="lg:col-span-2 space-y-6">

        {{-- 1. Identitas --}}
        <section class="bg-white rounded-xl border border-slate-200 shadow-sm">
            <header class="px-5 py-4 border-b border-slate-200 flex items-center gap-3">
                <span class="w-7 h-7 rounded-full bg-orange-100 text-orange-700 grid place-content-center text-sm font-semibold">1</span>
                <div>
                    <h2 class="font-semibold">Identitas SPK</h2>
                    <p class="text-xs text-slate-500">Tentukan branch operasi & pool tempat driver scan-open.</p>
                </div>
            </header>
            <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                <label class="block">
                    <span class="text-sm text-slate-700">Branch <span class="text-rose-500">*</span></span>
                    <select name="branch_id" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-orange-500 focus:ring-orange-500">
                        <option value="">— pilih branch —</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}" @selected(old('branch_id') == $b->id)>{{ $b->name }} ({{ $b->code }})</option>
                        @endforeach
                    </select>
                </label>

                <label class="block">
                    <span class="text-sm text-slate-700">Pool (titik scan) <span class="text-rose-500">*</span></span>
                    <select name="pool_id" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-orange-500 focus:ring-orange-500">
                        <option value="">— pilih pool —</option>
                        @foreach ($pools as $p)
                            <option value="{{ $p->id }}" @selected(old('pool_id') == $p->id)>{{ $p->name }} ({{ $p->code }})</option>
                        @endforeach
                    </select>
                </label>

                <label class="block">
                    <span class="text-sm text-slate-700">Diterbitkan oleh</span>
                    <select name="issued_by_id" class="mt-1 w-full rounded-lg border-slate-300">
                        @foreach ($admins as $a)
                            <option value="{{ $a->id }}" @selected(old('issued_by_id') == $a->id)>{{ $a->full_name }} ({{ $a->username }})</option>
                        @endforeach
                    </select>
                </label>

                <label class="block">
                    <span class="text-sm text-slate-700">Required truck type</span>
                    <input type="text" name="required_truck_type" value="{{ old('required_truck_type') }}" placeholder="mis. box_4ton" class="mt-1 w-full rounded-lg border-slate-300">
                </label>

                <label class="block">
                    <span class="text-sm text-slate-700">Scheduled at</span>
                    <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" class="mt-1 w-full rounded-lg border-slate-300">
                </label>

                <label class="block">
                    <span class="text-sm text-slate-700">Expires at (opsional)</span>
                    <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}" class="mt-1 w-full rounded-lg border-slate-300">
                </label>

                <label class="block md:col-span-3">
                    <span class="text-sm text-slate-700">Catatan SPK</span>
                    <textarea name="notes" rows="2" class="mt-1 w-full rounded-lg border-slate-300" placeholder="Catatan untuk driver…">{{ old('notes') }}</textarea>
                </label>
            </div>
        </section>

        {{-- 2. Saran Driver & Truck --}}
        <section class="bg-white rounded-xl border border-slate-200 shadow-sm">
            <header class="px-5 py-4 border-b border-slate-200 flex items-center gap-3">
                <span class="w-7 h-7 rounded-full bg-orange-100 text-orange-700 grid place-content-center text-sm font-semibold">2</span>
                <div>
                    <h2 class="font-semibold">Saran Driver & Truck</h2>
                    <p class="text-xs text-slate-500">Tetapkan driver/truck rekomendasi atau biarkan kosong.</p>
                </div>
            </header>
            <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                <label class="block">
                    <span class="text-sm text-slate-700">Suggested driver</span>
                    <select name="suggested_driver_id" class="mt-1 w-full rounded-lg border-slate-300">
                        <option value="">— tanpa saran —</option>
                        @foreach ($drivers as $d)
                            <option value="{{ $d->id }}" @selected(old('suggested_driver_id') == $d->id)>{{ $d->full_name }} ({{ $d->username }})</option>
                        @endforeach
                    </select>
                </label>

                <label class="block">
                    <span class="text-sm text-slate-700">Suggested truck</span>
                    <select name="suggested_truck_id" class="mt-1 w-full rounded-lg border-slate-300">
                        <option value="">— tanpa saran —</option>
                        @foreach ($trucks as $t)
                            <option value="{{ $t->id }}" @selected(old('suggested_truck_id') == $t->id)>{{ $t->plate_number }} ({{ $t->truck_type }})</option>
                        @endforeach
                    </select>
                </label>

                <label class="flex items-start gap-3 mt-6 p-3 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer">
                    <input type="hidden" name="allow_reassign" value="0">
                    <input type="checkbox" name="allow_reassign" value="1" @checked(old('allow_reassign')) class="mt-0.5 rounded border-slate-300">
                    <span class="text-sm text-slate-700">
                        <strong>Allow reassign</strong>
                        <span class="block text-xs text-slate-500">Boleh diambil driver/truck lain.</span>
                    </span>
                </label>
            </div>
        </section>

        {{-- 3. Pickup --}}
        <section class="bg-white rounded-xl border border-slate-200 shadow-sm">
            <header class="px-5 py-4 border-b border-slate-200 flex items-center gap-3">
                <span class="w-7 h-7 rounded-full bg-orange-100 text-orange-700 grid place-content-center text-sm font-semibold">3</span>
                <div>
                    <h2 class="font-semibold">Pickup point</h2>
                    <p class="text-xs text-slate-500">Lokasi muat barang.</p>
                </div>
            </header>
            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="block">
                    <span class="text-sm text-slate-700">Label</span>
                    <input type="text" name="pickup[label]" value="{{ old('pickup.label') }}" placeholder="Pabrik Bekasi" class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <label class="block">
                    <span class="text-sm text-slate-700">Alamat</span>
                    <input type="text" name="pickup[address]" value="{{ old('pickup.address') }}" placeholder="Jl. Industri Raya 12" class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <label class="block">
                    <span class="text-sm text-slate-700">Latitude</span>
                    <input type="number" step="0.0000001" name="pickup[latitude]" value="{{ old('pickup.latitude') }}" class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <label class="block">
                    <span class="text-sm text-slate-700">Longitude</span>
                    <input type="number" step="0.0000001" name="pickup[longitude]" value="{{ old('pickup.longitude') }}" class="mt-1 w-full rounded-lg border-slate-300">
                </label>
            </div>
        </section>

        {{-- 4. Drop --}}
        <section class="bg-white rounded-xl border border-slate-200 shadow-sm">
            <header class="px-5 py-4 border-b border-slate-200 flex items-center gap-3">
                <span class="w-7 h-7 rounded-full bg-orange-100 text-orange-700 grid place-content-center text-sm font-semibold">4</span>
                <div>
                    <h2 class="font-semibold">Drop point</h2>
                    <p class="text-xs text-slate-500">Pilih customer master <em>atau</em> isi label/alamat manual.</p>
                </div>
            </header>
            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="block md:col-span-2">
                    <span class="text-sm text-slate-700">Customer (master)</span>
                    <select name="drop[customer_id]" class="mt-1 w-full rounded-lg border-slate-300">
                        <option value="">— tanpa customer master —</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}" @selected(old('drop.customer_id') == $c->id)>{{ $c->name }} — {{ $c->address }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-sm text-slate-700">Label (opsional)</span>
                    <input type="text" name="drop[label]" value="{{ old('drop.label') }}" placeholder="Depo Cibitung" class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <label class="block">
                    <span class="text-sm text-slate-700">Alamat (opsional)</span>
                    <input type="text" name="drop[address]" value="{{ old('drop.address') }}" placeholder="Jl. Cibitung Raya 5" class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <label class="block">
                    <span class="text-sm text-slate-700">Latitude</span>
                    <input type="number" step="0.0000001" name="drop[latitude]" value="{{ old('drop.latitude') }}" class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <label class="block">
                    <span class="text-sm text-slate-700">Longitude</span>
                    <input type="number" step="0.0000001" name="drop[longitude]" value="{{ old('drop.longitude') }}" class="mt-1 w-full rounded-lg border-slate-300">
                </label>
            </div>
        </section>

        {{-- 5. Items --}}
        <section class="bg-white rounded-xl border border-slate-200 shadow-sm">
            <header class="px-5 py-4 border-b border-slate-200 flex items-center gap-3">
                <span class="w-7 h-7 rounded-full bg-orange-100 text-orange-700 grid place-content-center text-sm font-semibold">5</span>
                <div>
                    <h2 class="font-semibold">Item Muatan <span class="text-xs font-normal text-slate-500">(opsional)</span></h2>
                    <p class="text-xs text-slate-500">Tambah baris untuk tiap jenis barang.</p>
                </div>
            </header>
            <div class="p-5">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm" id="items-table">
                        <thead class="text-left text-slate-600 bg-slate-50">
                            <tr>
                                <th class="py-2 px-3 font-medium">SKU</th>
                                <th class="py-2 px-3 font-medium">Nama Barang</th>
                                <th class="py-2 px-3 w-24 font-medium">Qty</th>
                                <th class="py-2 px-3 w-28 font-medium">Berat (kg)</th>
                                <th class="py-2 px-3 font-medium">Catatan</th>
                                <th class="py-2 px-3 w-12"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $oldItems = old('items', [['sku' => '', 'item_name' => '', 'quantity' => 1, 'weight_kg' => '', 'notes' => '']]);
                            @endphp
                            @foreach ($oldItems as $i => $row)
                                <tr class="border-t border-slate-100">
                                    <td class="px-2 py-1"><input type="text" name="items[{{ $i }}][sku]" value="{{ $row['sku'] ?? '' }}" class="w-full rounded border-slate-300"></td>
                                    <td class="px-2 py-1"><input type="text" name="items[{{ $i }}][item_name]" value="{{ $row['item_name'] ?? '' }}" class="w-full rounded border-slate-300"></td>
                                    <td class="px-2 py-1"><input type="number" min="1" name="items[{{ $i }}][quantity]" value="{{ $row['quantity'] ?? 1 }}" class="w-full rounded border-slate-300"></td>
                                    <td class="px-2 py-1"><input type="number" step="0.01" name="items[{{ $i }}][weight_kg]" value="{{ $row['weight_kg'] ?? '' }}" class="w-full rounded border-slate-300"></td>
                                    <td class="px-2 py-1"><input type="text" name="items[{{ $i }}][notes]" value="{{ $row['notes'] ?? '' }}" class="w-full rounded border-slate-300"></td>
                                    <td class="px-2 py-1 text-center"><button type="button" onclick="this.closest('tr').remove()" class="text-rose-600 text-xs">×</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button type="button" id="add-item" class="mt-3 text-sm text-orange-600 hover:underline">+ Tambah baris</button>
            </div>
        </section>
    </div>

    {{-- ============ KOLOM KANAN: SUMMARY / SUBMIT ============ --}}
    <aside class="lg:col-span-1">
        <div class="lg:sticky lg:top-20 space-y-4">
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                <h3 class="font-semibold mb-1">Ringkasan SPK</h3>
                <p class="text-xs text-slate-500 mb-4">Periksa data sebelum menerbitkan.</p>

                <ul class="space-y-3 text-sm">
                    <li class="flex items-start gap-3">
                        <span class="w-2 h-2 mt-1.5 rounded-full bg-orange-500"></span>
                        <span><strong>Status awal:</strong> <span class="badge badge-issued ml-1">issued</span></span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-2 h-2 mt-1.5 rounded-full bg-orange-500"></span>
                        <span>QR token & manual code 8 digit dibuat otomatis.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-2 h-2 mt-1.5 rounded-full bg-orange-500"></span>
                        <span>SPK berlaku <strong>8 jam</strong> kalau <em>expires_at</em> kosong.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-2 h-2 mt-1.5 rounded-full bg-orange-500"></span>
                        <span>Driver akan menerima SPK ini di endpoint <code class="text-xs">GET /work-orders</code>.</span>
                    </li>
                </ul>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-2">
                <button type="submit" class="w-full rounded-lg bg-orange-600 hover:bg-orange-700 text-white px-5 py-2.5 font-medium">
                    Terbitkan SPK
                </button>
                <a href="{{ route('driver-hub.web.trips.index') }}" class="block text-center text-sm text-slate-600 hover:text-slate-900 py-1">
                    Batal
                </a>
            </div>

            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-xs text-amber-900">
                <p class="font-semibold mb-1">Tips</p>
                <p>Centang <strong>Allow reassign</strong> kalau SPK boleh diambil driver mana saja (open pool).</p>
            </div>
        </div>
    </aside>
</form>

<script>
    document.getElementById('add-item').addEventListener('click', () => {
        const tbody = document.querySelector('#items-table tbody');
        const i = tbody.children.length;
        const tr = document.createElement('tr');
        tr.className = 'border-t border-slate-100';
        tr.innerHTML = `
            <td class="px-2 py-1"><input type="text" name="items[${i}][sku]" class="w-full rounded border-slate-300"></td>
            <td class="px-2 py-1"><input type="text" name="items[${i}][item_name]" class="w-full rounded border-slate-300"></td>
            <td class="px-2 py-1"><input type="number" min="1" name="items[${i}][quantity]" value="1" class="w-full rounded border-slate-300"></td>
            <td class="px-2 py-1"><input type="number" step="0.01" name="items[${i}][weight_kg]" class="w-full rounded border-slate-300"></td>
            <td class="px-2 py-1"><input type="text" name="items[${i}][notes]" class="w-full rounded border-slate-300"></td>
            <td class="px-2 py-1 text-center"><button type="button" onclick="this.closest('tr').remove()" class="text-rose-600 text-xs">×</button></td>
        `;
        tbody.appendChild(tr);
    });
</script>
@endsection
