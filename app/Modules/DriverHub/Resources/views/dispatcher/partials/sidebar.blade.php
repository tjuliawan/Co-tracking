{{-- Sidebar partial — dipakai layout dispatcher untuk desktop & mobile drawer.
     Bereaksi terhadap state Alpine `collapsed` dari parent (body).
     Saat collapsed, label & section heading disembunyikan, ikon dipusatkan. --}}
@php
    $me = \Illuminate\Support\Facades\Auth::guard('drvhub_web')->user();
    $pendingOverrideCount   = \App\Modules\DriverHub\Models\SpkRouteOverride::where('drv_override_status', 'pending')->count();
    $pendingCloseReqCount   = \App\Modules\DriverHub\Models\SpkCloseRequest::where('drv_status', 'pending')->count();
@endphp
<div class="px-5 py-6 border-b border-white/10 relative overflow-hidden" :class="collapsed && 'px-3'">
    <!-- decorative glow behind logo -->
    <div class="absolute -top-10 -left-10 w-24 h-24 rounded-full bg-brand-500/20 blur-xl pointer-events-none"></div>
    
    <a href="{{ route('driver-hub.web.dashboard') }}" class="flex items-center gap-3 relative z-10" :class="collapsed && 'justify-center'">
        <span class="inline-flex w-10 h-10 rounded-xl bg-gradient-to-br from-brand-400 to-brand-600 items-center justify-center font-bold text-lg shadow-brand flex-none text-white transition-transform hover:scale-105">D</span>
        <div class="leading-tight" x-show="!collapsed" x-cloak>
            <p class="font-bold tracking-tight text-white text-lg">CO Tracking</p>
            <p class="text-[10px] text-brand-200 font-semibold uppercase tracking-wider mt-0.5">Driver_Hub</p>
        </div>
    </a>
</div>

