@extends('driver_hub::dispatcher.layout')
@section('title', 'Detail Driver — ' . ($driver->usr_fullname ?: $driver->usr_loginname))
@section('page_title', 'Detail Driver')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900 transition-colors">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span>
    <a href="{{ route('driver-hub.web.drivers.index') }}" class="hover:text-ink-900 transition-colors">Manajemen Driver</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700 font-medium">{{ $driver->usr_loginname }}</span>
@endsection

@section('content')
@php
    $active = (int) $driver->rec_status === 1;
    $creds  = session('reset_credentials');
@endphp

{{-- Banner kredensial baru setelah reset password --}}
@if ($creds)
    <div class="mb-6 rounded-2xl border border-amber-200 bg-gradient-to-r from-amber-50 to-orange-50 p-6 shadow-sm relative overflow-hidden">
        <div class="absolute -right-4 -top-4 w-24 h-24 bg-amber-400/20 rounded-full blur-xl"></div>
        <div class="relative flex flex-col md:flex-row md:items-start gap-4">
            <div class="w-12 h-12 rounded-full bg-amber-100 flex items-center justify-center text-amber-600 flex-none shadow-sm">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m0-12a4 4 0 014 4v3H8V9a4 4 0 014-4zm-6 7h12v9H6v-9z"/></svg>
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="text-lg font-bold text-amber-900 mb-1">Password Berhasil Direset!</h3>
                <p class="text-sm text-amber-800 mb-4 font-medium">Bacakan kredensial ini kepada driver SEKARANG. Informasi ini hanya muncul satu kali dan tidak akan tersimpan secara eksplisit.</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm mb-4">
                    <div class="bg-white border border-amber-200 rounded-xl p-4 shadow-sm">
                        <p class="text-[11px] uppercase tracking-wider text-amber-600 font-bold mb-1">Username</p>
                        <p class="font-mono text-xl text-ink-900 font-semibold select-all" id="cred-loginname">{{ $creds['loginname'] }}</p>
                    </div>
                    <div class="bg-white border border-amber-200 rounded-xl p-4 shadow-sm">
                        <p class="text-[11px] uppercase tracking-wider text-amber-600 font-bold mb-1">Password Sementara</p>
                        <p class="font-mono text-xl text-ink-900 font-semibold select-all" id="cred-password">{{ $creds['temp_password'] }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <button type="button"
                            onclick="navigator.clipboard.writeText('Username: {{ $creds['loginname'] }}\nPassword: {{ $creds['temp_password'] }}'); this.innerHTML='<svg class=\'w-4 h-4\' fill=\'none\' stroke=\'currentColor\' viewBox=\'0 0 24 24\'><path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'2\' d=\'M5 13l4 4L19 7\'/></svg>Tersalin';"
                            class="inline-flex items-center gap-2 text-sm bg-amber-600 hover:bg-amber-700 text-white px-5 py-2.5 rounded-xl font-semibold shadow-sm transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/></svg>
                        Salin Kredensial
                    </button>
                    <p class="text-xs text-amber-700 max-w-sm">{{ $creds['note'] }}</p>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- Header Profile Driver --}}
