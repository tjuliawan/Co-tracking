<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title>Panduan Penggunaan · CO-Tracking</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: {
                fontFamily: { sans: ['Inter','ui-sans-serif','system-ui'], mono: ['JetBrains Mono','ui-monospace'] },
                colors: {
                    brand: { 50:'#fff7ed',100:'#ffedd5',200:'#fed7aa',300:'#fdba74',400:'#fb923c',500:'#f97316',600:'#ea580c',700:'#c2410c',800:'#9a3412',900:'#7c2d12' },
                    ink:   { 50:'#f8fafc',100:'#f1f5f9',200:'#e2e8f0',300:'#cbd5e1',400:'#94a3b8',500:'#64748b',600:'#475569',700:'#334155',800:'#1e293b',900:'#0f172a',950:'#020617' },
                },
            }}
        }
    </script>
    <style>
        body { -webkit-font-smoothing: antialiased; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-ink-50 text-ink-900 font-sans">

    {{-- Top bar publik --}}
    <header class="bg-ink-900 text-white sticky top-0 z-30 shadow-md print:hidden">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="inline-flex w-9 h-9 rounded-lg bg-gradient-to-br from-brand-400 to-brand-600 grid place-content-center font-bold flex-none">D</span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold leading-tight truncate">Panduan CO-Tracking</p>
                    <p class="text-[11px] text-ink-400 truncate">Untuk Driver &amp; Dispatcher · update {{ $lastUpdated }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-none">
                <a href="{{ route('driver-hub.web.help.printable') }}" target="_blank" rel="noopener"
                   class="hidden sm:inline-flex items-center gap-1.5 text-xs sm:text-sm bg-white text-ink-900 hover:bg-ink-100 px-3 py-1.5 rounded-lg font-medium">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                    Simpan PDF
                </a>
                <a href="{{ route('driver-hub.web.login') }}"
                   class="inline-flex items-center gap-1.5 text-xs sm:text-sm bg-brand-600 hover:bg-brand-700 text-white px-3 py-1.5 rounded-lg font-medium">
                    Login Dispatcher
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 py-6 sm:py-8">

        {{-- Banner cara simpan PDF --}}
        <div class="mb-5 rounded-xl bg-blue-50 border border-blue-200 p-4 sm:p-5 text-sm text-blue-900 print:hidden">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 mt-0.5 flex-none text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div class="flex-1">
                    <p class="font-semibold">Cara menyimpan panduan ini sebagai PDF:</p>
                    <ol class="list-decimal list-inside mt-1.5 space-y-0.5 text-blue-800 text-[13px]">
                        <li>Klik tombol <strong>Simpan PDF</strong> di kanan atas (atau tekan <kbd class="bg-white px-1 rounded border border-blue-300 text-[11px]">Ctrl + P</kbd>).</li>
                        <li>Pilih tujuan/printer: <strong>Save as PDF</strong> (atau <em>Microsoft Print to PDF</em>).</li>
                        <li>Klik <strong>Save</strong>, simpan ke HP/laptop.</li>
                    </ol>
                    <p class="mt-2 text-[12px] text-blue-700">Setelah jadi file PDF, bisa dibuka tanpa internet dan dikirim via WhatsApp ke driver lain.</p>
                </div>
            </div>
        </div>

        <article class="bg-white rounded-2xl shadow-sm border border-ink-200 p-6 sm:p-10 prose-doc">
            {!! $html !!}
        </article>

        <footer class="mt-8 text-center text-xs text-ink-500 print:hidden">
            <p>&copy; {{ date('Y') }} CO-Tracking · Panduan Penggunaan v1.0 · Update {{ $lastUpdated }}</p>
            <p class="mt-1">
                <a href="{{ route('driver-hub.web.help.download') }}" class="text-brand-600 hover:underline">Unduh sumber Markdown</a>
                ·
                <a href="{{ route('driver-hub.web.login') }}" class="text-brand-600 hover:underline">Login Dispatcher</a>
            </p>
        </footer>
    </main>

    @include('driver_hub::help._styles')
    @include('driver_hub::help._mermaid')
</body>
</html>
