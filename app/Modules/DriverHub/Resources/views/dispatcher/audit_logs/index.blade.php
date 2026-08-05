@extends('driver_hub::dispatcher.layout')
@section('title', 'Audit Log')
@section('page_title', 'Audit Log Operasional')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="text-ink-500 hover:text-ink-700">Dashboard</a>
    <span class="mx-2 text-ink-400">/</span>
    <span class="text-ink-700">Audit Log</span>
@endsection

@section('content')

{{-- HEADER --}}
<div class="mb-6">
    <h1 class="text-2xl font-bold text-ink-900">Audit Log</h1>
    <p class="text-sm text-ink-500 mt-1">Rekam jejak aktivitas operasional dispatcher. Data ini bersifat read-only.</p>
</div>

{{-- FILTER --}}
<section class="bg-white rounded-2xl border border-ink-200 shadow-sm p-4 mb-6">
    <form method="GET" action="{{ route('driver-hub.web.audit-logs.index') }}" class="flex flex-wrap items-end gap-3">
        <label class="block flex-1 min-w-[200px]">
            <span class="text-xs font-semibold text-ink-600 mb-1 block">Pencarian</span>
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari dispatcher, model, ID..."
                   class="w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"/>
        </label>
        <label class="block flex-1 min-w-[150px]">
            <span class="text-xs font-semibold text-ink-600 mb-1 block">Aksi</span>
            <select name="action" class="w-full px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
                <option value="">— Semua Aksi —</option>
                @foreach ($actions as $act)
                    <option value="{{ $act }}" {{ $action === $act ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $act)) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="text-xs font-semibold text-ink-600 mb-1 block">Dari Tanggal</span>
            <input type="date" name="date_from" value="{{ $dateFrom }}"
                   class="px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"/>
        </label>
        <label class="block">
            <span class="text-xs font-semibold text-ink-600 mb-1 block">Sampai Tanggal</span>
            <input type="date" name="date_to" value="{{ $dateTo }}"
                   class="px-3 py-2 rounded-lg border border-ink-200 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"/>
        </label>
        <div class="flex items-center gap-2">
            <button type="submit" class="px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium rounded-lg shadow-sm transition hover:-translate-y-0.5">
                Cari
            </button>
            @if($q || $action || $dateFrom || $dateTo)
                <a href="{{ route('driver-hub.web.audit-logs.index') }}" class="px-4 py-2 bg-ink-100 hover:bg-ink-200 text-ink-700 text-sm font-medium rounded-lg transition hover:-translate-y-0.5">
                    Reset
                </a>
            @endif
        </div>
    </form>
</section>

{{-- LIST --}}
<div class="bg-white rounded-2xl border border-ink-200 shadow-sm overflow-hidden">
    @if ($logs->isEmpty())
        <div class="p-12 text-center text-sm text-ink-500">Belum ada catatan aktivitas.</div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-ink-50 text-ink-600 text-left">
                    <tr>
                        <th class="px-5 py-3 font-medium whitespace-nowrap">Tanggal</th>
                        <th class="px-5 py-3 font-medium whitespace-nowrap">Aktor / Dispatcher</th>
                        <th class="px-5 py-3 font-medium whitespace-nowrap">Aksi</th>
                        <th class="px-5 py-3 font-medium whitespace-nowrap">Target Data</th>
                        <th class="px-5 py-3 font-medium">Detail Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                    @foreach ($logs as $log)
                        <tr class="hover:bg-ink-50/50 transition">
                            <td class="px-5 py-3 align-top whitespace-nowrap text-ink-500">
                                {{ $log->created_at->wib()->format('d M Y H:i:s') }}
                            </td>
                            <td class="px-5 py-3 align-top">
                                <p class="font-medium text-ink-900">{{ $log->user_name ?? 'System' }}</p>
                                <p class="text-xs text-ink-400 mt-0.5">{{ $log->ip_address }}</p>
                            </td>
                            <td class="px-5 py-3 align-top whitespace-nowrap">
                                <span class="px-2 py-1 bg-ink-100 text-ink-700 rounded text-xs font-semibold uppercase tracking-wider">
                                    {{ str_replace('_', ' ', $log->action) }}
                                </span>
                            </td>
                            <td class="px-5 py-3 align-top">
                                <p class="text-xs font-mono text-ink-600">{{ class_basename($log->model_type) }}</p>
                                <p class="text-xs font-medium text-ink-900 mt-0.5">ID: {{ $log->model_id }}</p>
                            </td>
                            <td class="px-5 py-3 align-top max-w-sm">
                                @if($log->old_values || $log->new_values)
                                    <div x-data="{ expanded: false }" class="text-xs">
                                        <button @click="expanded = !expanded" class="text-brand-600 hover:text-brand-700 font-medium">Lihat Detail JSON</button>
                                        <div x-show="expanded" x-transition class="mt-2 space-y-2">
                                            @if($log->old_values)
                                                <div class="bg-rose-50 border border-rose-100 p-2 rounded">
                                                    <p class="font-semibold text-rose-800 mb-1">Sebelum:</p>
                                                    <pre class="font-mono text-[10px] text-rose-700 whitespace-pre-wrap">{{ json_encode($log->old_values, JSON_PRETTY_PRINT) }}</pre>
                                                </div>
                                            @endif
                                            @if($log->new_values)
                                                <div class="bg-emerald-50 border border-emerald-100 p-2 rounded">
                                                    <p class="font-semibold text-emerald-800 mb-1">Sesudah:</p>
                                                    <pre class="font-mono text-[10px] text-emerald-700 whitespace-pre-wrap">{{ json_encode($log->new_values, JSON_PRETTY_PRINT) }}</pre>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <span class="text-xs text-ink-400 italic">Tidak ada detail</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-ink-100">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection
