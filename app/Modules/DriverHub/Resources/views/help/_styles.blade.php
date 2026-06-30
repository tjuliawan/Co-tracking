{{-- Styling konten panduan (mini "prose" tanpa @tailwindcss/typography). --}}
<style>
    .prose-doc { color: #1e293b; line-height: 1.7; font-size: 15px; }
    .prose-doc h1 { font-size: 1.875rem; font-weight: 800; margin: 0 0 1.25rem; color: #0f172a; letter-spacing: -.01em; }
    .prose-doc h2 { font-size: 1.5rem; font-weight: 700; margin: 2.25rem 0 .9rem; color: #0f172a;
                    padding-bottom: .35rem; border-bottom: 2px solid #fed7aa; }
    .prose-doc h3 { font-size: 1.2rem; font-weight: 700; margin: 1.75rem 0 .6rem; color: #1e293b; }
    .prose-doc h4 { font-size: 1.02rem; font-weight: 600; margin: 1.25rem 0 .4rem; color: #334155; }
    .prose-doc p  { margin: .65rem 0; }
    .prose-doc a  { color: #ea580c; text-decoration: underline; text-underline-offset: 2px; }
    .prose-doc a:hover { color: #c2410c; }
    .prose-doc strong { color: #0f172a; font-weight: 700; }
    .prose-doc ul, .prose-doc ol { margin: .6rem 0 .9rem 1.25rem; padding-left: .75rem; }
    .prose-doc ul li { list-style: disc; margin: .25rem 0; }
    .prose-doc ol li { list-style: decimal; margin: .25rem 0; }
    .prose-doc li > ul, .prose-doc li > ol { margin-top: .25rem; }
    .prose-doc code { background: #f1f5f9; color: #c2410c; padding: 1px 6px; border-radius: 4px;
                      font-family: 'JetBrains Mono','ui-monospace',monospace; font-size: 87%; }
    .prose-doc pre { background: #0f172a; color: #e2e8f0; padding: 1rem 1.1rem; border-radius: 10px;
                     overflow-x: auto; margin: .9rem 0; font-size: 13px; line-height: 1.5; }
    .prose-doc pre code { background: transparent; color: inherit; padding: 0; }
    .prose-doc blockquote { border-left: 4px solid #fb923c; background: #fff7ed; padding: .65rem 1rem;
                            border-radius: 0 8px 8px 0; color: #7c2d12; margin: .9rem 0; }
    .prose-doc blockquote p { margin: .3rem 0; }
    .prose-doc table { width: 100%; border-collapse: collapse; margin: 1rem 0; font-size: 14px;
                       border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; }
    .prose-doc thead { background: #f8fafc; }
    .prose-doc th, .prose-doc td { padding: .6rem .8rem; border-bottom: 1px solid #e2e8f0;
                                   text-align: left; vertical-align: top; }
    .prose-doc th { font-weight: 600; color: #334155; font-size: 12px; text-transform: uppercase; letter-spacing: .03em; }
    .prose-doc tr:last-child td { border-bottom: 0; }
    .prose-doc hr { border: 0; border-top: 1px solid #e2e8f0; margin: 2rem 0; }
    .prose-doc .mermaid { background: #f8fafc; padding: 1.25rem; border-radius: 12px; border: 1px solid #e2e8f0;
                          text-align: center; margin: 1rem 0; }
    .prose-doc .mermaid svg { max-width: 100%; height: auto; }
    .prose-doc img { max-width: 100%; border-radius: 8px; margin: .8rem 0; }
    .prose-doc kbd { display: inline-block; background: #f8fafc; border: 1px solid #cbd5e1;
                     border-bottom-width: 2px; border-radius: 4px; padding: 1px 5px; font-size: 11px;
                     font-family: 'JetBrains Mono','ui-monospace',monospace; color: #334155; }

    /* === Print stylesheet — dipakai saat browser save as PDF === */
    @media print {
        @page { margin: 1.4cm 1.2cm; size: A4; }
        body { background: #fff !important; color: #000 !important; }
        .print\:hidden, header, footer button, nav, aside, [x-cloak] { display: none !important; }
        article { box-shadow: none !important; border: 0 !important; padding: 0 !important; }
        .prose-doc { color: #000 !important; font-size: 11.5pt; line-height: 1.55; }
        .prose-doc h1 { font-size: 22pt; }
        .prose-doc h2 { font-size: 16pt; border-bottom-color: #94a3b8 !important; page-break-after: avoid; }
        .prose-doc h3 { font-size: 13pt; page-break-after: avoid; }
        .prose-doc h4 { font-size: 11.5pt; page-break-after: avoid; }
        .prose-doc table, .prose-doc pre, .prose-doc .mermaid, .prose-doc blockquote { page-break-inside: avoid; }
        .prose-doc table { font-size: 10pt; }
        .prose-doc .mermaid { background: #fff !important; border-color: #cbd5e1 !important; padding: .5rem; }
        .prose-doc a { color: #000 !important; text-decoration: none !important; }
        .prose-doc code, .prose-doc pre { background: #f1f5f9 !important; color: #000 !important; }
    }
</style>
