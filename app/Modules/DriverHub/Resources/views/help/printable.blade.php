<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan CO-Tracking — Cetak / PDF</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white text-ink-900 font-sans">

    {{-- Mini banner di atas (hilang saat print) --}}
    <div class="bg-blue-50 border-b border-blue-200 print:hidden">
        <div class="max-w-4xl mx-auto px-4 py-3 flex items-center justify-between gap-3 text-sm">
            <p class="text-blue-900">
                <strong>Dialog Print akan terbuka otomatis.</strong>
                Pilih <strong>Save as PDF</strong> sebagai tujuan untuk menyimpan ke file.
            </p>
            <button onclick="window.print()" class="bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold px-3 py-1.5 rounded">Print Lagi</button>
        </div>
    </div>

    <main class="max-w-4xl mx-auto px-6 sm:px-10 py-8">
        <div class="mb-6 pb-4 border-b-2 border-brand-300">
            <h1 class="text-2xl font-bold text-ink-900">Buku Panduan CO-Tracking</h1>
            <p class="text-sm text-ink-600 mt-1">Untuk Driver &amp; Dispatcher · Update {{ $lastUpdated }}</p>
        </div>

        <article class="prose-doc">
            {!! $html !!}
        </article>

        <footer class="mt-12 pt-4 border-t border-ink-200 text-center text-xs text-ink-500">
            CO-Tracking · Panduan Penggunaan v1.0 · {{ date('d M Y') }}
        </footer>
    </main>

    @include('driver_hub::help._styles')
    @include('driver_hub::help._mermaid')

    <script>
        // Auto-trigger dialog print setelah Mermaid selesai render.
        // Mermaid butuh ~600 ms; tunggu sedikit lebih agar diagram pasti tampil.
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 1200);
        });
    </script>
</body>
</html>
