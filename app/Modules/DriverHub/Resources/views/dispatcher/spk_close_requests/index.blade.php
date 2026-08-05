@extends('driver_hub::dispatcher.layout')
@section('title', 'Permintaan Close SPK')
@section('page_title', 'Permintaan Close SPK')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Permintaan Close SPK</span>
@endsection

@section('content')
@php
    use App\Modules\DriverHub\Models\SpkCloseRequest;

    $statusColors = [
        'pending'  => 'bg-amber-100 text-amber-700 ring-amber-200',
        'approved' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
        'rejected' => 'bg-rose-100 text-rose-700 ring-rose-200',
    ];
    $statusLabels = [
        'pending'  => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];
    $eventLabels = [
        'scan_open'      => 'Mulai Trip (Scan Open)',
        'arrived_pabrik' => 'Tiba di Pabrik',
        'loaded'         => 'Selesai Muat',
        'arrived_spbu'   => 'Tiba di SPBU',
        'left_spbu'      => 'Keluar SPBU',
        'arrived_depo'   => 'Tiba di Depo',
        'unloaded'       => 'Selesai Bongkar',
        'scan_close'     => 'Scan Close',
    ];
@endphp

{{-- Flash --}}
@if (session('success'))
    <div class="mb-4 flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
        <svg class="w-4 h-4 text-emerald-600 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
@endif
@if (session('error'))
    <div class="mb-4 flex items-center gap-3 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm">
        <svg class="w-4 h-4 text-rose-600 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01"/></svg>
        {{ session('error') }}
    </div>
@endif

{{-- Info strip --}}
@if ($pendingCount > 0)
    <div class="mb-4 inline-flex items-center gap-2 bg-rose-100 border border-rose-200 text-rose-900 px-3 py-2 rounded-xl text-xs font-semibold">
        <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse flex-none"></span>
        {{ $pendingCount }} permintaan menunggu persetujuan
    </div>
@else
    <div class="mb-4 inline-flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-800 px-3 py-2 rounded-xl text-xs font-medium">
        <span class="w-2 h-2 rounded-full bg-emerald-500 flex-none"></span>
        Tidak ada permintaan pending
    </div>
@endif

{{-- Penjelasan alur --}}
<div class="mb-4 bg-sky-50 border border-sky-200 text-sky-800 px-4 py-3 rounded-xl text-xs leading-relaxed">
    <span class="font-semibold">Alur:</span>
    Driver tiba di pool namun belum menyelesaikan semua checkpoint CO Tracking →
    Driver mengajukan permintaan close → Dispatcher meninjau dan menyetujui/menolak.
    Jika disetujui, SPK akan di-<em>force-close</em> dan
    <code class="bg-sky-100 px-1 rounded font-mono">status_co_tracking = 1</code>
    di RCM akan diperbarui otomatis.
</div>

