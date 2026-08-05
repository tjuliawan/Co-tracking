@extends('driver_hub::dispatcher.layout')
@section('title', 'Manajemen Pengguna')
@section('page_title', 'Manajemen Pengguna')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900 transition-colors">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700 font-medium">Manajemen Pengguna</span>
@endsection

@section('content')
<div class="mb-6 rounded-2xl bg-gradient-to-br from-ink-900 via-ink-800 to-brand-700 text-white shadow-pop relative overflow-hidden">
    <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-brand-500/20 blur-3xl pointer-events-none"></div>
    <div class="absolute -right-8 bottom-0 w-40 h-40 rounded-full bg-white/5 blur-2xl pointer-events-none"></div>
    
    <div class="relative px-6 sm:px-8 py-8 flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="w-full">
            <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">Manajemen Pengguna</h2>
            <p class="mt-2 text-ink-300 text-sm max-w-xl">
                Kelola akun (Dispatcher, Admin, SPV).
            </p>
        </div>
    </div>
</div>

@if (session('success'))
    <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-100 p-4 flex items-start gap-3">
        <div class="w-6 h-6 rounded-full bg-emerald-100 flex items-center justify-center flex-none">
            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        </div>
        <p class="text-sm text-emerald-800 font-medium pt-0.5">{{ session('success') }}</p>
    </div>
@endif

@if (session('error'))
    <div class="mb-6 rounded-xl bg-rose-50 border border-rose-100 p-4 flex items-start gap-3">
        <div class="w-6 h-6 rounded-full bg-rose-100 flex items-center justify-center flex-none">
            <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
        </div>
        <p class="text-sm text-rose-800 font-medium pt-0.5">{{ session('error') }}</p>
    </div>
@endif

