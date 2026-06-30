@extends('driver_hub::dispatcher.layout')
@section('title', 'Import Master Titik')
@section('page_title', 'Import Master Titik dari CSV/Excel')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span>
    <a href="{{ route('driver-hub.web.master.longlat.index') }}" class="hover:text-ink-900">Master Titik</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Import</span>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-ink-200 shadow-card p-6">
        <h2 class="text-base font-semibold text-ink-900 mb-1">Upload File CSV</h2>
        <p class="text-sm text-ink-500 mb-4">
            Pastikan file Anda menggunakan template di samping. Format separator <code>,</code> dan encoding UTF-8.
        </p>

        @if ($errors->any())
            <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-2 rounded-lg text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('driver-hub.web.master.longlat.import') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-ink-700 mb-1">File CSV</label>
                <input type="file" name="file" accept=".csv,text/csv" required
                       class="block w-full text-sm border border-ink-200 rounded-lg px-3 py-2">
                <p class="text-xs text-ink-500 mt-1">Maksimal 5 MB. Baris yang sudah ada (kode sama) akan di-update.</p>
            </div>
            <div class="flex items-center gap-2 pt-2">
                <button type="submit"
                        class="bg-gradient-to-br from-brand-500 to-brand-600 hover:from-brand-600 hover:to-brand-700 text-white px-4 py-2 rounded-lg text-sm font-medium shadow-brand">
                    Upload & Import
                </button>
                <a href="{{ route('driver-hub.web.master.longlat.index') }}"
                   class="border border-ink-200 hover:bg-ink-50 px-4 py-2 rounded-lg text-sm">Batal</a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-ink-200 shadow-card p-6">
        <h2 class="text-base font-semibold text-ink-900 mb-1">Template & Snapshot</h2>
        <p class="text-sm text-ink-500 mb-3">
            Download template kosong untuk awal, atau snapshot data terbaru untuk sinkronisasi file Excel master Anda.
        </p>
        <div class="flex flex-col gap-2">
            <a href="{{ route('driver-hub.web.master.longlat.template') }}"
               class="inline-flex items-center justify-center gap-1.5 text-sm bg-ink-900 hover:bg-ink-800 text-white px-4 py-2 rounded-lg font-medium">
                Download Template Kosong
            </a>
            <a href="{{ route('driver-hub.web.master.longlat.export') }}"
               class="inline-flex items-center justify-center gap-1.5 text-sm bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg font-medium">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                Export Data Saat Ini
            </a>
        </div>

        <div class="mt-4 text-[11px] text-ink-600 bg-amber-50 border border-amber-200 rounded-lg p-3">
            <p class="font-semibold text-amber-800 mb-1">Tips menghindari duplikat</p>
            <p class="leading-relaxed">
                Setelah import dengan kode kosong, <strong>klik “Export Data Saat Ini”</strong>
                lalu pakai file itu sebagai master Excel Anda. Re-import berikutnya akan
                meng-update baris yang sama (bukan menambah duplikat).
            </p>
        </div>

        <div class="mt-5 text-xs text-ink-600 space-y-1">
            <p class="font-semibold text-ink-800">Kolom:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                <li><code>drv_code_longlat</code> — <span class="text-emerald-700 font-medium">boleh kosong</span>. Bila kosong & nama+tipe sudah ada di sistem, baris di-update. Jika benar-benar baru, kode di-generate otomatis (<code>POOL001</code>, <code>DEPO001</code>, dst).</li>
                <li><code>drv_codedesc</code> — POOL / PABRIK / DEPO / SPBU (wajib)</li>
                <li><code>drv_name</code> — nama titik</li>
                <li><code>drv_latitude</code> — desimal (-90..90)</li>
                <li><code>drv_longitude</code> — desimal (-180..180)</li>
                <li><code>drv_address</code> — opsional</li>
                <li><code>rec_status</code> — 1 (aktif) / 0 (nonaktif)</li>
            </ul>
            <p class="text-ink-500 mt-2">
                Jika kode diisi manual, prefix harus sesuai tipe (mis. tipe POOL → kode harus diawali <code>POOL</code>).
            </p>
        </div>
    </div>
</div>
@endsection
