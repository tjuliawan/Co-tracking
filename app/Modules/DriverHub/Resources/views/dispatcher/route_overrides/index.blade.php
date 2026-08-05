@extends('driver_hub::dispatcher.layout')
@section('title', 'Override Rute')
@section('page_title', 'Override Rute')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Override Rute</span>
@endsection

@section('content')
    @php
        use App\Modules\DriverHub\Models\SpkRouteOverride;

        $statusColors = [
            'pending' => 'bg-amber-100 text-amber-700 ring-amber-200',
            'approved' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
            'rejected' => 'bg-rose-100 text-rose-700 ring-rose-200',
        ];
        $statusLabels = [
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
        ];
        $roleLabels = [
            SpkRouteOverride::ROLE_SPV => 'SPV',
            SpkRouteOverride::ROLE_DISPATCHER_OFFHOURS => 'Dispatcher (Off-hours)',
            SpkRouteOverride::ROLE_DISPATCHER => 'Dispatcher',
        ];
        $hasFilter = $status || $q;
    @endphp

    {{-- Flash --}}
    @if (session('success'))
        <div
            class="mb-4 flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
            <svg class="w-4 h-4 text-emerald-600 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="mb-4 flex items-center gap-3 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm">
            <svg class="w-4 h-4 text-rose-600 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01" />
            </svg>
            {{ session('error') }}
        </div>
    @endif

    {{-- ===== INFO STRIP ===== --}}
    <div class="mb-4 flex flex-wrap gap-2">
        @if ($isOffHours)
            <div
                class="inline-flex items-center gap-2 bg-amber-50 border border-amber-200 text-amber-800 px-3 py-2 rounded-xl text-xs font-medium">
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse flex-none"></span>
                Di luar jam kerja ({{ now()->wib()->format('H:i') }}) — Dispatcher dapat approve
            </div>
        @else
            <div
                class="inline-flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-800 px-3 py-2 rounded-xl text-xs font-medium">
                <span class="w-2 h-2 rounded-full bg-emerald-500 flex-none"></span>
                Jam kerja ({{ now()->wib()->format('H:i') }}) — Perlu persetujuan SPV
            </div>
        @endif
        @if ($pendingCount > 0)
            <div
                class="inline-flex items-center gap-2 bg-amber-100 border border-amber-200 text-amber-900 px-3 py-2 rounded-xl text-xs font-semibold">
                <svg class="w-3.5 h-3.5 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ $pendingCount }} Menunggu
            </div>
        @endif
        @if ($spvReviewCount > 0 && $isSpvOrAdmin)
            <div
                class="inline-flex items-center gap-2 bg-rose-100 border border-rose-200 text-rose-900 px-3 py-2 rounded-xl text-xs font-semibold">
                <svg class="w-3.5 h-3.5 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                {{ $spvReviewCount }} Perlu Review SPV
            </div>
        @endif
    </div>

    {{-- ===== MAIN CARD ===== --}}
    <div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">

        {{-- Filter --}}
        <form method="GET" class="p-4 border-b border-ink-200 space-y-3">
            <div class="flex flex-col sm:flex-row gap-2">
                <div class="relative flex-1">
                    <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-ink-400" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                    </svg>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari SPK, DN, driver, atau rute..."
                        class="w-full text-sm pl-9 pr-3 py-2.5 border border-ink-200 rounded-xl focus:ring-2 focus:ring-brand-400 outline-none bg-ink-50 focus:bg-white"
                        style="padding-left: 2.5rem;">
                </div>
                <select name="status"
                    class="text-sm py-2.5 px-3 border border-ink-200 rounded-xl bg-ink-50 focus:bg-white sm:w-40">
                    <option value="">Semua status</option>
                    @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $sv => $sl)
                        <option value="{{ $sv }}" @selected($status === $sv)>{{ $sl }}</option>
                    @endforeach
                </select>
                <button type="submit"
                    class="bg-ink-900 hover:bg-ink-800 text-white px-5 py-2.5 rounded-xl text-sm font-semibold transition">
                    Cari
                </button>
            </div>
            @if ($hasFilter)
                <div class="flex items-center gap-3">
                    <span class="text-xs text-brand-700 font-medium bg-brand-50 px-3 py-1.5 rounded-lg border border-brand-100">
                        {{ number_format($overrides->total()) }} hasil
                    </span>
                    <a href="{{ route('driver-hub.web.route-overrides.index') }}"
                        class="inline-flex items-center gap-1 text-rose-600 hover:text-rose-700 text-xs font-medium">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Reset
                    </a>
                </div>
            @endif
        </form>

        @if ($overrides->isEmpty())
            <div class="py-16 text-center">
                <div class="mx-auto w-14 h-14 rounded-full bg-ink-100 grid place-content-center mb-3">
                    <svg class="w-7 h-7 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <p class="text-sm text-ink-500 font-medium">Belum ada riwayat Peralihan rute</p>
            </div>
        @else

            {{-- ===== MOBILE: CARD LIST (tersembunyi di md+) ===== --}}
            <div class="divide-y divide-ink-100 md:hidden">
                @foreach ($overrides as $ov)
                    @php $canAct = $ov->isPending() && ($isSpvOrAdmin || SpkRouteOverride::isOffHoursNow()); @endphp
                    <div class="p-4 {{ $ov->drv_override_status === 'pending' ? 'bg-amber-50/40' : '' }}"
                        x-data="{ rejectOpen: false }">

                        {{-- Baris atas: kode + badges --}}
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div class="min-w-0">
                                <a href="{{ route('driver-hub.web.trips.show', $ov->spk->id ?? 0) }}"
                                    class="font-mono font-bold text-brand-600 text-sm hover:underline">
                                    {{ $ov->drv_spk_code }}
                                </a>
                                <div class="mt-1.5 flex flex-wrap gap-1">
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide ring-1 {{ $statusColors[$ov->drv_override_status] ?? 'bg-ink-100 text-ink-700 ring-ink-200' }}">
                                        {{ $statusLabels[$ov->drv_override_status] ?? $ov->drv_override_status }}
                                    </span>
                                    @if ($ov->drv_approved_by_role === SpkRouteOverride::ROLE_DISPATCHER_OFFHOURS)
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-amber-200">Off-hours</span>
                                    @endif
                                    @if ($ov->needsSpvReview())
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-600 ring-1 ring-rose-200">Perlu
                                            Review SPV</span>
                                    @elseif ($ov->drv_spv_reviewed_at)
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-ink-100 text-ink-500 ring-1 ring-ink-200">SPV
                                            Reviewed</span>
                                    @endif
                                </div>
                            </div>
                            {{-- Waktu permintaan --}}
                            <div class="text-right flex-none">
                                <div class="text-[11px] text-ink-500">{{ $ov->drv_requested_at?->wib()->format('d M') ?? '—' }}</div>
                                <div class="text-[11px] text-ink-400">{{ $ov->drv_requested_at?->wib()->format('H:i') ?? '' }}</div>
                            </div>
                        </div>

                        {{-- Perubahan titik --}}
                        <div class="flex items-center gap-2 mb-2 bg-ink-50 rounded-xl px-3 py-2">
                            <span
                                class="text-xs text-rose-500 line-through truncate max-w-[35%]">{{ $ov->origPoint?->drv_name ?: $ov->drv_orig_code ?: '—' }}</span>
                            <svg class="w-4 h-4 text-ink-400 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                            <span
                                class="text-xs text-emerald-600 font-semibold truncate max-w-[35%]">{{ $ov->newPoint?->drv_name ?: $ov->drv_new_code ?: '—' }}</span>
                            <span class="ml-auto text-[10px] text-ink-400 flex-none">Pos. {{ $ov->drv_point_pos }}</span>
                        </div>

                        {{-- Alasan --}}
                        @if ($ov->drv_reason)
                            <p class="text-xs text-ink-600 mb-2 leading-relaxed">{{ $ov->drv_reason }}</p>
                        @endif
                        @if ($ov->drv_reject_reason)
                            <div class="mb-2 p-2 bg-rose-50 border border-rose-100 rounded-lg text-xs text-rose-700">
                                <span class="font-semibold">Alasan tolak: </span>{{ $ov->drv_reject_reason }}
                            </div>
                        @endif

                        {{-- Meta bawah: diminta oleh + keputusan --}}
                        <div class="flex items-center justify-between text-[11px] text-ink-500 mb-3">
                            <span>Diminta: <span class="font-semibold text-ink-700">{{ $ov->drv_requested_by ?: '—' }}</span></span>
                            @if ($ov->drv_approved_by)
                                <span>
                                    {{ $ov->drv_override_status === 'approved' ? 'Disetujui' : 'Ditolak' }}:
                                    <span class="font-semibold text-ink-700">{{ $ov->drv_approved_by }}</span>
                                    @if ($ov->drv_approved_by_role)
                                        <span
                                            class="text-ink-400">({{ $roleLabels[$ov->drv_approved_by_role] ?? $ov->drv_approved_by_role }})</span>
                                    @endif
                                </span>
                            @endif
                        </div>

                        {{-- Tombol aksi --}}
                        @if ($canAct)
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('driver-hub.web.route-overrides.approve', $ov->id) }}"
                                    onsubmit="return confirm('Setujui override rute ini?')" class="flex-1">
                                    @csrf
                                    <button type="submit"
                                        class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl transition active:scale-95">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        Setujui
                                    </button>
                                </form>
                                <button type="button" @click="rejectOpen = true"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 border-2 border-rose-300 text-rose-600 hover:bg-rose-50 text-sm font-semibold rounded-xl transition active:scale-95">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                    Tolak
                                </button>
                            </div>
                        @elseif ($ov->isPending())
                            <div
                                class="inline-flex items-center gap-1.5 text-xs text-amber-700 bg-amber-50 border border-amber-200 px-3 py-2 rounded-xl w-full justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Menunggu persetujuan SPV
                            </div>
                        @elseif ($ov->needsSpvReview() && $isSpvOrAdmin)
                            <form method="POST" action="{{ route('driver-hub.web.route-overrides.spv-review', $ov->id) }}">
                                @csrf
                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold rounded-xl transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    Sudah Review
                                </button>
                            </form>
                        @endif

                        {{-- Reject modal (mobile) --}}
                        <div x-show="rejectOpen" x-cloak
                            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-sm"
                            @keydown.escape.window="rejectOpen = false">
                            <div class="bg-white w-full sm:max-w-md sm:mx-4 rounded-t-2xl sm:rounded-2xl shadow-pop p-5 sm:p-6"
                                @click.stop>
                                <div class="w-10 h-1 bg-ink-200 rounded-full mx-auto mb-4 sm:hidden"></div>
                                <h3 class="font-bold text-ink-900 text-base mb-1">Tolak Override Rute</h3>
                                <p class="text-sm text-ink-500 mb-4">
                                    <span class="font-mono font-semibold">{{ $ov->drv_spk_code }}</span>
                                    <span class="mx-1">·</span>
                                    <span
                                        class="text-rose-500 line-through text-xs">{{ $ov->origPoint?->drv_name ?: $ov->drv_orig_code }}</span>
                                    <span class="mx-1">→</span>
                                    <span
                                        class="text-emerald-600 text-xs">{{ $ov->newPoint?->drv_name ?: $ov->drv_new_code }}</span>
                                </p>
                                <form method="POST" action="{{ route('driver-hub.web.route-overrides.reject', $ov->id) }}">
                                    @csrf
                                    <label class="block text-xs font-semibold text-ink-600 mb-1.5">
                                        Alasan Penolakan <span class="text-rose-500">*</span>
                                    </label>
                                    <textarea name="reason" rows="3" required
                                        class="w-full border border-ink-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-brand-400 outline-none resize-none"
                                        placeholder="Jelaskan alasan penolakan..."></textarea>
                                    <div class="mt-4 flex gap-2">
                                        <button type="button" @click="rejectOpen = false"
                                            class="flex-1 py-2.5 text-sm text-ink-600 border border-ink-200 rounded-xl hover:bg-ink-50 transition font-medium">
                                            Batal
                                        </button>
                                        <button type="submit"
                                            class="flex-1 py-2.5 text-sm font-semibold bg-rose-600 hover:bg-rose-700 text-white rounded-xl transition">
                                            Tolak Override
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- ===== DESKTOP: TABLE (tersembunyi di mobile) ===== --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-ink-50 text-ink-600 text-left text-xs uppercase tracking-wide border-b border-ink-200">
                        <tr>
                            <th class="px-5 py-3 font-semibold">SPK & Status</th>
                            <th class="px-5 py-3 font-semibold">Perubahan Titik</th>
                            <th class="px-5 py-3 font-semibold">Alasan</th>
                            <th class="px-5 py-3 font-semibold">Diminta Oleh</th>
                            <th class="px-5 py-3 font-semibold">Keputusan</th>
                            <th class="px-4 py-3 font-semibold text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-100">
                        @foreach ($overrides as $ov)
                            @php $canAct = $ov->isPending() && ($isSpvOrAdmin || SpkRouteOverride::isOffHoursNow()); @endphp
                            <tr class="hover:bg-ink-50/50 transition {{ $ov->drv_override_status === 'pending' ? 'bg-amber-50/30' : '' }}"
                                x-data="{ rejectOpen: false }">
                                <td class="px-5 py-4 align-top">
                                    <a href="{{ route('driver-hub.web.trips.show', $ov->spk->id ?? 0) }}"
                                        class="font-mono font-semibold text-brand-600 hover:text-brand-700 hover:underline">
                                        {{ $ov->drv_spk_code }}
                                    </a>
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide ring-1 {{ $statusColors[$ov->drv_override_status] ?? 'bg-ink-100 text-ink-700 ring-ink-200' }}">
                                            {{ $statusLabels[$ov->drv_override_status] ?? $ov->drv_override_status }}
                                        </span>
                                        @if ($ov->drv_approved_by_role === SpkRouteOverride::ROLE_DISPATCHER_OFFHOURS)
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-amber-200">Off-hours</span>
                                        @endif
                                        @if ($ov->needsSpvReview())
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-600 ring-1 ring-rose-200">Perlu
                                                Review SPV</span>
                                        @elseif ($ov->drv_spv_reviewed_at)
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-ink-100 text-ink-500 ring-1 ring-ink-200">SPV
                                                Reviewed</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4 align-top max-w-[180px]">
                                    <div class="flex items-center gap-1.5 text-sm text-ink-700 mb-1">
                                        <span class="text-rose-500 line-through truncate"
                                            title="{{ $ov->origPoint?->drv_name ?: $ov->drv_orig_code }}">
                                            {{ $ov->origPoint?->drv_name ?: $ov->drv_orig_code ?: '—' }}
                                        </span>
                                        <svg class="w-3.5 h-3.5 text-ink-400 flex-none" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                        </svg>
                                        <span class="text-emerald-600 font-medium truncate"
                                            title="{{ $ov->newPoint?->drv_name ?: $ov->drv_new_code }}">
                                            {{ $ov->newPoint?->drv_name ?: $ov->drv_new_code }}
                                        </span>
                                    </div>
                                    <div class="text-[10px] text-ink-400">Posisi Ke-{{ $ov->drv_point_pos }}</div>
                                </td>
                                <td class="px-5 py-4 align-top text-ink-700 max-w-[200px]">
                                    <p class="text-sm leading-relaxed line-clamp-3">{{ $ov->drv_reason ?: '—' }}</p>
                                    @if ($ov->drv_reject_reason)
                                        <div class="mt-1.5 p-2 bg-rose-50 border border-rose-100 rounded text-xs text-rose-700">
                                            <span class="font-semibold block mb-0.5">Alasan Tolak:</span>
                                            {{ $ov->drv_reject_reason }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top whitespace-nowrap">
                                    <div class="text-ink-900 font-medium text-sm">{{ $ov->drv_requested_by ?: '—' }}</div>
                                    <div class="text-[11px] text-ink-400 mt-0.5">
                                        {{ $ov->drv_requested_at?->wib()->format('d M Y H:i') ?? '—' }}</div>
                                </td>
                                <td class="px-5 py-4 align-top whitespace-nowrap">
                                    @if ($ov->drv_approved_by)
                                        <div class="text-ink-900 font-medium text-sm">{{ $ov->drv_approved_by }}</div>
                                        @if ($ov->drv_approved_by_role)
                                            <div class="text-[10px] text-ink-400 mt-0.5">
                                                {{ $roleLabels[$ov->drv_approved_by_role] ?? $ov->drv_approved_by_role }}</div>
                                        @endif
                                        @if ($ov->drv_actioned_at)
                                            <div class="text-[11px] text-ink-400 mt-0.5">{{ $ov->drv_actioned_at->wib()->format('d M Y H:i') }}
                                            </div>
                                        @endif
                                        @if ($ov->drv_spv_reviewed_at)
                                            <div class="text-[10px] text-ink-300 mt-1">Review SPV:
                                                {{ $ov->drv_spv_reviewed_at->wib()->format('d M H:i') }}</div>
                                        @endif
                                    @else
                                        <span class="text-ink-300 text-xs">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 align-middle">
                                    @if ($canAct)
                                        <div class="flex flex-col gap-1.5">
                                            <form method="POST" action="{{ route('driver-hub.web.route-overrides.approve', $ov->id) }}"
                                                onsubmit="return confirm('Setujui override rute ini?')">
                                                @csrf
                                                <button type="submit"
                                                    class="w-full inline-flex items-center justify-center gap-1 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg transition">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                        stroke-width="2.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                    Setujui
                                                </button>
                                            </form>
                                            <button type="button" @click="rejectOpen = true"
                                                class="w-full inline-flex items-center justify-center gap-1 px-3 py-1.5 border border-rose-300 text-rose-600 hover:bg-rose-50 text-xs font-semibold rounded-lg transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                    stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                                Tolak
                                            </button>
                                        </div>
                                        {{-- Desktop reject modal --}}
                                        <div x-show="rejectOpen" x-cloak
                                            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
                                            @keydown.escape.window="rejectOpen = false">
                                            <div class="bg-white rounded-2xl shadow-pop w-full max-w-md p-6" @click.stop>
                                                <h3 class="font-bold text-ink-900 text-lg mb-1">Tolak Override Rute</h3>
                                                <p class="text-sm text-ink-500 mb-4">
                                                    SPK <span class="font-mono font-semibold">{{ $ov->drv_spk_code }}</span> —
                                                    {{ $ov->origPoint?->drv_name ?: $ov->drv_orig_code }} →
                                                    {{ $ov->newPoint?->drv_name ?: $ov->drv_new_code }}
                                                </p>
                                                <form method="POST"
                                                    action="{{ route('driver-hub.web.route-overrides.reject', $ov->id) }}">
                                                    @csrf
                                                    <label class="block text-xs font-semibold text-ink-600 mb-1">Alasan Penolakan <span
                                                            class="text-rose-500">*</span></label>
                                                    <textarea name="reason" rows="3" required
                                                        class="w-full border border-ink-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-400 outline-none resize-none"
                                                        placeholder="Jelaskan alasan penolakan..."></textarea>
                                                    <div class="mt-4 flex justify-end gap-2">
                                                        <button type="button" @click="rejectOpen = false"
                                                            class="px-4 py-2 text-sm text-ink-600 border border-ink-200 rounded-lg hover:bg-ink-50 transition">
                                                            Batal
                                                        </button>
                                                        <button type="submit"
                                                            class="px-4 py-2 text-sm font-semibold bg-rose-600 hover:bg-rose-700 text-white rounded-lg transition">
                                                            Tolak Override
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    @elseif ($ov->isPending())
                                        <span
                                            class="inline-flex items-center gap-1 text-xs text-amber-700 bg-amber-50 border border-amber-200 px-2 py-1 rounded-lg whitespace-nowrap">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            Menunggu SPV
                                        </span>
                                    @elseif ($ov->needsSpvReview() && $isSpvOrAdmin)
                                        <form method="POST" action="{{ route('driver-hub.web.route-overrides.spv-review', $ov->id) }}">
                                            @csrf
                                            <button type="submit"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold rounded-lg transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                    stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                Sudah Review
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-ink-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($overrides->hasPages())
                <div class="p-4 border-t border-ink-200">
                    {{ $overrides->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection