@extends('driver_hub::dispatcher.layout')
@section('title', 'Manajemen Driver')
@section('page_title', 'Manajemen Driver')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900 transition-colors">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700 font-medium">Manajemen Driver</span>
@endsection

@section('content')
<div class="mb-6 rounded-2xl bg-gradient-to-br from-ink-900 via-ink-800 to-brand-700 text-white shadow-pop relative overflow-hidden">
    <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-brand-500/20 blur-3xl pointer-events-none"></div>
    <div class="absolute -right-8 bottom-0 w-40 h-40 rounded-full bg-white/5 blur-2xl pointer-events-none"></div>
    
    <div class="relative px-6 sm:px-8 py-8 flex flex-col md:flex-row items-center md:items-end justify-between gap-6">
        <div class="w-full md:w-auto">
            <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">Manajemen Driver</h2>
            <p class="mt-2 text-ink-300 text-sm max-w-xl">
                Cari driver, pantau status akun, dan reset password dari satu panel. Pastikan semua driver siap beroperasi tanpa kendala akses.
            </p>
        </div>
        <div class="w-full md:w-auto flex-none">
            <a href="{{ route('driver-hub.web.trips.rcm.browse') }}" class="inline-flex w-full md:w-auto justify-center items-center gap-2 px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white font-medium backdrop-blur-md transition-all shadow-sm hover:shadow-md">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                Import Driver dari RCM
            </a>
        </div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
    {{-- Filter bar --}}
    <form method="GET" class="p-4 sm:p-5 border-b border-ink-100 bg-ink-50/30 flex flex-col lg:flex-row gap-4 items-center">
        <div class="relative w-full lg:flex-1">
            <svg class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama, username, atau ID RCM..." style="padding-left: 2.5rem;" class="w-full text-sm pr-4 py-2.5 rounded-xl border border-ink-200 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 shadow-sm transition-shadow">
        </div>

        <div class="flex flex-col sm:flex-row w-full lg:w-auto gap-3">
            <select name="status" class="w-full sm:w-auto text-sm py-2 px-3 h-[42px] rounded-xl border border-ink-200 focus:outline-none focus:ring-2 focus:ring-brand-500 shadow-sm bg-white text-ink-700 font-medium">
                <option value="">Semua Status</option>
                <option value="active"   @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
            </select>

            <select name="area_code" class="w-full sm:w-auto text-sm py-2 px-3 h-[42px] rounded-xl border border-ink-200 focus:outline-none focus:ring-2 focus:ring-brand-500 shadow-sm bg-white text-ink-700 font-medium">
                <option value="">Semua Area</option>
                @foreach ($areas as $a)
                    <option value= '{{ $a->rec_areacode }}' @selected($areaCode === $a->rec_areacode)>{{ $a->rec_areacode }}  {{ $a->rec_comcode }}</option>
                @endforeach
            </select>

            <div class="flex gap-2 w-full sm:w-auto">
                <button class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-colors flex-1 sm:flex-none flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    Filter
                </button>
                @if($q || $status || $areaCode)
                    <a href="{{ route('driver-hub.web.drivers.index') }}" class="bg-white border border-ink-200 text-ink-700 hover:bg-ink-50 hover:text-ink-900 px-4 py-2.5 rounded-xl text-sm font-medium transition-colors shadow-sm flex items-center justify-center">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    @if ($drivers->isEmpty())
        <div class="p-16 text-center bg-white">
            <div class="mx-auto w-20 h-20 rounded-full bg-ink-50 grid place-content-center mb-4 ring-8 ring-ink-50/50">
                <svg class="w-10 h-10 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-2a4 4 0 100-8 4 4 0 000 8z"/></svg>
            </div>
            <h3 class="text-lg text-ink-900 font-semibold mb-1">Driver Tidak Ditemukan</h3>
            <p class="text-sm text-ink-500 max-w-sm mx-auto mb-5">Tidak ada data driver yang cocok dengan pencarian atau filter Anda saat ini.</p>
            <a href="{{ route('driver-hub.web.drivers.index') }}" class="inline-flex text-sm text-brand-600 hover:text-brand-700 font-medium hover:underline">Clear Filter & Lihat Semua</a>
        </div>
    @else
        {{-- Desktop table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-ink-50/80 text-ink-500 text-left text-xs uppercase tracking-wider font-semibold border-b border-ink-200">
                    <tr>
                        <th class="px-6 py-4">Driver Profile</th>
                        <th class="px-6 py-4">Kredensial</th>
                        <th class="px-6 py-4">Status & SPK</th>
                        <th class="px-6 py-4">Lokasi / Cabang</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100 bg-white">
                @foreach ($drivers as $d)
                    @php 
                        $active = (int) $d->rec_status === 1; 
                        $cnt = (int) ($activeCounts[$d->id] ?? 0); 
                    @endphp
                    <tr class="group hover:bg-brand-50/30 transition-colors duration-200">
                        <td class="px-6 py-4 align-middle">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-gradient-to-br {{ $active ? 'from-brand-100 to-brand-200 text-brand-700' : 'from-ink-100 to-ink-200 text-ink-500' }} flex items-center justify-center font-bold text-lg shadow-sm border border-white">
                                    {{ strtoupper(mb_substr($d->usr_fullname ?: $d->usr_loginname, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink-900 group-hover:text-brand-700 transition-colors">{{ $d->usr_fullname ?: '—' }}</p>
                                    <p class="text-xs text-ink-500 truncate max-w-[200px]">{{ $d->usr_loginemail }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 align-middle">
                            <div class="flex flex-col gap-1.5">
                                <span class="inline-flex items-center gap-1.5 font-mono text-xs bg-ink-100 text-ink-700 px-2.5 py-1 rounded-md w-max border border-ink-200/60">
                                    <svg class="w-3.5 h-3.5 text-ink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    {{ $d->usr_loginname }}
                                </span>
                                @if($d->rcm_drv_id)
                                    <span class="text-[11px] text-ink-500 font-medium">RCM ID: <span class="font-mono">{{ $d->rcm_drv_id }}</span></span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 align-middle">
                            <div class="flex flex-col gap-2 items-start">
                                @if ($active)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-rose-50 text-rose-700 px-2.5 py-1 rounded-full border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        Nonaktif
                                    </span>
                                @endif

                                @if ($cnt > 0)
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-indigo-700">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                                        {{ $cnt }} SPK Berjalan
                                    </span>
                                @else
                                    <span class="text-[11px] text-ink-400 font-medium">Belum ada tugas</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 align-middle">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-ink-50 border border-ink-100 grid place-content-center text-ink-500">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-ink-800 text-xs">{{ $d->rec_areacode }}</p>
                                    <p class="text-[11px] text-ink-500">{{ $d->rec_comcode }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-right align-middle">
                            <div class="flex items-center justify-end gap-2">
                                @if(auth('drvhub_web')->user()->isAdmin() || auth('drvhub_web')->user()->isSpv())
                                <form action="{{ route('driver-hub.web.users.change-role', $d->id) }}" method="POST" class="inline-block"
                                      onsubmit="return confirm('Ubah role driver ini? Driver yang diubah rolenya akan pindah ke Manajemen Pengguna.');">
                                    @csrf
                                    <select name="usr_rolecode" onchange="this.form.submit()" class="text-[11px] py-1.5 px-2 rounded-lg border border-ink-200 bg-ink-50 hover:bg-white transition focus:outline-none focus:border-brand-500 shadow-sm cursor-pointer font-medium text-ink-700">
                                        <option value="driver" {{ $d->usr_rolecode === 'driver' ? 'selected' : '' }}>Driver</option>
                                        <option value="dispatcher" {{ $d->usr_rolecode === 'dispatcher' ? 'selected' : '' }}>Dispatcher</option>
                                        @if(auth('drvhub_web')->user()->isAdmin())
                                        <option value="spv" {{ $d->usr_rolecode === 'spv' ? 'selected' : '' }}>SPV</option>
                                        <option value="admin" {{ $d->usr_rolecode === 'admin' ? 'selected' : '' }}>Admin</option>
                                        @endif
                                    </select>
                                </form>
                                @endif
                                <a href="{{ route('driver-hub.web.drivers.show', $d->id) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-white border border-ink-200 text-brand-600 hover:bg-brand-50 hover:text-brand-700 hover:border-brand-200 transition-all shadow-sm">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile cards --}}
        <ul class="md:hidden divide-y divide-ink-100 bg-ink-50/30">
            @foreach ($drivers as $d)
                @php $active = (int) $d->rec_status === 1; $cnt = (int) ($activeCounts[$d->id] ?? 0); @endphp
                <li>
                    <a href="{{ route('driver-hub.web.drivers.show', $d->id) }}" class="block p-5 bg-white mb-2 shadow-sm border-y border-ink-100 hover:shadow-md transition-shadow">
                        <div class="flex items-start justify-between gap-4 mb-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 flex-none rounded-full bg-gradient-to-br {{ $active ? 'from-brand-100 to-brand-200 text-brand-700' : 'from-ink-100 to-ink-200 text-ink-500' }} flex items-center justify-center font-bold text-lg shadow-sm border border-white">
                                    {{ strtoupper(mb_substr($d->usr_fullname ?: $d->usr_loginname, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink-900 truncate">{{ $d->usr_fullname ?: $d->usr_loginname }}</p>
                                    <p class="text-xs text-ink-500 font-mono mt-0.5">{{ $d->usr_loginname }}</p>
                                </div>
                            </div>
                            @if ($active)
                                <span class="flex-none text-[10px] font-semibold bg-emerald-50 text-emerald-700 px-2 py-1 rounded-full border border-emerald-100 uppercase tracking-wide">Aktif</span>
                            @else
                                <span class="flex-none text-[10px] font-semibold bg-rose-50 text-rose-700 px-2 py-1 rounded-full border border-rose-100 uppercase tracking-wide">Nonaktif</span>
                            @endif
                        </div>
                        <div class="bg-ink-50/50 rounded-lg p-3 text-xs text-ink-600 flex items-center justify-between border border-ink-100/50">
                            <div class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-ink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span>{{ $d->rec_areacode }}</span>
                            </div>
                            @if ($cnt > 0)
                                <span class="font-semibold text-brand-700 bg-brand-50 px-2 py-0.5 rounded-md">{{ $cnt }} SPK Jalan</span>
                            @else
                                <span class="text-ink-400">Free</span>
                            @endif
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="px-5 py-4 bg-white border-t border-ink-200 flex justify-center lg:justify-end">
            {{ $drivers->links() }}
        </div>
    @endif
</div>
@endsection
