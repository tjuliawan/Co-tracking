{{-- Sidebar partial — dipakai layout dispatcher untuk desktop & mobile drawer. --}}
<div class="px-5 py-5 border-b border-ink-800/80">
    <a href="{{ route('driver-hub.web.dashboard') }}" class="flex items-center gap-3">
        <span class="inline-block w-10 h-10 rounded-xl bg-gradient-to-br from-brand-400 to-brand-600 grid place-content-center font-bold text-lg shadow-brand">D</span>
        <div class="leading-tight">
            <p class="font-semibold tracking-wide">Driver_Hub</p>
            <p class="text-[11px] text-ink-400">Dispatcher Panel</p>
        </div>
    </a>
</div>

<nav class="flex-1 p-3 space-y-1 overflow-y-auto">
    <p class="px-3 pt-3 pb-1 text-[10px] uppercase tracking-wider text-ink-500 font-semibold">Operasional</p>

    <a href="{{ route('driver-hub.web.dashboard') }}"
       class="nav-link {{ $current === 'driver-hub.web.dashboard' ? 'active' : '' }}">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10h14V10"/></svg>
        Dashboard
    </a>
    <a href="{{ route('driver-hub.web.trips.index') }}"
       class="nav-link {{ in_array($current, ['driver-hub.web.trips.index', 'driver-hub.web.trips.show']) ? 'active' : '' }}">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        Daftar SPK
    </a>
    <a href="{{ route('driver-hub.web.trips.single.create') }}"
       class="nav-link {{ $current === 'driver-hub.web.trips.single.create' ? 'active' : '' }}">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        Buat Single Trip
    </a>

    <p class="px-3 pt-5 pb-1 text-[10px] uppercase tracking-wider text-ink-500 font-semibold">Master Data</p>
    <a href="#" class="nav-link opacity-60 cursor-not-allowed" title="Segera">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-5a4 4 0 100-8 4 4 0 000 8zm6 0a4 4 0 100-8 4 4 0 000 8z"/></svg>
        Driver
        <span class="ml-auto text-[9px] uppercase bg-ink-700 text-ink-300 px-1.5 py-0.5 rounded">Soon</span>
    </a>
    <a href="#" class="nav-link opacity-60 cursor-not-allowed" title="Segera">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13l2-7h13l2 7M5 13h14l1 7H4l1-7z"/></svg>
        Truck
        <span class="ml-auto text-[9px] uppercase bg-ink-700 text-ink-300 px-1.5 py-0.5 rounded">Soon</span>
    </a>
    <a href="#" class="nav-link opacity-60 cursor-not-allowed" title="Segera">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9-4 9 4M4 10v9a1 1 0 001 1h14a1 1 0 001-1v-9M9 22V12h6v10"/></svg>
        Pool & Branch
        <span class="ml-auto text-[9px] uppercase bg-ink-700 text-ink-300 px-1.5 py-0.5 rounded">Soon</span>
    </a>
</nav>

<div class="p-4 border-t border-ink-800/80">
    <div class="flex items-center gap-3 px-2 py-2 rounded-lg bg-ink-800/60">
        <div class="w-9 h-9 rounded-full bg-gradient-to-br from-brand-400 to-brand-600 grid place-content-center text-sm font-bold">DV</div>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-medium truncate">Dev Mode</p>
            <p class="text-[11px] text-ink-400 truncate">{{ config('app.env') }} · v1.0.0</p>
        </div>
    </div>
</div>
