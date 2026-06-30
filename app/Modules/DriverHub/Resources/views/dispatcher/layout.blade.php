<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title>@yield('title', 'Dashboard') · Driver_Hub</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    {{-- Chart.js dimuat sebelum Alpine agar pasti tersedia saat init() pertama jalan. --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        mono: ['JetBrains Mono', 'ui-monospace', 'monospace'],
                    },
                    colors: {
                        brand: {
                            50:'#fff7ed', 100:'#ffedd5', 200:'#fed7aa', 300:'#fdba74',
                            400:'#fb923c', 500:'#f97316', 600:'#ea580c', 700:'#c2410c',
                            800:'#9a3412', 900:'#7c2d12',
                        },
                        ink: {
                            50:'#f8fafc', 100:'#f1f5f9', 200:'#e2e8f0', 300:'#cbd5e1',
                            400:'#94a3b8', 500:'#64748b', 600:'#475569', 700:'#334155',
                            800:'#1e293b', 900:'#0f172a', 950:'#020617',
                        },
                    },
                    boxShadow: {
                        'soft':  '0 10px 40px -10px rgba(15,23,42,.08)',
                        'card':  '0 4px 6px -1px rgba(15,23,42,.05), 0 2px 4px -2px rgba(15,23,42,.05)',
                        'pop':   '0 10px 15px -3px rgba(15,23,42,.08), 0 4px 6px -4px rgba(15,23,42,.06)',
                        'brand': '0 10px 25px -5px rgba(249,115,22,.45)',
                    },
                    borderRadius: { 'xl2': '1rem' },
                    animation: { 'fade-in': 'fadeIn .25s ease-out', 'slide-in': 'slideIn .25s ease-out' },
                    keyframes: {
                        fadeIn:  { '0%': { opacity: 0, transform:'translateY(4px)' }, '100%': { opacity: 1, transform:'none' } },
                        slideIn: { '0%': { transform:'translateX(-100%)' }, '100%': { transform:'translateX(0)' } },
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
        body { font-feature-settings: 'cv11', 'ss01'; -webkit-font-smoothing: antialiased; }

        .nav-link { display:flex; align-items:center; gap:.75rem; padding:.625rem .875rem; border-radius:.625rem;
                    color:#cbd5e1; font-size:.875rem; font-weight:500; transition: all .2s ease; }
        .nav-link:hover { background:rgba(255,255,255,0.05); color:#fff; transform: translateX(4px); }
        .nav-link.active { background:linear-gradient(135deg,#f97316,#ea580c); color:#fff; box-shadow:0 10px 25px -5px rgba(249,115,22,.45); }
        .nav-link svg { flex:none; opacity:.85; transition: opacity .2s ease; }
        .nav-link.active svg { opacity:1; }

        .stat-card { background:#fff; border:1px solid #e2e8f0; border-radius:1rem; padding:1.25rem;
                     box-shadow:0 1px 2px rgba(15,23,42,.04); transition: all .2s ease; }
        .stat-card:hover { transform:translateY(-2px); box-shadow:0 10px 15px -3px rgba(15,23,42,.08); }

        .badge { display:inline-flex; align-items:center; gap:.25rem; font-size:.6875rem; text-transform:uppercase;
                 font-weight:600; letter-spacing:.04em; border-radius:9999px; padding:.25rem .625rem; }
        .badge-issued      { background:#fef3c7; color:#92400e; }
        .badge-accepted    { background:#dbeafe; color:#1e40af; }
        .badge-in_progress { background:#e0e7ff; color:#3730a3; }
        .badge-closed      { background:#d1fae5; color:#065f46; }
        .badge-expired,
        .badge-cancelled,
        .badge-released    { background:#e2e8f0; color:#334155; }
        .badge-delivered   { background:#d1fae5; color:#065f46; }
        .badge-assigned    { background:#fef3c7; color:#92400e; }

        /* nice scrollbar (webkit) */
        ::-webkit-scrollbar { width: 10px; height: 10px; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 8px; border: 2px solid transparent; background-clip: padding-box; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; background-clip: padding-box; }
        ::-webkit-scrollbar-track { background: transparent; }

        /* form controls - premium styling */
        input[type=text], input[type=number], input[type=email], input[type=password],
        input[type=datetime-local], select, textarea {
            border-radius: .75rem; border: 1px solid #e2e8f0; background-color: #f8fafc;
            padding: .625rem .875rem; transition: all .2s ease; font-size: .875rem; width: 100%;
        }
        input:focus, select:focus, textarea:focus {
            background-color: #fff; border-color: #f97316 !important; 
            box-shadow: 0 0 0 4px rgba(249,115,22,.1) !important; outline: none;
        }
        input:disabled, select:disabled, textarea:disabled {
            background-color: #e2e8f0; color: #94a3b8; cursor: not-allowed;
        }
    </style>
</head>
<body class="bg-ink-50 text-ink-900 font-sans antialiased min-h-screen"
      x-data="{ sidebar:false, collapsed: (localStorage.getItem('drv_sidebar_collapsed')==='1') }"
      x-init="$watch('collapsed', v => localStorage.setItem('drv_sidebar_collapsed', v?'1':'0'))">

@php $current = request()->route()?->getName(); @endphp

<div class="min-h-screen relative">

    {{-- ========== SIDEBAR (desktop, floating + rounded + collapsible) ========== --}}
    <aside class="hidden md:flex flex-col bg-ink-900 text-white fixed top-3 left-3 bottom-3 rounded-2xl shadow-pop overflow-hidden transition-[width] duration-200 z-30"
           :class="collapsed ? 'w-[64px]' : 'w-64 lg:w-72'">
        @include('driver_hub::dispatcher.partials.sidebar', ['current' => $current])
    </aside>

    {{-- ========== SIDEBAR (mobile drawer) ========== --}}
    <div x-show="sidebar" x-cloak class="md:hidden fixed inset-0 z-40">
        <div class="absolute inset-0 bg-ink-900/60 backdrop-blur-sm" @click="sidebar=false"></div>
        <aside class="relative w-72 max-w-[80%] h-full bg-ink-900 text-white flex flex-col animate-slide-in rounded-r-2xl overflow-hidden"
               x-data="{ collapsed: false }">
            <button @click="sidebar=false" class="absolute top-3 right-3 p-1.5 rounded-lg text-ink-400 hover:bg-ink-800 z-10">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            @include('driver_hub::dispatcher.partials.sidebar', ['current' => $current])
        </aside>
    </div>

    {{-- ========== MAIN ========== --}}
    <div class="flex flex-col min-h-screen transition-[padding] duration-200"
         :class="collapsed ? 'md:pl-[88px]' : 'md:pl-[296px] lg:pl-[328px]'">

        {{-- Topbar --}}
        <header class="bg-white/90 backdrop-blur-md border-b border-ink-100 sticky top-0 z-20 shadow-sm">
            <div class="px-4 sm:px-8 py-4 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    {{-- mobile hamburger --}}
                    <button @click="sidebar=true" class="md:hidden p-2 rounded-lg hover:bg-ink-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    {{-- desktop collapse toggle --}}
                    <button @click="collapsed = !collapsed"
                            class="hidden md:inline-flex p-2 rounded-lg hover:bg-ink-100 text-ink-600"
                            :title="collapsed ? 'Buka sidebar' : 'Minimize sidebar'">
                        <svg x-show="!collapsed" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
                        <svg x-show="collapsed" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
                    </button>
                    <div class="min-w-0">
                        <nav class="text-xs text-ink-500 hidden sm:block">
                            <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Driver_Hub</a>
                            @hasSection('breadcrumb')
                                <span class="px-1.5 text-ink-300">/</span>
                                @yield('breadcrumb')
                            @endif
                        </nav>
                        <h1 class="text-base sm:text-lg font-semibold text-ink-900 leading-tight truncate">@yield('page_title', 'Dashboard')</h1>
                    </div>
                </div>
                <div class="flex items-center gap-2 sm:gap-3 flex-none">
                    @yield('page_actions')
                </div>
            </div>
        </header>

        {{-- Content --}}
        <main class="flex-1 px-4 sm:px-6 py-5 sm:py-6 animate-fade-in">
            @if (session('success'))
                <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 flex items-start gap-3 shadow-soft">
                    <div class="w-8 h-8 rounded-full bg-emerald-100 grid place-content-center flex-none">
                        <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <p class="text-sm pt-1">{{ session('success') }}</p>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 shadow-soft">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-rose-100 grid place-content-center flex-none">
                            <svg class="w-4 h-4 text-rose-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        </div>
                        <div class="flex-1">
                            <p class="font-semibold text-sm mb-1">Periksa kembali isian:</p>
                            <ul class="list-disc list-inside text-sm space-y-0.5 ml-1">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="text-center text-xs text-ink-500 py-5 border-t border-ink-200 bg-white/60">
            Driver_Hub &copy; {{ date('Y') }} · v1.0.0 · {{ config('app.env') }}
        </footer>
    </div>
</div>

{{-- Audio Notifikasi BBM --}}
<audio id="bbm-alarm-audio" preload="auto">
    <source src="data:audio/mp3;base64,//NExAAAAANIAAAAAExBTUUzLjEwMKqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqq" type="audio/mpeg">
</audio>

{{-- Toast Notifikasi BBM --}}
<div id="bbm-toast" class="fixed bottom-4 right-4 bg-brand-500 text-white px-6 py-4 rounded-xl shadow-brand transform translate-y-20 opacity-0 transition-all duration-300 z-50 flex items-center gap-3">
    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
    <div>
        <p class="font-bold text-sm">Request BBM Masuk!</p>
        <p class="text-xs opacity-90"><span id="bbm-toast-count">0</span> antrean menunggu persetujuan.</p>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const BBM_POLL_URL  = "{{ route('driver-hub.web.dashboard.bbm.pending-count') }}";
        const BBM_INTERVAL  = 60_000; // 60 detik — cukup responsif, tidak membanjiri server
        let lastBbmCount    = 0;
        let pollTimer       = null;
        let fetchInFlight   = false; // cegah concurrent fetch saat tab re-focus

        async function checkPendingBbm() {
            if (fetchInFlight) return;
            fetchInFlight = true;
            try {
                const res  = await fetch(BBM_POLL_URL, { credentials: 'same-origin' });
                if (!res.ok) return;
                const data = await res.json();
                if (data.count > lastBbmCount) {
                    playAlarm();
                    showToast(data.count);
                }
                lastBbmCount = data.count;
            } catch (_) {
                // jaringan putus → diam saja, coba lagi di interval berikutnya
            } finally {
                fetchInFlight = false;
            }
        }

        function startPolling() {
            if (pollTimer !== null) return;
            pollTimer = setInterval(checkPendingBbm, BBM_INTERVAL);
        }

        function stopPolling() {
            if (pollTimer === null) return;
            clearInterval(pollTimer);
            pollTimer = null;
        }

        // Page Visibility API — pause saat tab disembunyikan, resume saat aktif kembali.
        // Ini yang menyebabkan request menumpuk sebelumnya: tiap tab tetap polling
        // walau dispatcher tidak sedang melihatnya.
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                stopPolling();
            } else {
                checkPendingBbm(); // segera cek saat tab kembali aktif
                startPolling();
            }
        });

        function playAlarm() {
            const audio = document.getElementById('bbm-alarm-audio');
            if (!audio) return;
            audio.volume = 1.0;
            audio.play().catch(() => {
                // Fallback Web Audio API beep jika autoplay diblokir browser
                try {
                    const ctx  = new (window.AudioContext || window.webkitAudioContext)();
                    const osc  = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(800, ctx.currentTime);
                    gain.gain.setValueAtTime(0.1, ctx.currentTime);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.3);
                } catch (_) {}
            });
        }

        function showToast(count) {
            const toast = document.getElementById('bbm-toast');
            const label = document.getElementById('bbm-toast-count');
            if (!toast || !label) return;
            label.innerText = count;
            toast.classList.remove('translate-y-20', 'opacity-0');
            setTimeout(() => toast.classList.add('translate-y-20', 'opacity-0'), 5000);
        }

        // Mulai polling hanya jika tab sedang terlihat
        if (!document.hidden) {
            startPolling();
        }
    });
</script>
</body>
</html>
