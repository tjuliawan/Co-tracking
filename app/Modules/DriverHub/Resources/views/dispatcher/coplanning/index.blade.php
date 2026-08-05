@extends('driver_hub::dispatcher.layout')
@section('title', 'CO Planning')
@section('page_title', 'CO Planning')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="text-ink-500 hover:text-ink-700">Dashboard</a>
    <span class="text-ink-300 mx-1">/</span>
    <span class="text-ink-700">CO Planning</span>
@endsection

@section('page_actions')
    <a href="{{ route('driver-hub.web.coplanning.import.form') }}"
       class="inline-flex items-center gap-1.5 text-sm px-3 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-medium shadow-soft">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
        <span>Import Excel Baru</span>
    </a>
@endsection

@section('content')

{{-- Info strip --}}
<div class="mb-4 bg-sky-50 border border-sky-200 text-sky-800 px-4 py-3 rounded-xl text-xs leading-relaxed">
    <span class="font-semibold">CO Planning</span> — alat olah data mentah dari client (import Excel) untuk bantu
    perencanaan dispatcher (assign driver dll). Data di sini <strong>tidak</strong> terhubung ke SPK/CO Tracking
    yang sudah berjalan.
</div>

{{-- ===== FILTER ===== --}}
<section class="mb-5 bg-white rounded-2xl border border-ink-200 shadow-soft p-4">
    <form method="GET" action="{{ route('driver-hub.web.coplanning.index') }}" class="flex gap-2">
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari kode batch / nama file…"
               class="flex-1 px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"/>
        <button type="submit" class="px-4 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium">Cari</button>
        @if ($q !== '')
            <a href="{{ route('driver-hub.web.coplanning.index') }}"
               class="px-3 py-2 rounded-lg border border-ink-200 text-ink-700 hover:bg-ink-50 text-sm">Reset</a>
        @endif
    </form>
</section>

{{-- ===== TABEL ===== --}}
<section class="bg-white rounded-2xl border border-ink-200 shadow-soft overflow-hidden">
    <header class="px-5 py-4 border-b border-ink-200 flex items-center justify-between">
        <div>
            <h3 class="font-semibold text-ink-900">Riwayat Import</h3>
            <p class="text-xs text-ink-500 mt-0.5">Klik kode batch untuk lihat semua baris data.</p>
        </div>
        <p class="text-xs text-ink-500">
            {{ $batches->firstItem() ?? 0 }}–{{ $batches->lastItem() ?? 0 }} dari {{ $batches->total() }}
        </p>
    </header>

    @if ($batches->isEmpty())
        <div class="p-12 text-center">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-ink-100 text-ink-500 mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
            </div>
            <p class="text-ink-700 font-medium">Belum ada data import</p>
            <p class="text-xs text-ink-500 mt-1">Klik "Import Excel Baru" untuk mulai upload data mentah.</p>
        </div>
    @else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-ink-50 text-ink-600 text-xs uppercase tracking-wide">
                <tr>
                    <th class="px-3 py-2 text-left">Kode Batch</th>
                    <th class="px-3 py-2 text-left">Nama File</th>
                    <th class="px-3 py-2 text-left whitespace-nowrap">Periode</th>
                    <th class="px-3 py-2 text-right">Jumlah Baris</th>
                    <th class="px-3 py-2 text-left">Diimpor Oleh</th>
                    <th class="px-3 py-2 text-left whitespace-nowrap">Tanggal</th>
                    <th class="px-3 py-2 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @foreach ($batches as $batch)
                    <tr class="hover:bg-brand-50/40 odd:bg-white even:bg-ink-50/30">
                        <td class="px-3 py-2">
                            <a href="{{ route('driver-hub.web.coplanning.show', $batch->id) }}"
                               class="font-mono text-brand-700 hover:underline font-semibold">
                                {{ $batch->drv_batch_code }}
                            </a>
                        </td>
                        <td class="px-3 py-2 text-ink-700">{{ $batch->drv_file_name ?: '—' }}</td>
                        <td class="px-3 py-2 text-ink-600 whitespace-nowrap">
                            @if ($batch->drv_period_start && $batch->drv_period_end)
                                {{ $batch->drv_period_start->format('d/m/Y') }} – {{ $batch->drv_period_end->format('d/m/Y') }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right font-semibold text-ink-900">{{ number_format($batch->drv_total_rows) }}</td>
                        <td class="px-3 py-2 text-ink-700">{{ $batch->rec_usercreated ?: '—' }}</td>
                        <td class="px-3 py-2 text-ink-600 whitespace-nowrap">{{ $batch->rec_datecreated?->wib()->format('d M Y H:i') ?: '—' }}</td>
                        <td class="px-3 py-2 text-center">
                            <form method="POST" action="{{ route('driver-hub.web.coplanning.destroy', $batch->id) }}"
                                  onsubmit="return confirm('Hapus batch {{ $batch->drv_batch_code }}? Data tidak akan hilang permanen dari database, tapi tidak akan tampil lagi di sini.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:text-rose-700 text-xs font-medium">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="px-5 py-3 border-t border-ink-100 bg-ink-50/60">
        {{ $batches->links() }}
    </div>
    @endif
</section>

@endsection
