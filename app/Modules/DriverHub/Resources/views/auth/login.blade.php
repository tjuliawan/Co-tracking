<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title>Login · CO Tracking (Driver_Hub)</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui'], mono: ['JetBrains Mono', 'ui-monospace'] },
                    colors: {
                        brand: { 50:'#fff7ed', 100:'#ffedd5', 200:'#fed7aa', 300:'#fdba74', 400:'#fb923c', 500:'#f97316', 600:'#ea580c', 700:'#c2410c', 800:'#9a3412', 900:'#7c2d12' },
                        ink:   { 50:'#f8fafc', 100:'#f1f5f9', 200:'#e2e8f0', 300:'#cbd5e1', 400:'#94a3b8', 500:'#64748b', 600:'#475569', 700:'#334155', 800:'#1e293b', 900:'#0f172a', 950:'#020617' },
                    },
                    boxShadow: { 'soft': '0 10px 40px -10px rgba(15,23,42,.08)', 'brand': '0 10px 25px -5px rgba(249,115,22,.45)' },
                }
            }
        }
    </script>
    <style>
        body { font-feature-settings: 'cv11', 'ss01'; -webkit-font-smoothing: antialiased; }
        
        /* Custom Input Styling */
        .form-input {
            width: 100%; border: 1px solid #e2e8f0; border-radius: 0.75rem; padding: 0.75rem 1rem 0.75rem 2.75rem; 
            font-size: 0.875rem; background-color: #f8fafc; transition: all 0.2s ease;
        }
        .form-input:focus {
            background-color: #fff; border-color: #f97316; box-shadow: 0 0 0 4px rgba(249,115,22,0.1); outline: none;
        }
        .form-input:disabled { background-color: #e2e8f0; color: #94a3b8; cursor: not-allowed; }

        /* Animation Keyframes for background dots */
        @keyframes pulse-dot { 0%, 100% { opacity: 0.2; transform: scale(0.8); } 50% { opacity: 1; transform: scale(1.2); } }
        .dot-1 { animation: pulse-dot 3s ease-in-out infinite; }
        .dot-2 { animation: pulse-dot 3s ease-in-out infinite 1s; }
        .dot-3 { animation: pulse-dot 3s ease-in-out infinite 2s; }
        
        /* Dashline animation */
        @keyframes dash { to { stroke-dashoffset: -20; } }
        .dash-line { stroke-dasharray: 6; animation: dash 1s linear infinite; }
    </style>
</head>
<body class="bg-white font-sans text-ink-900 relative min-h-screen overflow-x-hidden"
      x-data="{ showSplash: true, showForm: false }"
      x-init="setTimeout(() => { showSplash = false; setTimeout(() => { showForm = true }, 300) }, 2000)">

    {{-- ==================== SPLASH SCREEN ==================== --}}
    <div x-show="showSplash" 
         x-transition:leave="transition ease-in duration-700"
         x-transition:leave-start="opacity-100 transform translate-y-0"
         x-transition:leave-end="opacity-0 transform -translate-y-10"
         class="fixed inset-0 z-50 bg-ink-950 flex flex-col items-center justify-center pointer-events-none">
        
        <!-- Decorative Glow -->
        <div class="absolute w-96 h-96 rounded-full bg-brand-500/20 blur-[100px]"></div>
        
        <div class="relative flex flex-col items-center"
             x-data="{ scale: false }" x-init="setTimeout(() => scale = true, 100)">
            <!-- Logo Icon -->
            <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-brand-400 to-brand-600 text-white flex items-center justify-center shadow-brand transition-transform duration-1000"
                 :class="scale ? 'scale-100' : 'scale-50 opacity-0'">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            
            <!-- Text -->
            <h1 class="mt-6 text-3xl font-extrabold text-white tracking-tight transition-all duration-1000 delay-200"
                :class="scale ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4'">
                CO Tracking
            </h1>
            <p class="mt-2 text-brand-200 tracking-widest text-xs uppercase font-semibold transition-all duration-1000 delay-300"
               :class="scale ? 'opacity-100' : 'opacity-0'">
                Initializing System...
            </p>

            <!-- Loading bar -->
            <div class="mt-10 w-48 h-1 bg-ink-800 rounded-full overflow-hidden transition-all duration-1000 delay-500"
                 :class="scale ? 'opacity-100' : 'opacity-0'">
                <div class="h-full bg-brand-500 rounded-full w-0 animate-[slideRight_1.5s_ease-out_forwards]" style="animation: slideRight 1.5s ease-out forwards;"></div>
            </div>
            <style>@keyframes slideRight { to { width: 100%; } }</style>
        </div>
    </div>

    {{-- ==================== MAIN LAYOUT (SPLIT SCREEN) ==================== --}}
    <div class="flex min-h-screen">
        
        {{-- LEFT SIDE: Visuals & Branding (Hidden on small screens) --}}
        <div class="hidden md:flex md:w-5/12 lg:w-1/2 relative bg-ink-950 flex-col justify-between overflow-hidden p-12">
            <!-- Dynamic Background -->
            <div class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMiIgY3k9IjIiIHI9IjEiIGZpbGw9InJnYmEoMjU1LDI1NSwyNTUsMC4wNSkiLz48L3N2Zz4=')] [mask-image:radial-gradient(ellipse_at_center,black_40%,transparent_80%)]"></div>
            
            <!-- Floating Glowing Orbs -->
            <div class="absolute -top-32 -left-24 w-96 h-96 rounded-full bg-brand-600/20 blur-[100px]"></div>
            <div class="absolute bottom-20 -right-20 w-[28rem] h-[28rem] rounded-full bg-sky-500/10 blur-[100px]"></div>

            <!-- Top Header in Visual Side -->
            <div class="relative z-10 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-400 to-brand-600 grid place-content-center text-white font-bold text-xl shadow-brand">D</div>
                <span class="text-white font-bold text-xl tracking-tight">Driver_Hub</span>
            </div>

            <!-- Center Visual Art (Abstract Route Tracking) -->
            <div class="relative z-10 flex-1 flex flex-col justify-center">
                <div class="relative w-full max-w-md mx-auto aspect-video">
                    <svg viewBox="0 0 400 250" class="w-full h-full drop-shadow-2xl">
                        <!-- Path 1 -->
                        <path d="M 50 200 C 100 200, 150 100, 200 150 S 300 50, 350 100" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="3" stroke-linecap="round"/>
                        <path d="M 50 200 C 100 200, 150 100, 200 150 S 300 50, 350 100" fill="none" stroke="#f97316" stroke-width="3" class="dash-line" stroke-linecap="round"/>
                        
                        <!-- Nodes -->
                        <circle cx="50" cy="200" r="6" fill="#f97316" class="dot-1"/>
                        <circle cx="200" cy="150" r="6" fill="#38bdf8" class="dot-2"/>
                        <circle cx="350" cy="100" r="8" fill="#10b981" class="dot-3"/>
                        <circle cx="350" cy="100" r="3" fill="#ffffff" />
                        
                        <!-- Mini Card -->
                        <g transform="translate(160, 100)">
                            <rect width="90" height="30" rx="6" fill="rgba(255,255,255,0.1)" stroke="rgba(255,255,255,0.2)"/>
                            <text x="15" y="20" fill="#fff" font-family="Inter" font-size="10" font-weight="600">On Transit</text>
                            <circle cx="75" cy="15" r="3" fill="#10b981" class="dot-1"/>
                        </g>
                    </svg>
                </div>
                
                <div class="mt-8">
                    <h2 class="text-3xl lg:text-4xl font-bold text-white leading-tight">Sistem Pemantauan<br/><span class="text-transparent bg-clip-text bg-gradient-to-r from-brand-400 to-brand-600">CO Tracking</span> Terpadu.</h2>
                    <p class="mt-4 text-ink-300 text-sm max-w-md leading-relaxed">
                        Pantau pergerakan armada, validasi BBM, dan optimalkan pengiriman harian melalui panel kontrol cerdas Driver_Hub.
                    </p>
                </div>
            </div>

            <!-- Footer in Visual Side -->
            <div class="relative z-10">
                <p class="text-xs text-ink-500 font-mono">&copy; {{ date('Y') }} PT.Handal Guna Sarana</p>
            </div>
        </div>

        {{-- RIGHT SIDE: Login Form --}}
        <div class="flex-1 flex flex-col justify-center px-6 sm:px-12 lg:px-24 bg-white relative">
            
            <!-- Mobile Header (Visible only on mobile) -->
            <div class="md:hidden absolute top-6 left-6 flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-brand-400 to-brand-600 grid place-content-center text-white font-bold text-sm shadow-brand">D</div>
                <span class="text-ink-900 font-bold tracking-tight">CO Tracking</span>
            </div>

            <div class="w-full max-w-sm mx-auto"
                 x-show="showForm" x-cloak
                 x-transition:enter="transition ease-out duration-700 delay-300"
                 x-transition:enter-start="opacity-0 transform translate-y-8"
                 x-transition:enter-end="opacity-100 transform translate-y-0">
                
                <h2 class="text-2xl font-bold text-ink-900">Selamat Datang Kembali</h2>
                <p class="text-sm text-ink-500 mt-1.5">Masuk untuk mengelola operasional armada.</p>

                @if ($errors->any())
                    <div class="mt-6 rounded-xl bg-rose-50 border border-rose-100 p-4 flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-rose-100 flex items-center justify-center flex-none">
                            <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        </div>
                        <p class="text-sm text-rose-800 leading-relaxed font-medium pt-0.5">{{ $errors->first() }}</p>
                    </div>
                @endif

                @if (session('status'))
                    <div class="mt-6 rounded-xl bg-emerald-50 border border-emerald-100 p-4 flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-emerald-100 flex items-center justify-center flex-none">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <p class="text-sm text-emerald-800 leading-relaxed font-medium pt-0.5">{{ session('status') }}</p>
                    </div>
                @endif

                @php
                    $branchesPayload = $branches->map(fn ($b) => [
                        'cab_code'     => $b->cab_code,
                        'cab_desc'     => $b->cab_desc,
                        'cab_compcode' => $b->cab_compcode,
                    ])->values();
                @endphp

                <form method="POST" action="{{ route('driver-hub.web.login.attempt') }}" class="mt-8 space-y-5"
                      x-data='{
                          allBranches: @json($branchesPayload),
                          company: @json(old("company_code", "")),
                          branch: @json(old("rec_areacode", "")),
                          get branches() { return this.allBranches.filter(b => b.cab_compcode === this.company); }
                      }'
                      x-init="$watch('company', () => { if (!branches.find(b => b.cab_code === branch)) branch = '' })">
                    @csrf

                    {{-- Step 1: Company --}}
                    <div>
                        <label class="block text-[11px] font-bold text-ink-500 uppercase tracking-wider mb-2">Company</label>
                        <div class="relative">
                            <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <select name="company_code" x-model="company" required class="form-input appearance-none">
                                <option value=""> pilih company </option>
                                @foreach ($companies as $c)
                                    <option value="{{ $c->company_code }}">{{ $c->company_desc }}</option>
                                @endforeach
                            </select>
                            <svg class="w-4 h-4 absolute right-3.5 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/></svg>
                        </div>
                    </div>

                    {{-- Step 2: Cabang --}}
                    <div>
                        <label class="block text-[11px] font-bold text-ink-500 uppercase tracking-wider mb-2">Cabang (Area)</label>
                        <div class="relative">
                            <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <select name="rec_areacode" x-model="branch" required :disabled="!company" class="form-input appearance-none">
                                <option value="" x-text="company ? ' pilih cabang ' : ' pilih company dulu '"></option>
                                <template x-for="b in branches" :key="b.cab_code">
                                    <option :value="b.cab_code" x-text="b.cab_desc + ' (' + b.cab_code + ')'"></option>
                                </template>
                            </select>
                            <svg class="w-4 h-4 absolute right-3.5 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/></svg>
                        </div>
                    </div>

                    {{-- Step 3: Username --}}
                    <div>
                        <label class="block text-[11px] font-bold text-ink-500 uppercase tracking-wider mb-2">Username</label>
                        <div class="relative">
                            <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <input type="text" name="usr_loginname" value="{{ old('usr_loginname') }}" required placeholder="Ketik username Anda" class="form-input">
                        </div>
                    </div>

                    {{-- Step 4: Password --}}
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-[11px] font-bold text-ink-500 uppercase tracking-wider">Password</label>
                            <label class="flex items-center gap-1.5 text-[11px] text-ink-500 cursor-pointer hover:text-ink-700">
                                <input type="checkbox" name="remember" value="1" class="w-3.5 h-3.5 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                                Ingat saya
                            </label>
                        </div>
                        <div class="relative" x-data="{ show: false }">
                            <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            <input :type="show ? 'text' : 'password'" name="password" required placeholder="••••••••" class="form-input pr-10">
                            <button type="button" @click="show=!show" class="absolute right-2 top-1/2 -translate-y-1/2 p-2 text-ink-400 hover:text-ink-700 transition">
                                <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg x-show="show" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88L3 3m6.88 6.88L21 21"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full mt-2 inline-flex items-center justify-center gap-2 bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 rounded-xl shadow-brand transition-all hover:-translate-y-0.5 focus:ring-4 focus:ring-brand-500/30 disabled:opacity-50 disabled:hover:translate-y-0 disabled:cursor-not-allowed"
                            :disabled="!company || !branch">
                        Masuk ke Panel
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </button>
                </form>

                <div class="mt-8 flex flex-col sm:flex-row items-center justify-between gap-4 pt-6 border-t border-ink-100">
                    <p class="text-xs text-ink-500 text-center sm:text-left">
                        Belum punya akun? <a href="{{ route('driver-hub.web.register') }}" class="font-bold text-brand-600 hover:text-brand-700 ml-1">Daftar sekarang</a>
                    </p>
                    <a href="{{ route('driver-hub.web.help.index') }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-600 hover:text-ink-900 bg-ink-50 hover:bg-ink-100 px-3 py-1.5 rounded-lg border border-ink-200 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Panduan Penggunaan
                    </a>
                </div>
                
                <p class="md:hidden text-center text-[10px] text-ink-400 mt-10">
                    &copy; {{ date('Y') }} PT. HGS Indonesia · v1.0.0
                </p>

            </div>
        </div>
    </div>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</body>
</html>
