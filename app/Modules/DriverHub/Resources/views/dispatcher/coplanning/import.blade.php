@extends('driver_hub::dispatcher.layout')
@section('title', 'Import CO Planning')
@section('page_title', 'Import Excel CO Planning')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span>
    <a href="{{ route('driver-hub.web.coplanning.index') }}" class="hover:text-ink-900">CO Planning</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Import</span>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-ink-200 shadow-card p-6">
        <h2 class="text-base font-semibold text-ink-900 mb-1">Upload File Excel</h2>
        <p class="text-sm text-ink-500 mb-4">
            Upload file mentahan dari client (.xlsx / .xls). Data akan disimpan apa adanya —
            tidak dicocokkan ke master data manapun, dan tidak terhubung ke SPK yang sudah berjalan.
        </p>

        @if ($errors->any())
            <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-2 rounded-lg text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('driver-hub.web.coplanning.import.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-ink-700 mb-1">Periode</label>
                <p class="text-xs text-ink-500 mb-2">Rentang tanggal data mentahan ini berlaku — biasanya 1 minggu, tapi bebas disesuaikan.</p>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] text-ink-500 mb-1">Dari tanggal</label>
                        <input type="date" name="period_start" value="{{ old('period_start', now()->format('Y-m-d')) }}" required
                               class="w-full border border-ink-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] text-ink-500 mb-1">Sampai tanggal</label>
                        <input type="date" name="period_end" value="{{ old('period_end', now()->addDays(6)->format('Y-m-d')) }}" required
                               class="w-full border border-ink-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-ink-700 mb-1">File Excel</label>
                <input type="file" name="file" accept=".xlsx,.xls" required
                       class="block w-full text-sm border border-ink-200 rounded-lg px-3 py-2">
                <p class="text-xs text-ink-500 mt-1">Maksimal 10 MB. Baris kosong total otomatis dilewati.</p>
            </div>
            <div class="flex items-center gap-2 pt-2">
                <button type="submit"
                        class="bg-gradient-to-br from-brand-500 to-brand-600 hover:from-brand-600 hover:to-brand-700 text-white px-4 py-2 rounded-lg text-sm font-medium shadow-brand">
                    Upload & Import
                </button>
                <a href="{{ route('driver-hub.web.coplanning.index') }}"
                   class="border border-ink-200 hover:bg-ink-50 px-4 py-2 rounded-lg text-sm">Batal</a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-ink-200 shadow-card p-6">
        <h2 class="text-base font-semibold text-ink-900 mb-1">Kolom yang Dikenali</h2>
        <p class="text-sm text-ink-500 mb-3">
            Baris header (baris pertama) di file Excel dicocokkan by NAMA kolom, jadi urutan kolom bebas.
            Kolom di luar daftar ini akan diabaikan. Ada 2 format mentahan client yang dikenali —
            <strong>formatnya dideteksi otomatis</strong> dari header file, tidak perlu dipilih manual.
        </p>

        <p class="text-xs font-semibold text-ink-700 mb-1">Format TUA</p>
        <ul class="text-xs text-ink-600 space-y-1 list-disc pl-5 mb-4">
            <li><code>Source Name</code></li>
            <li><code>Dest Name</code></li>
            <li><code>Planned PickUp</code></li>
            <li><code>Order Id</code></li>
            <li><code>Shipment Id</code></li>
            <li><code>Planned Window</code></li>
            <li><code>Material Desc</code></li>
            <li><code>Order Type</code></li>
            <li><code>Truck Type</code></li>
            <li><code>Planned Quantity</code></li>
            <li><code>No Pol</code></li>
            <li><code>Lokasi</code></li>
            <li><code>Ket</code> / <code>Keterangan</code></li>
        </ul>

        <p class="text-xs font-semibold text-ink-700 mb-1">Format TIV</p>
        <ul class="text-xs text-ink-600 space-y-1 list-disc pl-5">
            <li><code>PK</code></li>
            <li><code>Order Release ID</code></li>
            <li><code>Shipment ID</code></li>
            <li><code>SO/STO No</code></li>
            <li><code>Dispatch No</code></li>
            <li><code>Indicator</code></li>
            <li><code>Early Pickup Date</code></li>
            <li><code>Late Pickup Date</code></li>
            <li><code>Pick Up Window</code></li>
            <li><code>Movement Type</code></li>
            <li><code>Source Location ID</code> / <code>Source Location Name</code></li>
            <li><code>Destination Location ID</code> / <code>Destination Location Name</code></li>
            <li><code>Order Type</code></li>
            <li><code>Cancellation Reason</code></li>
            <li><code>Service Provider Id</code></li>
            <li><code>Transporter Name</code></li>
            <li><code>Equipment Group ID</code></li>
            <li><code>Delivery Type</code></li>
            <li><code>Total Item Package Count</code></li>
            <li><code>Insert User</code></li>
            <li><code>Domain Name</code></li>
        </ul>

        <div class="mt-4 text-[11px] text-ink-600 bg-sky-50 border border-sky-200 rounded-lg p-3">
            CO Planning murni alat bantu olah data mentah — hasil import tidak membuat/mengubah SPK apa pun.
            Hasil olahan (Format Olahan) tetap satu format yang sama, tidak peduli file mentahannya TUA atau TIV.
        </div>
    </div>
</div>
@endsection