<nav class="flex-1 p-3 space-y-1 overflow-y-auto relative z-10">
    <p class="px-3 pt-3 pb-1 text-[10px] uppercase tracking-wider text-ink-500 font-semibold" x-show="!collapsed" x-cloak>CO Tracking</p>

    <a href="{{ route('driver-hub.web.dashboard') }}"
       title="Dashboard"
       class="nav-link {{ $current === 'driver-hub.web.dashboard' ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10h14V10"/></svg>
        <span x-show="!collapsed" x-cloak>Dashboard</span>
    </a>
    <a href="{{ route('driver-hub.web.trips.index') }}"
       title="Daftar SPK"
       class="nav-link {{ in_array($current, ['driver-hub.web.trips.index', 'driver-hub.web.trips.show']) ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        <span x-show="!collapsed" x-cloak>Daftar SPK</span>
    </a>
    <a href="{{ route('driver-hub.web.dashboard.bbm.index') }}"
       title="Persetujuan BBM"
       class="nav-link {{ str_starts_with($current, 'driver-hub.web.dashboard.bbm') ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
        <span x-show="!collapsed" x-cloak>Persetujuan BBM</span>
        <span x-show="!collapsed" x-cloak
              x-data="{ count: 0 }"
              x-init="
                  const refresh = () => fetch('{{ route('driver-hub.web.dashboard.bbm.pending-count') }}').then(r => r.json()).then(d => { count = d.count ?? 0 }).catch(() => {});
                  refresh();
                  setInterval(refresh, 30000);
              "
              x-show="!collapsed && count > 0"
              x-text="count > 9 ? '9+' : count"
              class="ml-auto text-[10px] font-bold bg-amber-500 text-white px-1.5 py-0.5 rounded-full min-w-[18px] text-center leading-none">
        </span>
    </a>
    <a href="{{ route('driver-hub.web.dashboard.tracking') }}"
       title="Tracking Durasi"
       class="nav-link {{ $current === 'driver-hub.web.dashboard.tracking' ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span x-show="!collapsed" x-cloak>Tracking Durasi</span>
    </a>
    <a href="{{ route('driver-hub.web.watertanker.dashboard') }}"
       title="Dashboard WT"
       class="nav-link {{ $current === 'driver-hub.web.watertanker.dashboard' ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
        <span x-show="!collapsed" x-cloak>Dashboard WT</span>
    </a>
    <a href="{{ route('driver-hub.web.trips.rcm.browse') }}"
       title="Import SPK dari RCM"
       class="nav-link {{ in_array($current, ['driver-hub.web.trips.rcm.browse', 'driver-hub.web.trips.rcm.import.form']) ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
        <span x-show="!collapsed" x-cloak>Import SPK dari RCM</span>
    </a>
    <a href="{{ route('driver-hub.web.laporan.ritase.index') }}"
       title="Laporan Ritase"
       class="nav-link {{ str_starts_with($current, 'driver-hub.web.laporan.ritase') ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <span x-show="!collapsed" x-cloak>Laporan Ritase</span>
    </a>
    <a href="{{ route('driver-hub.web.laporan.driver-performance.index') }}"
       title="Performa Driver"
       class="nav-link {{ str_starts_with($current, 'driver-hub.web.laporan.driver-performance') ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
        <span x-show="!collapsed" x-cloak>Performa Driver</span>
    </a>
    <a href="{{ route('driver-hub.web.route-overrides.index') }}"
       title="Riwayat Peralihan Rute"
       class="nav-link {{ str_starts_with($current, 'driver-hub.web.route-overrides') ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
        <span x-show="!collapsed" x-cloak>Riwayat Peralihan Rute</span>
        @if ($pendingOverrideCount > 0)
            <span x-show="!collapsed" x-cloak
                  class="ml-auto text-[10px] font-bold bg-amber-500 text-white px-1.5 py-0.5 rounded-full min-w-[18px] text-center leading-none">
                {{ $pendingOverrideCount > 9 ? '9+' : $pendingOverrideCount }}
            </span>
        @endif
    </a>
    <a href="{{ route('driver-hub.web.spk-close-requests.index') }}"
       title="Permintaan Close SPK"
       class="nav-link {{ str_starts_with($current, 'driver-hub.web.spk-close-requests') ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span x-show="!collapsed" x-cloak>Permintaan Close SPK</span>
        @if ($pendingCloseReqCount > 0)
            <span x-show="!collapsed" x-cloak
                  class="ml-auto text-[10px] font-bold bg-rose-500 text-white px-1.5 py-0.5 rounded-full min-w-[18px] text-center leading-none">
                {{ $pendingCloseReqCount > 9 ? '9+' : $pendingCloseReqCount }}
            </span>
        @endif
    </a>

    <p class="px-3 pt-5 pb-1 text-[10px] uppercase tracking-wider text-ink-500 font-semibold" x-show="!collapsed" x-cloak>CO Planning</p>
    <a href="{{ route('driver-hub.web.coplanning.index') }}"
       title="Batch Import"
       class="nav-link {{ str_starts_with($current, 'driver-hub.web.coplanning') && $current !== 'driver-hub.web.coplanning.formats.index' ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
        <span x-show="!collapsed" x-cloak>Batch Import</span>
    </a>
    <a href="{{ route('driver-hub.web.coplanning.formats.index') }}"
       title="Format Olahan"
       class="nav-link {{ $current === 'driver-hub.web.coplanning.formats.index' ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
        <span x-show="!collapsed" x-cloak>Format Olahan</span>
    </a>

    <p class="px-3 pt-5 pb-1 text-[10px] uppercase tracking-wider text-ink-500 font-semibold" x-show="!collapsed" x-cloak>Master Data</p>
    <a href="{{ route('driver-hub.web.master.longlat.index') }}"
       title="Master Titik (Pool/Pabrik/Depo)"
       class="nav-link {{ in_array($current, ['driver-hub.web.master.longlat.index', 'driver-hub.web.master.longlat.create', 'driver-hub.web.master.longlat.edit']) ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        <span x-show="!collapsed" x-cloak>Master Titik</span>
        <span x-show="!collapsed" x-cloak class="ml-auto text-[9px] uppercase bg-ink-700/70 text-ink-300 px-1.5 py-0.5 rounded">Pool/Pabrik/Depo</span>
    </a>
    <a href="{{ route('driver-hub.web.master.route.index') }}"
       title="Master Rute"
       class="nav-link {{ in_array($current, ['driver-hub.web.master.route.index', 'driver-hub.web.master.route.create', 'driver-hub.web.master.route.edit']) ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l5.553 2.776A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
        <span x-show="!collapsed" x-cloak>Master Rute</span>
    </a>

    <p class="px-3 pt-5 pb-1 text-[10px] uppercase tracking-wider text-ink-500 font-semibold" x-show="!collapsed" x-cloak>Pengguna &amp; Bantuan</p>
    @if ($me && ($me->isSpv() || $me->isAdmin()))
    <a href="{{ route('driver-hub.web.users.index') }}"
       title="Manajemen Pengguna"
       class="nav-link {{ in_array($current, ['driver-hub.web.users.index']) ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
        <span x-show="!collapsed" x-cloak>Manajemen Pengguna</span>
    </a>
    @endif
    @if ($me && $me->isAdmin())
    <a href="{{ route('driver-hub.web.app-versions.index') }}"
       title="Rilis APK Driver"
       class="nav-link {{ in_array($current, ['driver-hub.web.app-versions.index']) ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9m0 0l-3.5 3.5M12 9l3.5 3.5M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
        <span x-show="!collapsed" x-cloak>Rilis APK Driver</span>
    </a>
    @endif
    <a href="{{ route('driver-hub.web.drivers.index') }}"
       title="Manajemen Driver"
       class="nav-link {{ in_array($current, ['driver-hub.web.drivers.index', 'driver-hub.web.drivers.show']) ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-2a4 4 0 100-8 4 4 0 000 8zm6 0a3 3 0 100-6 3 3 0 000 6zm-12 0a3 3 0 100-6 3 3 0 000 6z"/></svg>
        <span x-show="!collapsed" x-cloak>Manajemen Driver</span>
    </a>
    <a href="{{ route('driver-hub.web.help.index') }}"
       title="Panduan Penggunaan"
       class="nav-link {{ $current === 'driver-hub.web.help.index' ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span x-show="!collapsed" x-cloak>Panduan Penggunaan</span>
    </a>
    <a href="{{ route('driver-hub.web.audit-logs.index') }}"
       title="Audit Log"
       class="nav-link {{ $current === 'driver-hub.web.audit-logs.index' ? 'active' : '' }}"
       :class="collapsed && 'justify-center px-2'">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <span x-show="!collapsed" x-cloak>Audit Log</span>
    </a>