{{-- ===== MAIN CARD ===== --}}
<div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">

    {{-- Filter tabs --}}
    <div class="flex items-center gap-0.5 p-3 border-b border-ink-200 bg-ink-50/50 overflow-x-auto">
        @foreach ([
            'pending'  => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'all'      => 'Semua',
        ] as $sv => $sl)
            <a href="{{ route('driver-hub.web.spk-close-requests.index', ['status' => $sv]) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition
                      {{ $filterStatus === $sv
                          ? 'bg-white shadow-sm border border-ink-200 text-ink-900'
                          : 'text-ink-500 hover:text-ink-700 hover:bg-white/60' }}">
                {{ $sl }}
                @if ($sv === 'pending' && $pendingCount > 0)
                    <span class="ml-1 inline-flex items-center justify-center w-4 h-4 text-[9px] font-bold bg-rose-500 text-white rounded-full">
                        {{ $pendingCount > 9 ? '9+' : $pendingCount }}
                    </span>
                @endif
            </a>
        @endforeach
    </div>

    @if ($requests->isEmpty())
        <div class="py-16 text-center">
            <div class="mx-auto w-14 h-14 rounded-full bg-ink-100 grid place-content-center mb-3">
                <svg class="w-7 h-7 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <p class="text-sm text-ink-500 font-medium">Tidak ada permintaan ditemukan</p>
        </div>
    @else

        {{-- ===== MOBILE: CARD LIST ===== --}}
        <div class="divide-y divide-ink-100 md:hidden">
            @foreach ($requests as $req)
            <div class="p-4 {{ $req->drv_status === 'pending' ? 'bg-amber-50/40' : '' }}" x-data="{ rejectOpen: false }">

                <div class="flex items-start justify-between gap-3 mb-3">
                    <div class="min-w-0">
                        @if ($req->spk)
                            <a href="{{ route('driver-hub.web.trips.show', $req->spk->id) }}"
                               class="font-mono font-bold text-brand-600 text-sm hover:underline">{{ $req->drv_spk_code }}</a>
                        @else
                            <span class="font-mono font-bold text-brand-600 text-sm">{{ $req->drv_spk_code }}</span>
                        @endif
                        <div class="mt-1.5 flex flex-wrap gap-1">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide ring-1 {{ $statusColors[$req->drv_status] ?? 'bg-ink-100 text-ink-700 ring-ink-200' }}">
                                {{ $statusLabels[$req->drv_status] ?? $req->drv_status }}
                            </span>
                        </div>
                    </div>
                    <div class="text-right flex-none">
                        <div class="text-[11px] text-ink-500">{{ $req->rec_datecreated?->wib()->format('d M') ?? '—' }}</div>
                        <div class="text-[11px] text-ink-400">{{ $req->rec_datecreated?->wib()->format('H:i') ?? '' }}</div>
                    </div>
                </div>

                <div class="mb-2 bg-ink-50 rounded-xl px-3 py-2 space-y-1 text-xs text-ink-600">
                    <div>
                        <span class="font-semibold text-ink-500">Driver:</span>
                        {{ $req->driver?->display_name ?: 'Driver #' . $req->drv_driver_id }}
                        @if ($req->spk?->drv_vehicle_code)
                            <span class="text-ink-400">· {{ $req->spk->drv_vehicle_code }}</span>
                        @endif
                    </div>
                    @if ($req->spk)
                        <div>
                            <span class="font-semibold text-ink-500">Rute:</span>
                            {{ $req->spk->fromLonglat?->drv_name ?: $req->spk->drv_from_code ?: '—' }}
                            <span class="text-ink-400">→</span>
                            {{ $req->spk->destLonglat?->drv_name ?: $req->spk->drv_dest_code ?: '—' }}
                        </div>
                    @endif
                    @if ($req->drv_last_event)
                        <div><span class="font-semibold text-ink-500">Event Terakhir:</span>
                            <span class="bg-ink-100 px-1.5 py-0.5 rounded">{{ $eventLabels[$req->drv_last_event] ?? $req->drv_last_event }}</span>
                        </div>
                    @endif
                    @if ($req->drv_nomor_rekening)
                        <div><span class="font-semibold text-ink-500">No. Rekening:</span> {{ $req->drv_nomor_rekening }}</div>
                    @endif
                </div>

                @if ($req->drv_reason)
                    <p class="text-xs text-ink-600 mb-2 leading-relaxed italic">"{{ $req->drv_reason }}"</p>
                @endif

                @if ($req->drv_reject_reason)
                    <div class="mb-2 p-2 bg-rose-50 border border-rose-100 rounded-lg text-xs text-rose-700">
                        <span class="font-semibold">Alasan ditolak: </span>{{ $req->drv_reject_reason }}
                    </div>
                @endif

                @if ($req->drv_approved_by)
                    <div class="mb-3 text-[11px] text-ink-500">
                        {{ $req->drv_status === 'approved' ? 'Disetujui' : 'Ditolak' }} oleh
                        <span class="font-semibold text-ink-700">{{ $req->drv_approved_by }}</span>
                        @if ($req->drv_approved_at)
                            · {{ $req->drv_approved_at->wib()->format('d M Y H:i') }}
                        @endif
                    </div>
                @endif

                @if ($req->drv_status === SpkCloseRequest::STATUS_PENDING)
                    <div class="flex gap-2">
                        <form method="POST"
                              action="{{ route('driver-hub.web.spk-close-requests.approve', $req->id) }}"
                              onsubmit="return confirm('Setujui permintaan close SPK {{ $req->drv_spk_code }}?\nSPK akan di-force-close dan status CO Tracking akan diperbarui.')"
                              class="flex-1">
                            @csrf
                            <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl transition active:scale-95">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                Setujui
                            </button>
                        </form>
                        <button type="button"
                                @click="rejectOpen = true"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 border-2 border-rose-300 text-rose-600 hover:bg-rose-50 text-sm font-semibold rounded-xl transition active:scale-95">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            Tolak
                        </button>
                    </div>
                @endif

                {{-- Reject modal (mobile) --}}
                <div x-show="rejectOpen" x-cloak
                     class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-sm"
                     @keydown.escape.window="rejectOpen = false">
                    <div class="bg-white w-full sm:max-w-md sm:mx-4 rounded-t-2xl sm:rounded-2xl shadow-pop p-5 sm:p-6" @click.stop>
                        <div class="w-10 h-1 bg-ink-200 rounded-full mx-auto mb-4 sm:hidden"></div>
                        <h3 class="font-bold text-ink-900 text-base mb-1">Tolak Permintaan Close SPK</h3>
                        <p class="text-sm text-ink-500 mb-4">
                            SPK <span class="font-mono font-semibold">{{ $req->drv_spk_code }}</span> dari driver
                            <span class="font-semibold">{{ $req->driver?->display_name ?: 'Driver #' . $req->drv_driver_id }}</span>
                        </p>
                        <form method="POST" action="{{ route('driver-hub.web.spk-close-requests.reject', $req->id) }}">
                            @csrf
                            <label class="block text-xs font-semibold text-ink-600 mb-1.5">
                                Alasan Penolakan <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="reject_reason" rows="3" required
                                      class="w-full border border-ink-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-brand-400 outline-none resize-none"
                                      placeholder="Jelaskan alasan penolakan..."></textarea>
                            <div class="mt-4 flex gap-2">
                                <button type="button" @click="rejectOpen = false"
                                        class="flex-1 py-2.5 text-sm text-ink-600 border border-ink-200 rounded-xl hover:bg-ink-50 transition font-medium">
                                    Batal
                                </button>
                                <button type="submit"
                                        class="flex-1 py-2.5 text-sm font-semibold bg-rose-600 hover:bg-rose-700 text-white rounded-xl transition">
                                    Tolak
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- ===== DESKTOP: TABLE ===== --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-ink-50 text-ink-600 text-left text-xs uppercase tracking-wide border-b border-ink-200">
                    <tr>
                        <th class="px-5 py-3 font-semibold">SPK & Status</th>
                        <th class="px-5 py-3 font-semibold">Driver</th>
                        <th class="px-5 py-3 font-semibold">Rute</th>
                        <th class="px-5 py-3 font-semibold">Event Terakhir</th>
                        <th class="px-5 py-3 font-semibold">Alasan Driver</th>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-5 py-3 font-semibold">Keputusan</th>
                        <th class="px-4 py-3 font-semibold text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                @foreach ($requests as $req)
                <tr class="hover:bg-ink-50/50 transition {{ $req->drv_status === 'pending' ? 'bg-amber-50/30' : '' }}"
                    x-data="{ rejectOpen: false }">

                    {{-- SPK & Status --}}
                    <td class="px-5 py-4 align-top">
                        @if ($req->spk)
                            <a href="{{ route('driver-hub.web.trips.show', $req->spk->id) }}"
                               class="font-mono font-semibold text-brand-600 hover:underline">{{ $req->drv_spk_code }}</a>
                        @else
                            <span class="font-mono font-semibold text-brand-600">{{ $req->drv_spk_code }}</span>
                        @endif
                        <div class="mt-1.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide ring-1 {{ $statusColors[$req->drv_status] ?? 'bg-ink-100 text-ink-700 ring-ink-200' }}">
                                {{ $statusLabels[$req->drv_status] ?? $req->drv_status }}
                            </span>
                        </div>
                        @if ($req->drv_nomor_rekening)
                            <div class="mt-1 text-[10px] text-ink-400">Rek: {{ $req->drv_nomor_rekening }}</div>
                        @endif
                    </td>

                    {{-- Driver --}}
                    <td class="px-5 py-4 align-top whitespace-nowrap">
                        <div class="text-ink-900 font-medium">{{ $req->driver?->display_name ?: 'Driver #' . $req->drv_driver_id }}</div>
                        @if ($req->spk?->drv_vehicle_code)
                            <div class="text-[11px] text-ink-400">{{ $req->spk->drv_vehicle_code }}</div>
                        @endif
                    </td>

                    {{-- Rute --}}
                    <td class="px-5 py-4 align-top text-[12px] max-w-[200px]">
                        @if ($req->spk)
                            <div class="truncate" title="{{ $req->spk->fromLonglat?->drv_name }}">
                                <span class="text-ink-500">↑</span> {{ $req->spk->fromLonglat?->drv_name ?: $req->spk->drv_from_code ?: '—' }}
                            </div>
                            <div class="truncate text-ink-700" title="{{ $req->spk->destLonglat?->drv_name }}">
                                <span class="text-ink-500">↓</span> {{ $req->spk->destLonglat?->drv_name ?: $req->spk->drv_dest_code ?: '—' }}
                            </div>
                        @else
                            <span class="text-ink-300 text-xs">—</span>
                        @endif
                    </td>

                    {{-- Event terakhir --}}
                    <td class="px-5 py-4 align-top">
                        @if ($req->drv_last_event)
                            <span class="text-xs bg-ink-100 text-ink-700 px-2 py-1 rounded whitespace-nowrap">{{ $eventLabels[$req->drv_last_event] ?? $req->drv_last_event }}</span>
                        @else
                            <span class="text-ink-300 text-xs">—</span>
                        @endif
                    </td>

                    {{-- Alasan --}}
                    <td class="px-5 py-4 align-top max-w-[220px]">
                        <p class="text-sm text-ink-700 leading-relaxed line-clamp-3 italic">{{ $req->drv_reason ?: '—' }}</p>
                        @if ($req->drv_reject_reason)
                            <div class="mt-1.5 p-2 bg-rose-50 border border-rose-100 rounded text-xs text-rose-700">
                                <span class="font-semibold block mb-0.5">Alasan Tolak:</span>
                                {{ $req->drv_reject_reason }}
                            </div>
                        @endif
                    </td>

                    {{-- Waktu --}}
                    <td class="px-5 py-4 align-top whitespace-nowrap">
                        <div class="text-ink-700 text-sm">{{ $req->rec_datecreated?->wib()->format('d M Y') ?? '—' }}</div>
                        <div class="text-[11px] text-ink-400">{{ $req->rec_datecreated?->wib()->format('H:i') ?? '' }}</div>
                    </td>

                    {{-- Keputusan --}}
                    <td class="px-5 py-4 align-top whitespace-nowrap">
                        @if ($req->drv_approved_by)
                            <div class="text-ink-900 font-medium text-sm">{{ $req->drv_approved_by }}</div>
                            @if ($req->drv_approved_at)
                                <div class="text-[11px] text-ink-400 mt-0.5">{{ $req->drv_approved_at->wib()->format('d M Y H:i') }}</div>
                            @endif
                        @else
                            <span class="text-ink-300 text-xs">—</span>
                        @endif
                    </td>

                    {{-- Aksi --}}
                    <td class="px-4 py-4 align-middle">
                        @if ($req->drv_status === SpkCloseRequest::STATUS_PENDING)
                            <div class="flex flex-col gap-1.5">
                                <form method="POST"
                                      action="{{ route('driver-hub.web.spk-close-requests.approve', $req->id) }}"
                                      onsubmit="return confirm('Setujui permintaan close SPK {{ $req->drv_spk_code }}?\nSPK akan di-force-close dan status_co_tracking akan diperbarui ke 1.')">
                                    @csrf
                                    <button type="submit"
                                            class="w-full inline-flex items-center justify-center gap-1 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        Setujui
                                    </button>
                                </form>
                                <button type="button" @click="rejectOpen = true"
                                        class="w-full inline-flex items-center justify-center gap-1 px-3 py-1.5 border border-rose-300 text-rose-600 hover:bg-rose-50 text-xs font-semibold rounded-lg transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    Tolak
                                </button>
                            </div>

                            {{-- Desktop reject modal --}}
                            <div x-show="rejectOpen" x-cloak
                                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
                                 @keydown.escape.window="rejectOpen = false">
                                <div class="bg-white rounded-2xl shadow-pop w-full max-w-md p-6" @click.stop>
                                    <h3 class="font-bold text-ink-900 text-lg mb-1">Tolak Permintaan Close SPK</h3>
                                    <p class="text-sm text-ink-500 mb-4">
                                        SPK <span class="font-mono font-semibold">{{ $req->drv_spk_code }}</span> —
                                        driver <span class="font-semibold">{{ $req->driver?->display_name ?: 'Driver #' . $req->drv_driver_id }}</span>
                                    </p>
                                    <form method="POST" action="{{ route('driver-hub.web.spk-close-requests.reject', $req->id) }}">
                                        @csrf
                                        <label class="block text-xs font-semibold text-ink-600 mb-1">
                                            Alasan Penolakan <span class="text-rose-500">*</span>
                                        </label>
                                        <textarea name="reject_reason" rows="3" required
                                                  class="w-full border border-ink-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400 outline-none resize-none"
                                                  placeholder="Jelaskan alasan penolakan..."></textarea>
                                        <div class="mt-4 flex justify-end gap-2">
                                            <button type="button" @click="rejectOpen = false"
                                                    class="px-4 py-2 text-sm text-ink-600 border border-ink-200 rounded-lg hover:bg-ink-50 transition">
                                                Batal
                                            </button>
                                            <button type="submit"
                                                    class="px-4 py-2 text-sm font-semibold bg-rose-600 hover:bg-rose-700 text-white rounded-lg transition">
                                                Tolak Permintaan
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @else
                            <span class="text-xs text-ink-300">—</span>
                        @endif
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        @if ($requests->hasPages())
            <div class="p-4 border-t border-ink-200">
                {{ $requests->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