<div class="mb-6 rounded-2xl bg-white border border-ink-200 shadow-sm overflow-hidden flex flex-col md:flex-row">
    <div class="bg-ink-50/50 border-r border-ink-100 p-6 md:w-1/3 flex flex-col items-center justify-center text-center relative overflow-hidden">
        <div class="absolute top-0 right-0 p-4">
            @if ($active)
                <span class="inline-flex items-center gap-1.5 text-[10px] font-bold tracking-wider bg-emerald-100 text-emerald-800 px-3 py-1 rounded-full uppercase border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Aktif
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 text-[10px] font-bold tracking-wider bg-rose-100 text-rose-800 px-3 py-1 rounded-full uppercase border border-rose-200">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    Nonaktif
                </span>
            @endif
        </div>
        <div class="w-24 h-24 mb-4 rounded-full bg-gradient-to-br {{ $active ? 'from-brand-500 to-brand-700' : 'from-ink-400 to-ink-600' }} text-white flex items-center justify-center text-3xl font-bold shadow-md ring-4 ring-white">
            {{ strtoupper(mb_substr($driver->usr_fullname ?: $driver->usr_loginname, 0, 1)) }}
        </div>
        <h2 class="text-xl font-bold text-ink-900 mb-1">{{ $driver->usr_fullname ?: 'Nama Tidak Diketahui' }}</h2>
        <p class="text-ink-500 text-sm mb-3">{{ $driver->usr_loginemail }}</p>
        <span class="font-mono text-xs bg-white border border-ink-200 text-ink-700 px-3 py-1 rounded-lg shadow-sm">
            @ {{ $driver->usr_loginname }}
        </span>
    </div>
    
    <div class="p-6 md:w-2/3 flex flex-col justify-center">
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-6">
            <div class="bg-ink-50 rounded-xl p-4 border border-ink-100">
                <p class="text-[11px] uppercase tracking-wider text-ink-500 font-semibold mb-1">Total SPK</p>
                <p class="text-2xl font-bold text-ink-900">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-brand-50 rounded-xl p-4 border border-brand-100">
                <p class="text-[11px] uppercase tracking-wider text-brand-600 font-semibold mb-1">Sedang Jalan</p>
                <p class="text-2xl font-bold text-brand-700">{{ $stats['in_progress'] }}</p>
            </div>
            <div class="bg-emerald-50 rounded-xl p-4 border border-emerald-100 col-span-2 sm:col-span-1">
                <p class="text-[11px] uppercase tracking-wider text-emerald-600 font-semibold mb-1">Selesai</p>
                <p class="text-2xl font-bold text-emerald-700">{{ $stats['closed'] }}</p>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Profil Detail & RCM --}}
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-2xl border border-ink-200 shadow-sm overflow-hidden" x-data="{ editMode: {{ $errors->any() ? 'true' : 'false' }} }">
            <div class="px-6 py-5 border-b border-ink-100 flex justify-between items-center bg-ink-50/30">
                <h3 class="font-bold text-ink-900 text-lg">Informasi Profil Akun</h3>
                <button type="button" @click="editMode = !editMode" class="text-sm font-semibold text-brand-600 hover:text-brand-700 transition-colors" x-text="editMode ? 'Batal Edit' : 'Edit Profil'"></button>
            </div>
            <div class="px-6 py-5">
                <form method="POST" action="{{ route('driver-hub.web.drivers.update', $driver->id) }}">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-6 gap-x-8">
                        
                        {{-- Username --}}
                        <div class="flex flex-col gap-1">
                            <label for="usr_loginname" class="text-xs uppercase tracking-wider text-ink-400 font-semibold">Username (Login)</label>
                            <template x-if="!editMode">
                                <span class="text-sm font-medium text-ink-900 mt-1">{{ $driver->usr_loginname }}</span>
                            </template>
                            <template x-if="editMode">
                                <div class="mt-1">
                                    <input type="text" name="usr_loginname" id="usr_loginname" value="{{ old('usr_loginname', $driver->usr_loginname) }}" required
                                        class="w-full text-sm px-3 py-2 border rounded-lg focus:ring-2 focus:ring-brand-500 focus:border-brand-500 @error('usr_loginname') border-rose-500 @else border-ink-200 @enderror">
                                    @error('usr_loginname')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                                </div>
                            </template>
                        </div>

                        {{-- Email --}}
                        <div class="flex flex-col gap-1">
                            <label for="usr_loginemail" class="text-xs uppercase tracking-wider text-ink-400 font-semibold">Email Akun</label>
                            <template x-if="!editMode">
                                <span class="text-sm font-medium text-ink-900 mt-1 break-all">{{ $driver->usr_loginemail }}</span>
                            </template>
                            <template x-if="editMode">
                                <div class="mt-1">
                                    <input type="email" name="usr_loginemail" id="usr_loginemail" value="{{ old('usr_loginemail', $driver->usr_loginemail) }}" required
                                        class="w-full text-sm px-3 py-2 border rounded-lg focus:ring-2 focus:ring-brand-500 focus:border-brand-500 @error('usr_loginemail') border-rose-500 @else border-ink-200 @enderror">
                                    @error('usr_loginemail')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                                </div>
                            </template>
                        </div>

                        {{-- Info statis lainnya --}}
                        <div class="flex flex-col gap-1">
                            <span class="text-xs uppercase tracking-wider text-ink-400 font-semibold">Cabang / Area</span>
                            <span class="text-sm font-medium text-ink-900 mt-1">{{ $driver->rec_areacode }} <span class="text-ink-400 font-normal ml-1">({{ $driver->rec_comcode }})</span></span>
                        </div>
                        <div class="flex flex-col gap-1">
                            <span class="text-xs uppercase tracking-wider text-ink-400 font-semibold">Sesi Handheld Aktif</span>
                            <div class="mt-1">
                                @if (! empty($driver->auth_token))
                                    <span class="text-sm font-semibold text-emerald-600 flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Sedang Login</span>
                                @else
                                    <span class="text-sm font-medium text-ink-500 flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-ink-300"></span> Tidak Ada Sesi</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-col gap-1">
                            <span class="text-xs uppercase tracking-wider text-ink-400 font-semibold">ID RCM</span>
                            <span class="text-sm font-mono font-medium text-ink-800 bg-ink-50 px-2 py-0.5 rounded w-max mt-1">{{ $driver->rcm_drv_id ?: 'Tidak Terhubung' }}</span>
                        </div>
                        <div class="flex flex-col gap-1">
                            <span class="text-xs uppercase tracking-wider text-ink-400 font-semibold">Bergabung Sejak</span>
                            <span class="text-sm font-medium text-ink-900 mt-1">{{ $driver->rec_datecreated?->wib()->format('d M Y, H:i') ?: '—' }}</span>
                        </div>
                    </div>
                    
                    {{-- Tombol Simpan (hanya muncul saat edit) --}}
                    <template x-if="editMode">
                        <div class="mt-6 pt-5 border-t border-ink-100 flex justify-end">
                            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-colors">
                                Simpan Perubahan
                            </button>
                        </div>
                    </template>
                </form>
            </div>

            @if ($rcmDriver)
                <div class="px-6 py-5 bg-indigo-50/30 border-t border-indigo-100">
                    <h4 class="text-sm font-bold text-indigo-900 mb-4 flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                        Data Terhubung dari RCM
                        <span class="text-[10px] uppercase font-bold tracking-wider bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-md">Read-Only</span>
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-8">
                        <div class="flex flex-col gap-1">
                            <span class="text-xs uppercase tracking-wider text-indigo-400 font-semibold">No. Handphone</span>
                            <span class="text-sm font-medium text-indigo-900">{{ $rcmDriver->Drv_CellPhone ?? '—' }}</span>
                        </div>
                        <div class="flex flex-col gap-1">
                            <span class="text-xs uppercase tracking-wider text-indigo-400 font-semibold">Nomor Rekening</span>
                            <span class="text-sm font-medium text-indigo-900 font-mono">{{ $rcmDriver->drv_no_rek ?? '—' }}</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-indigo-400 mt-3">Kalau nomor rekening kosong atau perlu diubah, hubungi HRD untuk memperbarui data di RCM (ms_driver) — tidak bisa diedit dari sistem ini.</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Aksi --}}
    <div class="space-y-6">
        <div class="bg-white rounded-2xl border border-ink-200 shadow-sm p-6 relative overflow-hidden group">
            <div class="absolute -right-6 -top-6 w-24 h-24 bg-ink-50 rounded-full transition-transform group-hover:scale-150 duration-500 ease-out z-0"></div>
            <div class="relative z-10">
                <h3 class="font-bold text-ink-900 text-lg mb-2">Bantuan & Keamanan</h3>
                <p class="text-sm text-ink-500 mb-6">Kelola akses akun driver. Reset password jika driver lupa, atau nonaktifkan akun jika bermasalah.</p>

                {{-- Reset password --}}
                <form method="POST" action="{{ route('driver-hub.web.drivers.reset-password', $driver->id) }}"
                      onsubmit="return confirm('PENTING: Reset password driver {{ $driver->usr_loginname }}? Sesi di HP driver saat ini akan otomatis LOGOUT.');"
                      class="mb-4">
                    @csrf
                    <div class="mb-3">
                        <label for="new_password" class="block text-xs font-semibold text-ink-600 mb-1">Password Baru (Opsional)</label>
                        <input type="text" name="new_password" id="new_password" placeholder="Biarkan kosong untuk auto-generate" class="w-full text-sm px-3 py-2 border border-ink-200 rounded-lg focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                    </div>
                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-brand-600 hover:bg-brand-700 text-white px-5 py-3 rounded-xl text-sm font-bold shadow-md shadow-brand-500/20 transition-all hover:-translate-y-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                        Reset Password Driver
                    </button>
                </form>

                {{-- Toggle status --}}
                <form method="POST" action="{{ route('driver-hub.web.drivers.toggle-status', $driver->id) }}"
                      onsubmit="return confirm('{{ $active ? 'Nonaktifkan' : 'Aktifkan kembali' }} akun {{ $driver->usr_loginname }}?');">
                    @csrf
                    @if ($active)
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-white border-2 border-rose-200 text-rose-600 hover:bg-rose-50 hover:border-rose-300 px-5 py-3 rounded-xl text-sm font-bold transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L18.364 5.636M5.636 18.364l12.728-12.728"/></svg>
                            Nonaktifkan Akun
                        </button>
                    @else
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-white border-2 border-emerald-200 text-emerald-600 hover:bg-emerald-50 hover:border-emerald-300 px-5 py-3 rounded-xl text-sm font-bold transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Aktifkan Akun
                        </button>
                    @endif
                </form>

                <div class="mt-5 p-4 bg-ink-50 rounded-xl border border-ink-100 flex gap-3">
                    <svg class="w-5 h-5 text-ink-400 flex-none mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20 10 10 0 000-20z"/></svg>
                    <p class="text-[11px] text-ink-600 leading-relaxed font-medium">
                        <span class="text-ink-900 font-bold block mb-1">Prosedur Keamanan</span>
                        Dilarang mengirim password via WhatsApp Grup atau chat publik. Bacakan langsung via telepon kepada driver bersangkutan.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Riwayat SPK --}}
