@extends('driver_hub::dispatcher.layout')
@section('title', 'Water Tanker Ritase Dashboard')
@section('page_title', 'Ritase Water Tanker')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900 transition-colors">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700 font-medium">Water Tanker</span>
@endsection

@section('content')
<div class="space-y-6">
    {{-- Header Section --}}
    <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 rounded-3xl p-8 text-white shadow-2xl relative overflow-hidden group">
        <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-10 mix-blend-overlay"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h2 class="text-3xl font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-blue-200 to-cyan-100">
                    Live Ritase WT Monitor
                </h2>
                <p class="text-slate-400 mt-2 font-medium flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    @if($startDateParam === $endDateParam)
                        {{ \Carbon\Carbon::parse($startDateParam)->translatedFormat('l, d F Y') }}
                    @else
                        {{ \Carbon\Carbon::parse($startDateParam)->translatedFormat('d M Y') }} - {{ \Carbon\Carbon::parse($endDateParam)->translatedFormat('d M Y') }}
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-3">
                <form action="{{ route('driver-hub.web.watertanker.dashboard') }}" method="GET" class="flex items-center gap-2 bg-white/10 p-1.5 rounded-2xl border border-white/20 backdrop-blur-md">
                    <input type="date" name="start_date" value="{{ request('start_date', $startDateParam) }}" 
                           class="bg-transparent text-white border-none rounded-xl px-3 py-1.5 text-sm focus:ring-0 focus:outline-none placeholder-white/50"
                           onchange="this.form.submit()">
                    <span class="text-white/50 font-bold">-</span>
                    <input type="date" name="end_date" value="{{ request('end_date', $endDateParam) }}" 
                           class="bg-transparent text-white border-none rounded-xl px-3 py-1.5 text-sm focus:ring-0 focus:outline-none placeholder-white/50"
                           onchange="this.form.submit()">
                </form>
                <div class="bg-white/10 backdrop-blur-md px-4 py-2 rounded-xl border border-white/10 flex items-center gap-3 shadow-inner hidden md:flex">
                    <div class="w-3 h-3 rounded-full bg-emerald-400 animate-pulse shadow-[0_0_10px_rgba(52,211,153,0.8)]"></div>
                    <span class="text-sm font-semibold text-emerald-50 tracking-wider uppercase">Live Tracking</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Truck Grid --}}
    @if(empty($trucks))
        <div class="bg-white rounded-3xl border border-ink-100 shadow-sm p-16 text-center">
            <div class="w-20 h-20 mx-auto bg-slate-50 rounded-full flex items-center justify-center mb-4 border border-slate-100">
                <svg class="w-10 h-10 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"></path></svg>
            </div>
            <h3 class="text-lg font-bold text-slate-800">Tidak ada truk beroperasi</h3>
            <p class="text-slate-500 mt-1">Belum ada data SPK/Ritase untuk Water Tanker hari ini.</p>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6">
            @foreach($trucks as $truck)
                @php
                    $isDanger = $truck['alert_status'] === 'danger';
                    $isWarning = $truck['alert_status'] === 'warning';
                    $isSafe = $truck['alert_status'] === 'safe';
                    
                    $cardBg = $isDanger ? 'bg-gradient-to-b from-rose-50 to-white border-rose-200 shadow-rose-100/50' : 
                             ($isWarning ? 'bg-gradient-to-b from-amber-50 to-white border-amber-200 shadow-amber-100/50' : 
                                           'bg-gradient-to-b from-slate-50 to-white border-slate-200 shadow-slate-100/50');
                                           
                    $ringColor = $isDanger ? 'text-rose-500' : ($isWarning ? 'text-amber-500' : 'text-emerald-500');
                    $progressColor = $isDanger ? 'bg-rose-500 shadow-[0_0_10px_rgba(244,63,94,0.6)]' : 
                                    ($isWarning ? 'bg-amber-500 shadow-[0_0_10px_rgba(245,158,11,0.6)]' : 
                                                  'bg-emerald-500 shadow-[0_0_10px_rgba(16,185,129,0.6)]');
                                                  
                    $progressPercent = $truck['threshold_max'] ? min(100, ($truck['rit_since_last_bbm'] / $truck['threshold_max']) * 100) : 0;
                @endphp
                
                <div class="rounded-3xl border {{ $cardBg }} shadow-xl overflow-hidden transition-all duration-300 hover:shadow-2xl hover:-translate-y-1 relative group">
                    {{-- Card Header --}}
                    <div class="p-6 border-b border-black/5 relative overflow-hidden">
                        <div class="absolute right-0 top-0 w-32 h-32 bg-gradient-to-br from-white/40 to-transparent rounded-bl-full -z-0"></div>
                        <div class="flex justify-between items-start relative z-10">
                            <div>
                                <h3 class="text-2xl font-black text-slate-800 tracking-tight">{{ $truck['vehicle_code'] }}</h3>
                                <p class="text-sm font-medium text-slate-500 mt-1 flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                    {{ $truck['driver_name'] }}
                                </p>
                            </div>
                            <div class="text-right">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-white shadow-sm border border-black/5 uppercase tracking-wide">
                                    <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path></svg>
                                    {{ $truck['majority_route'] }}
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    {{-- Card Body --}}
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div class="text-center flex-1">
                                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Total Ritase</p>
                                <p class="text-3xl font-black text-slate-800">{{ $truck['total_rit_today'] }} <span class="text-lg font-bold text-slate-400">Rit</span></p>
                            </div>
                            <div class="w-px h-12 bg-slate-200"></div>
                            <div class="text-center flex-1 relative">
                                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Sejak BBM</p>
                                <div class="flex items-baseline justify-center gap-1">
                                    <p class="text-3xl font-black {{ $ringColor }} transition-colors duration-500">{{ $truck['rit_since_last_bbm'] }}</p>
                                    <p class="text-sm font-bold text-slate-400">/ {{ $truck['threshold_max'] ?? '-' }}</p>
                                </div>
                            </div>
                        </div>

                        {{-- Progress Bar Indicator --}}
                        @if($truck['threshold_max'])
                            <div class="space-y-2 mb-6">
                                <div class="flex justify-between text-xs font-bold uppercase tracking-wider">
                                    <span class="text-slate-500">Status BBM</span>
                                    @if($isDanger)
                                        <span class="text-rose-600 animate-pulse">Segera Isi Solar!</span>
                                    @elseif($isWarning)
                                        <span class="text-amber-600">Mendekati Batas</span>
                                    @else
                                        <span class="text-emerald-600">Aman</span>
                                    @endif
                                </div>
                                <div class="h-2.5 w-full bg-slate-200 rounded-full overflow-hidden shadow-inner">
                                    <div class="h-full {{ $progressColor }} transition-all duration-1000 ease-out rounded-full relative" style="width: {{ $progressPercent }}%">
                                        <div class="absolute inset-0 bg-white/20 w-full animate-[shimmer_2s_infinite]"></div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Actions --}}
                        <div class="flex gap-3 mt-4 pt-4 border-t border-black/5">
                            <a href="{{ route('driver-hub.web.watertanker.manifest', ['vehicleCode' => $truck['vehicle_code'], 'start_date' => $startDateParam, 'end_date' => $endDateParam]) }}" target="_blank" 
                               class="flex-1 bg-white hover:bg-slate-50 text-slate-700 font-semibold py-2.5 px-4 border border-slate-200 rounded-xl shadow-sm transition-all flex items-center justify-center gap-2 hover:shadow text-sm">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                Cetak
                            </a>
                            
                            @if($truck['last_spk_id'])
                                <a href="{{ route('driver-hub.web.trips.show', $truck['last_spk_id']) }}" 
                                   class="flex-1 bg-slate-900 hover:bg-slate-800 text-white font-semibold py-2.5 px-4 rounded-xl shadow-md hover:shadow-lg transition-all flex items-center justify-center gap-2 text-sm group-hover:bg-brand-600">
                                    Detail SPK
                                    <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<style>
@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}
</style>
@endsection