</nav>

<div class="p-4 border-t border-white/10 relative z-10" :class="collapsed && 'p-2'">
    @if ($me)
        @php
            $initials = strtoupper(mb_substr($me->usr_loginname, 0, 2));
            $roleLabels = ['dispatcher' => 'Dispatcher', 'admin' => 'Admin', 'super_admin' => 'Super Admin', 'spv' => 'Supervisor'];
            $roleLabel = $roleLabels[$me->usr_rolecode] ?? $me->usr_rolecode;
        @endphp
        <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-white/5 border border-white/10 hover:bg-white/10 transition group" :class="collapsed && 'justify-center px-1'">
            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-ink-600 to-ink-800 border border-ink-500 grid place-content-center text-xs font-bold text-white shadow-soft flex-none">{{ $initials }}</div>
            <div class="flex-1 min-w-0" x-show="!collapsed" x-cloak>
                <p class="font-bold text-white text-sm truncate">{{ $me->usr_fullname ?: $me->usr_loginname }}</p>
                <p class="text-[10px] text-ink-400 mt-0.5 truncate uppercase tracking-wider font-semibold">{{ $roleLabel }}</p>
            </div>
            
            <a href="{{ route('driver-hub.web.profile.password.edit') }}" title="Ubah Password" 
               class="flex-none p-1.5 rounded-lg text-ink-400 hover:text-white hover:bg-white/10 transition opacity-0 group-hover:opacity-100 focus:opacity-100" 
               x-show="!collapsed" x-cloak>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </a>
        </div>
        <form method="POST" action="{{ route('driver-hub.web.logout') }}" class="mt-2">
            @csrf
            <button type="submit"
                    title="Keluar"
                    class="w-full inline-flex items-center justify-center gap-2 text-xs font-medium text-ink-300 hover:text-white hover:bg-rose-500/20 hover:text-rose-400 px-3 py-2.5 rounded-lg transition-all group">
                <svg class="w-4 h-4 transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                <span x-show="!collapsed" x-cloak>Keluar Sistem</span>
            </button>
        </form>
    @else
        <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-white/5 border border-white/10">
            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-ink-600 to-ink-800 grid place-content-center text-xs font-bold text-white shadow-soft flex-none">?</div>
            <div class="flex-1 min-w-0" x-show="!collapsed" x-cloak>
                <p class="text-sm font-semibold text-white truncate">Belum login</p>
                <p class="text-[10px] text-ink-400 font-medium tracking-wide truncate mt-0.5">{{ config('app.env') }} · v1.0.0</p>
            </div>
        </div>
    @endif
</div>