<div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
    {{-- Filter bar --}}
    <form method="GET" class="p-4 sm:p-5 border-b border-ink-100 bg-ink-50/30 flex flex-col lg:flex-row gap-4 items-center">
        <div class="relative w-full lg:flex-1">
            <svg class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama, username, atau email..." style="padding-left: 2.5rem;" class="w-full text-sm pr-4 py-2.5 rounded-xl border border-ink-200 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 shadow-sm transition-shadow">
        </div>

        <div class="flex flex-col sm:flex-row w-full lg:w-auto gap-3">
            <select name="status" class="w-full sm:w-auto text-sm py-2 px-3 h-[42px] rounded-xl border border-ink-200 focus:outline-none focus:ring-2 focus:ring-brand-500 shadow-sm bg-white text-ink-700 font-medium">
                <option value="">Semua Status</option>
                <option value="active"   @selected($status === 'active')>Status: Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Status: Pending/Nonaktif</option>
            </select>

            <select name="role" class="w-full sm:w-auto text-sm py-2 px-3 h-[42px] rounded-xl border border-ink-200 focus:outline-none focus:ring-2 focus:ring-brand-500 shadow-sm bg-white text-ink-700 font-medium">
                <option value="">Semua Role</option>
                <option value="pending"    @selected($role === 'pending')>Role: Pending (Belum Diatur)</option>
                <option value="dispatcher" @selected($role === 'dispatcher')>Role: Dispatcher</option>
                <option value="admin"      @selected($role === 'admin')>Role: Admin</option>
                <option value="spv"        @selected($role === 'spv')>Role: SPV</option>
            </select>

            <select name="sort" class="w-full sm:w-auto text-sm py-2 px-3 h-[42px] rounded-xl border border-ink-200 focus:outline-none focus:ring-2 focus:ring-brand-500 shadow-sm bg-white text-ink-700 font-medium">
                <option value="newest"   @selected($sort === 'newest')>Urutkan: Terbaru</option>
                <option value="name_asc" @selected($sort === 'name_asc')>Urutkan: Abjad A-Z</option>
            </select>

            <div class="flex gap-2 w-full sm:w-auto">
                <button class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-colors flex-1 sm:flex-none flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    Filter
                </button>
                @if($q || $status || $role || $sort !== 'newest')
                    <a href="{{ route('driver-hub.web.users.index') }}" class="bg-white border border-ink-200 text-ink-700 hover:bg-ink-50 hover:text-ink-900 px-4 py-2.5 rounded-xl text-sm font-medium transition-colors shadow-sm flex items-center justify-center">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    @if ($users->isEmpty())
        <div class="p-16 text-center bg-white">
            <div class="mx-auto w-20 h-20 rounded-full bg-ink-50 grid place-content-center mb-4 ring-8 ring-ink-50/50">
                <svg class="w-10 h-10 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            </div>
            <h3 class="text-lg text-ink-900 font-semibold mb-1">Pengguna Tidak Ditemukan</h3>
            <p class="text-sm text-ink-500 max-w-sm mx-auto mb-5">Tidak ada pengguna back-office yang cocok dengan filter pencarian.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-ink-50/80 text-ink-500 text-left text-xs uppercase tracking-wider font-semibold border-b border-ink-200">
                    <tr>
                        <th class="px-6 py-4">Profil</th>
                        <th class="px-6 py-4">Role & Cabang</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100 bg-white">
                @foreach ($users as $u)
                    @php 
                        $active = (int) $u->rec_status === 1; 
                        $isMe = $u->id === auth('drvhub_web')->id();
                    @endphp
                    <tr class="group hover:bg-brand-50/30 transition-colors duration-200 {{ $isMe ? 'bg-ink-50/50' : '' }}">
                        <td class="px-6 py-4 align-middle">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-gradient-to-br {{ $active ? 'from-brand-100 to-brand-200 text-brand-700' : 'from-ink-100 to-ink-200 text-ink-500' }} flex items-center justify-center font-bold text-lg shadow-sm border border-white">
                                    {{ strtoupper(mb_substr($u->usr_fullname ?: $u->usr_loginname, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="font-semibold text-ink-900 flex items-center gap-2">
                                        {{ $u->usr_fullname ?: $u->usr_loginname }}
                                        @if($isMe)
                                            <span class="px-2 py-0.5 rounded-full bg-ink-200 text-ink-700 text-[10px] uppercase font-bold tracking-wider">Anda</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-ink-500 truncate">{{ $u->usr_loginemail }}</div>
                                    <div class="text-[11px] text-ink-400 font-mono mt-0.5">{{ $u->usr_loginname }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 align-middle">
                            <div class="flex flex-col gap-1.5">
                                <div>
                                    @if($u->usr_rolecode === 'pending')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-ink-100 text-ink-600 border border-ink-200 uppercase tracking-wider" title="Menunggu penugasan role">
                                            {{ $u->usr_rolecode }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200 uppercase tracking-wider">
                                            {{ $u->usr_rolecode }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-ink-600 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    {{ $u->rec_areacode }}
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 align-middle">
                            @if ($active)
                                <div class="flex items-center gap-2 text-emerald-700 text-xs font-semibold bg-emerald-50 px-2.5 py-1.5 rounded-lg border border-emerald-200 w-fit">
                                    <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
                                    Aktif
                                </div>
                            @else
                                <div class="flex items-center gap-2 text-amber-700 text-xs font-semibold bg-amber-50 px-2.5 py-1.5 rounded-lg border border-amber-200 w-fit">
                                    <div class="w-2 h-2 rounded-full bg-amber-500"></div>
                                    Pending/Nonaktif
                                </div>
                            @endif
                            <div class="text-[10px] text-ink-400 mt-2">Dibuat: {{ $u->rec_datecreated?->wib()->format('d M Y') }}</div>
                        </td>
                        <td class="px-6 py-4 align-middle text-right">
                            @if(!$isMe)
                                <div class="flex items-center justify-end gap-2">
                                    @php
                                        $canEdit = true;
                                        $meRole = auth('drvhub_web')->user()->usr_rolecode;
                                        
                                        if ($meRole === $u->usr_rolecode) {
                                            $canEdit = false;
                                        }
                                        if ($meRole === 'spv' && in_array($u->usr_rolecode, ['spv', 'admin', 'super_admin'])) {
                                            $canEdit = false;
                                        }
                                    @endphp

                                    @if($canEdit)
                                    <form action="{{ route('driver-hub.web.users.change-role', $u->id) }}" method="POST" class="inline-block"
                                          onsubmit="return confirm('Ubah role pengguna ini?');">
                                        @csrf
                                        <select name="usr_rolecode" onchange="this.form.submit()" class="text-[11px] py-1.5 px-2 rounded-lg border border-ink-200 bg-ink-50 hover:bg-white transition focus:outline-none focus:border-brand-500 shadow-sm cursor-pointer font-medium text-ink-700">
                                            @if($u->usr_rolecode === 'pending')
                                                <option value="pending" selected disabled>— Pilih Role —</option>
                                            @endif
                                            <option value="dispatcher" {{ $u->usr_rolecode === 'dispatcher' ? 'selected' : '' }}>Dispatcher</option>
                                            <option value="driver" {{ $u->usr_rolecode === 'driver' ? 'selected' : '' }}>Driver</option>
                                            @if(auth('drvhub_web')->user()->isAdmin())
                                            <option value="spv" {{ $u->usr_rolecode === 'spv' ? 'selected' : '' }}>SPV</option>
                                            <option value="admin" {{ $u->usr_rolecode === 'admin' ? 'selected' : '' }}>Admin</option>
                                            @endif
                                        </select>
                                    </form>
                                    <div x-data="{ openReset: false, newPassword: '' }" class="inline-block relative">
                                        <button type="button" @click="openReset = !openReset" class="px-3 py-1.5 rounded-lg bg-white border border-ink-200 text-ink-700 text-[11px] font-semibold hover:bg-ink-50 hover:text-ink-900 transition shadow-sm" title="Ubah Password">
                                            Reset Pwd
                                        </button>
                                        <div x-show="openReset" @click.away="openReset = false" x-transition class="absolute right-0 mt-2 w-64 bg-white rounded-xl shadow-card border border-ink-200 p-4 z-50 text-left" x-cloak>
                                            <p class="text-[11px] font-bold text-ink-900 mb-2">Reset Password <span class="text-brand-600">{{ $u->usr_loginname }}</span></p>
                                            <form action="{{ route('driver-hub.web.users.reset-password', $u->id) }}" method="POST">
                                                @csrf
                                                <input type="password" name="new_password" x-model="newPassword" placeholder="Password baru (min. 8)" required minlength="8" class="w-full text-xs p-2.5 rounded-lg border border-ink-200 focus:outline-none focus:border-brand-500 mb-3 focus:ring-1 focus:ring-brand-500 shadow-sm">
                                                <div class="flex justify-end gap-2">
                                                    <button type="button" @click="openReset = false" class="px-3 py-1.5 text-[11px] font-medium text-ink-500 hover:text-ink-700 hover:bg-ink-50 rounded-lg">Batal</button>
                                                    <button type="submit" class="px-3 py-1.5 bg-brand-600 hover:bg-brand-700 text-white rounded-lg text-[11px] font-semibold shadow-sm">Simpan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                    <form action="{{ route('driver-hub.web.users.toggle-status', $u->id) }}" method="POST" class="inline-block"
                                          onsubmit="return confirm('Apakah Anda yakin ingin {{ $active ? 'menonaktifkan' : 'mengaktifkan' }} akun ini?');">
                                        @csrf
                                        @if ($active)
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-white border border-rose-200 text-rose-600 text-[11px] font-semibold hover:bg-rose-50 hover:border-rose-300 transition shadow-sm">
                                                Nonaktifkan
                                            </button>
                                        @else
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-semibold hover:bg-emerald-700 transition shadow-sm shadow-emerald-600/20">
                                                Approve
                                            </button>
                                        @endif
                                    </form>

                                    @if (!$active && $u->usr_rolecode === 'pending')
                                    <form action="{{ route('driver-hub.web.users.destroy', $u->id) }}" method="POST" class="inline-block"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menolak pendaftar ini? Akun akan dihapus permanen.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-white border border-rose-600 text-rose-700 text-[11px] font-semibold hover:bg-rose-50 hover:text-rose-800 transition shadow-sm" title="Tolak & Hapus Permanen">
                                            Tolak & Hapus
                                        </button>
                                    </form>
                                    @endif
                                    @else
                                        <span class="text-[10px] text-ink-400 italic">Tidak ada akses</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="p-4 border-t border-ink-100 bg-ink-50/30">
                {{ $users->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
