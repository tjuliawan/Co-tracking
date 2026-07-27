@extends('driver_hub::dispatcher.layout')
@section('title', 'Persetujuan BBM')
@section('page_title', 'Persetujuan BBM')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="text-ink-500 hover:text-ink-700">Dashboard</a>
    <span class="text-ink-400 mx-2">/</span>
    <span class="text-ink-700">Persetujuan BBM</span>
@endsection

@section('content')
<div x-data="bbmDashboard()" class="flex flex-col gap-6">

    {{-- Alert Messages --}}
    @if (session('success'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-200 shadow-sm flex items-start gap-3">
            <svg class="w-5 h-5 flex-none mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <div>
                <h3 class="font-semibold">Berhasil</h3>
                <p class="text-sm mt-1">{{ session('success') }}</p>
            </div>
        </div>
    @endif
    @if (session('error'))
        <div class="bg-rose-50 text-rose-700 p-4 rounded-xl border border-rose-200 shadow-sm flex items-start gap-3">
            <svg class="w-5 h-5 flex-none mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <div>
                <h3 class="font-semibold">Gagal</h3>
                <p class="text-sm mt-1">{{ session('error') }}</p>
            </div>
        </div>
    @endif
    @if ($errors->any())
        <div class="bg-rose-50 text-rose-700 p-4 rounded-xl border border-rose-200 shadow-sm">
            <ul class="list-disc pl-5 text-sm space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filter & Actions --}}
    <div class="bg-white p-4 rounded-2xl border border-ink-200 shadow-soft flex flex-col sm:flex-row items-center justify-between gap-4">
        <form method="GET" action="{{ route('driver-hub.web.dashboard.bbm.index') }}" class="flex items-center gap-3 w-full sm:w-auto">
            <label class="text-sm font-medium text-ink-700">Status:</label>
            <select name="status" onchange="this.form.submit()" class="rounded-lg border border-ink-200 px-3 py-1.5 text-sm focus:ring-2 focus:ring-brand-500">
                <option value="pending" @selected($status === 'pending')>Menunggu Persetujuan</option>
                <option value="approved" @selected($status === 'approved')>Disetujui</option>
                <option value="rejected" @selected($status === 'rejected')>Ditolak</option>
                <option value="all" @selected($status === 'all')>Semua</option>
            </select>
        </form>

        {{-- Bulk Approve Action --}}
        <div x-show="selected.length > 0" x-transition.opacity class="flex items-center gap-3 bg-indigo-50 border border-indigo-200 px-4 py-2 rounded-xl" style="display: none;">
            <span class="text-sm font-medium text-indigo-800"><span x-text="selected.length"></span> dipilih</span>
            <form action="{{ route('driver-hub.web.dashboard.bbm.bulk-approve') }}" method="POST">
                @csrf
                <template x-for="id in selected" :key="id">
                    <input type="hidden" name="bbm_ids[]" :value="id">
                </template>
                <button type="submit" onclick="return confirm('Apakah Anda yakin ingin menyetujui semua BBM yang dipilih?')" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1.5 rounded-lg text-sm font-semibold shadow-sm transition">
                    Approve Terpilih
                </button>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-ink-50 text-ink-600 uppercase tracking-wider text-[11px] font-semibold border-b border-ink-200">
                    <tr>
                        @if($status === 'pending')
                            <th class="px-4 py-3 w-10 text-center">
                                <input type="checkbox" @change="toggleAll" :checked="isAllSelected" class="rounded border-ink-300 text-indigo-600 focus:ring-indigo-500 w-4 h-4">
                            </th>
                        @endif
                        <th class="px-4 py-3">Waktu & SPK</th>
                        <th class="px-4 py-3">Driver</th>
                        <th class="px-4 py-3">Rincian BBM</th>
                        <th class="px-4 py-3">Titik SPBU</th>
                        <th class="px-4 py-3 text-right">Total Biaya</th>
                        <th class="px-4 py-3 text-center">Status / Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                    @forelse ($bbms as $bbm)
                        <tr class="hover:bg-ink-50/50 transition">
                            @if($status === 'pending')
                                <td class="px-4 py-3 text-center align-middle">
                                    <input type="checkbox" value="{{ $bbm->id }}" x-model="selected" class="rounded border-ink-300 text-indigo-600 focus:ring-indigo-500 w-4 h-4">
                                </td>
                            @endif
                            <td class="px-4 py-3 align-top">
                                <p class="text-ink-500 text-xs mb-0.5">{{ $bbm->rec_datecreated->translatedFormat('d M Y, H:i') }}</p>
                                <a href="{{ route('driver-hub.web.trips.show', $bbm->spk->id) }}" class="font-mono font-semibold text-brand-600 hover:text-brand-700 hover:underline">
                                    {{ $bbm->drv_spk_code }}
                                </a>
                            </td>
                            <td class="px-4 py-3 align-top">
                                <p class="font-semibold text-ink-900">{{ $bbm->spk->driver?->display_name ?: '—' }}</p>
                                <p class="text-xs text-ink-500">{{ $bbm->spk->drv_vehicle_code }}</p>
                            </td>
                            <td class="px-4 py-3 align-top">
                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-ink-100 text-ink-600 mb-1">
                                    {{ $bbm->drv_jenis_bbm }}
                                </span>
                                <p class="text-xs text-ink-700">{{ $bbm->drv_liter }} Liter × Rp {{ number_format($bbm->drv_harga_per_liter, 0, ',', '.') }}</p>
                            </td>
                            <td class="px-4 py-3 align-top">
                                <p class="font-medium text-ink-800">{{ $bbm->spbu?->drv_name ?: $bbm->drv_spbu_code }}</p>
                                <p class="text-[11px] text-ink-400 font-mono mt-0.5">KM: {{ number_format($bbm->drv_km_meter ?? 0) }}</p>
                            </td>
                            <td class="px-4 py-3 align-top text-right">
                                <p class="font-bold text-ink-900 text-base">Rp {{ number_format($bbm->drv_total, 0, ',', '.') }}</p>
                            </td>
                            <td class="px-4 py-3 align-top">
                                @if ($bbm->isPending())
                                    <div class="flex flex-col gap-2 items-center">
                                        <form action="{{ route('driver-hub.web.dashboard.bbm.decide', $bbm->id) }}" method="POST" class="w-full">
                                            @csrf
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" onclick="return confirm('Setujui permintaan BBM ini?')" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold shadow-sm transition">
                                                Approve
                                            </button>
                                        </form>
                                        <button @click="openRejectModal({{ $bbm->id }}, '{{ $bbm->drv_spk_code }}')" class="w-full bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                            Reject
                                        </button>
                                    </div>
                                @elseif ($bbm->isApproved())
                                    <div class="text-center">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold uppercase tracking-wider">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            Approved
                                        </span>
                                        <p class="text-[10px] text-ink-500 mt-1">Oleh {{ $bbm->drv_approved_by }}</p>
                                    </div>
                                @else
                                    <div class="text-center">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 text-[11px] font-bold uppercase tracking-wider">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            Rejected
                                        </span>
                                        <p class="text-[10px] text-ink-500 mt-1">Oleh {{ $bbm->rec_userupdated }}</p>
                                        <p class="text-[10px] text-rose-600 font-medium mt-0.5 truncate max-w-[120px]" title="{{ $bbm->drv_rejection_reason }}">{{ $bbm->drv_rejection_reason }}</p>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <div class="w-16 h-16 mx-auto bg-ink-100 text-ink-300 rounded-full flex items-center justify-center mb-3">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </div>
                                <p class="text-ink-500 font-medium">Tidak ada data BBM.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bbms->hasPages())
            <div class="px-4 py-3 border-t border-ink-200 bg-ink-50">
                {{ $bbms->links() }}
            </div>
        @endif
    </div>

    {{-- Reject Modal --}}
    <div x-show="rejectModal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-ink-900/50 backdrop-blur-sm p-4" style="display: none;">
        <div @click.away="closeRejectModal()" class="bg-white rounded-2xl w-full max-w-md shadow-2xl overflow-hidden" x-transition.scale.origin.bottom>
            <form :action="rejectModal.url" method="POST">
                @csrf
                <input type="hidden" name="action" value="reject">
                <div class="px-6 py-4 border-b border-ink-100 flex items-center justify-between">
                    <h3 class="font-bold text-rose-700 text-sm">Tolak Permintaan BBM</h3>
                    <button type="button" @click="closeRejectModal()" class="text-ink-400 hover:text-ink-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="p-6">
                    <p class="text-sm text-ink-600 mb-3">SPK: <strong x-text="rejectModal.spkCode"></strong></p>
                    <label class="block mb-1 text-sm font-medium text-ink-700">Alasan Penolakan <span class="text-rose-500">*</span></label>
                    <textarea name="reason" rows="3" required
                              class="w-full rounded-lg border border-ink-300 px-3 py-2 text-sm focus:ring-2 focus:ring-rose-500 focus:border-rose-500"
                              placeholder="Cth: Bukti struk tidak valid..."></textarea>
                </div>
                <div class="px-6 py-4 bg-ink-50 border-t border-ink-100 flex justify-end gap-2">
                    <button type="button" @click="closeRejectModal()" class="px-4 py-2 text-sm font-medium text-ink-700 bg-white border border-ink-300 rounded-lg hover:bg-ink-50 transition">Batal</button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-rose-600 rounded-lg hover:bg-rose-700 transition">Tolak BBM</button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('bbmDashboard', () => ({
        selected: [],
        allIds: @json($bbms->pluck('id')),
        rejectModal: {
            open: false,
            url: '',
            spkCode: ''
        },
        
        get isAllSelected() {
            return this.allIds.length > 0 && this.selected.length === this.allIds.length;
        },
        
        toggleAll() {
            if (this.isAllSelected) {
                this.selected = [];
            } else {
                this.selected = [...this.allIds];
            }
        },

        openRejectModal(id, spkCode) {
            this.rejectModal.url = '{{ route("driver-hub.web.dashboard.bbm.decide", ["bbm" => "ID_PLACEHOLDER"]) }}'.replace('ID_PLACEHOLDER', id);
            this.rejectModal.spkCode = spkCode;
            this.rejectModal.open = true;
        },
        
        closeRejectModal() {
            this.rejectModal.open = false;
        }
    }));
});
</script>
@endsection
