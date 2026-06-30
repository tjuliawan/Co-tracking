@extends('driver_hub::dispatcher.layout')
@section('title', 'Import Master Rute')
@section('page_title', 'Import Master Rute dari CSV/Excel')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span>
    <a href="{{ route('driver-hub.web.master.route.index') }}" class="hover:text-ink-900">Master Rute</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Import</span>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-ink-200 shadow-card p-6">
        <h2 class="text-base font-semibold text-ink-900 mb-1">Upload File CSV</h2>
        <p class="text-sm text-ink-500 mb-4">
            Setiap baris = 1 rute. Kolom <code>ms_point_1..6</code> diisi dengan
            <code>drv_code_longlat</code> dari Master Titik.
        </p>

        @if ($errors->any())
            <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-2 rounded-lg text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('driver-hub.web.master.route.import') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-ink-700 mb-1">File CSV</label>
                <input type="file" name="file" accept=".csv,text/csv" required
                       class="block w-full text-sm border border-ink-200 rounded-lg px-3 py-2">
                <p class="text-xs text-ink-500 mt-1">Maksimal 5 MB. Rute dengan kode sama akan di-update.</p>
            </div>
            <div class="flex items-center gap-2 pt-2">
                <button type="submit"
                        class="bg-gradient-to-br from-brand-500 to-brand-600 hover:from-brand-600 hover:to-brand-700 text-white px-4 py-2 rounded-lg text-sm font-medium shadow-brand">
                    Upload & Import
                </button>
                <a href="{{ route('driver-hub.web.master.route.index') }}"
                   class="border border-ink-200 hover:bg-ink-50 px-4 py-2 rounded-lg text-sm">Batal</a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-ink-200 shadow-card p-6">
        <h2 class="text-base font-semibold text-ink-900 mb-1">Template & Snapshot</h2>
        <p class="text-sm text-ink-500 mb-3">
            Download template kosong atau snapshot data terbaru untuk sinkronisasi master Excel Anda.
        </p>
        <div class="flex flex-col gap-2">
            <a href="{{ route('driver-hub.web.master.route.template') }}"
               class="inline-flex items-center justify-center gap-1.5 text-sm bg-ink-900 hover:bg-ink-800 text-white px-4 py-2 rounded-lg font-medium">
                Download Template Kosong
            </a>
            <a href="{{ route('driver-hub.web.master.route.export') }}"
               class="inline-flex items-center justify-center gap-1.5 text-sm bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg font-medium">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                Export Data Saat Ini
            </a>
        </div>

        <div class="mt-5 text-xs text-ink-600 space-y-1">
            <p class="font-semibold text-ink-800">Kolom:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                <li><code>route_vhcl_code</code> — kode unik rute</li>
                <li><code>drv_route_desc</code> — deskripsi (opsional)</li>
                <li><code>ms_point_1..6</code> — kode titik (drv_code_longlat). Kosongkan jika tidak dipakai.</li>
                <li><code>rec_status</code> — 1 / 0</li>
            </ul>
            <p class="text-ink-500 mt-3">
                Konvensi urutan: 1=POOL, 2=PABRIK, 3=DEPO/SPBU, dst. Titik bertipe SPBU akan otomatis memunculkan flow konfirmasi BBM di handheld.
            </p>
        </div>

        @if (!empty($longlats) && count($longlats) > 0)
            <div class="mt-5 border-t border-ink-100 pt-4">
                <p class="text-xs font-semibold text-ink-800 mb-2">Kode Titik Tersedia ({{ count($longlats) }})</p>
                <div class="max-h-56 overflow-y-auto text-xs text-ink-700 space-y-0.5">
                    @foreach ($longlats as $p)
                        <div class="flex justify-between gap-2 py-0.5 border-b border-ink-50">
                            <code class="text-ink-900">{{ $p->drv_code_longlat }}</code>
                            <span class="text-ink-500 truncate">{{ $p->drv_codedesc }} · {{ $p->drv_name }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