<div class="mt-6 bg-white rounded-2xl border border-ink-200 shadow-sm overflow-hidden">
    <div class="px-6 py-5 border-b border-ink-100 flex items-center justify-between">
        <h2 class="font-bold text-ink-900 text-lg">Riwayat 10 SPK Terakhir</h2>
        <a href="{{ route('driver-hub.web.trips.index', ['driver_id' => $driver->id]) }}" class="inline-flex items-center gap-1 text-sm text-brand-600 hover:text-brand-700 font-semibold transition-colors">
            Lihat Semua Riwayat
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>
    </div>
    
    @if ($recentSpks->isEmpty())
        <div class="p-16 text-center bg-ink-50/30">
            <div class="mx-auto w-16 h-16 rounded-full bg-ink-100 grid place-content-center mb-3">
                <svg class="w-8 h-8 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <p class="text-sm font-semibold text-ink-700">Belum ada riwayat SPK</p>
            <p class="text-xs text-ink-500 mt-1">Driver ini belum ditugaskan untuk SPK manapun.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-ink-50/80 text-ink-500 text-left text-xs uppercase tracking-wider font-semibold border-b border-ink-200">
                    <tr>
                        <th class="px-6 py-4">Kode SPK</th>
                        <th class="px-6 py-4">Rute Perjalanan</th>
                        <th class="px-6 py-4">Waktu</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100 bg-white">
                @foreach ($recentSpks as $spk)
                    <tr class="group hover:bg-brand-50/30 transition-colors duration-200">
                        <td class="px-6 py-4">
                            <p class="font-mono font-bold text-ink-900 group-hover:text-brand-700 transition-colors">{{ $spk->drv_spk_code }}</p>
                            @if ($spk->drv_tr_dn_finalcode)
                                <span class="inline-flex items-center gap-1 mt-1 text-[10px] font-medium px-2 py-0.5 rounded bg-ink-100 text-ink-600 border border-ink-200/50">
                                    DN: <span class="font-mono">{{ $spk->drv_tr_dn_finalcode }}</span>
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex flex-col gap-1.5 text-xs text-ink-700 font-medium">
                                <div class="flex items-center gap-2">
                                    <div class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center flex-none">
                                        <div class="w-2 h-2 rounded-full bg-emerald-500"></div>
                                    </div>
                                    <span class="truncate max-w-[200px]" title="{{ $spk->fromLonglat?->drv_name ?: $spk->drv_from_code }}">{{ $spk->fromLonglat?->drv_name ?: $spk->drv_from_code }}</span>
                                </div>
                                <div class="w-0.5 h-2 bg-ink-200 ml-2.5"></div>
                                <div class="flex items-center gap-2">
                                    <div class="w-5 h-5 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center flex-none">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </div>
                                    <span class="truncate max-w-[200px]" title="{{ $spk->destLonglat?->drv_name ?: $spk->drv_dest_code }}">{{ $spk->destLonglat?->drv_name ?: $spk->drv_dest_code }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-medium text-ink-900">{{ $spk->rec_datecreated?->wib()->format('d M Y') }}</div>
                            <div class="text-xs text-ink-500 mt-0.5">{{ $spk->rec_datecreated?->wib()->format('H:i') }} WIB</div>
                        </td>
                        <td class="px-6 py-4">
                            @include('driver_hub::dispatcher.partials.status-badge', ['status' => $spk->drv_status])
                        </td>
                        <td class="px-6 py-4 text-right">
                            <a href="{{ route('driver-hub.web.trips.show', $spk->id) }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-white border border-ink-200 text-brand-600 text-sm font-semibold hover:bg-brand-50 hover:text-brand-700 hover:border-brand-200 transition-all shadow-sm">
                                Detail
                            </a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
