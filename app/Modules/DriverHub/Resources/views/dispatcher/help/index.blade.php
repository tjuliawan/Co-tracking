@extends('driver_hub::dispatcher.layout')
@section('title', 'Panduan Penggunaan')
@section('page_title', 'Panduan Penggunaan CO-Tracking')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Panduan</span>
@endsection

@section('page_actions')
    <a href="{{ route('driver-hub.web.help.printable') }}" target="_blank" rel="noopener"
       class="inline-flex items-center gap-1.5 text-sm bg-brand-600 hover:bg-brand-700 text-white px-3 py-2 rounded-lg font-medium shadow-brand">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
        Simpan PDF
    </a>
    <a href="{{ route('driver-hub.web.help.download') }}"
       class="inline-flex items-center gap-1.5 text-sm border border-ink-300 hover:bg-ink-50 text-ink-800 px-3 py-2 rounded-lg font-medium">
        Unduh .md
    </a>
@endsection

@section('content')

{{-- Banner: panduan ini bisa dibagikan ke driver tanpa login --}}
<div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-900 print:hidden">
    <div class="flex items-start gap-3">
        <svg class="w-5 h-5 mt-0.5 flex-none text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <div class="flex-1">
            <p class="font-semibold">Panduan ini juga bisa diakses driver tanpa perlu login.</p>
            <p class="mt-1 text-emerald-800 text-[13px]">
                Bagikan link ini via WhatsApp / SMS ke driver:
                <code class="bg-white border border-emerald-300 px-2 py-0.5 rounded text-[12px] font-mono select-all break-all">{{ route('driver-hub.web.help.index') }}</code>
            </p>
            <p class="mt-1 text-emerald-700 text-[12px]">Driver bisa membaca dari HP, atau klik <strong>Simpan PDF</strong> untuk versi offline.</p>
        </div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-ink-200 shadow-card p-6 sm:p-10">
    <div class="mb-6 flex items-center justify-between gap-3 text-xs text-ink-500 border-b border-ink-100 pb-4">
        <span>Update terakhir: <strong class="text-ink-700">{{ $lastUpdated }}</strong></span>
        <span class="hidden sm:inline">Sumber: <code class="font-mono text-[11px] bg-ink-50 px-1.5 py-0.5 rounded">docs/PANDUAN-PENGGUNAAN.md</code></span>
    </div>
    <article class="prose-doc max-w-none">
        {!! $html !!}
    </article>
</div>

@include('driver_hub::help._styles')
@include('driver_hub::help._mermaid')
@endsection
