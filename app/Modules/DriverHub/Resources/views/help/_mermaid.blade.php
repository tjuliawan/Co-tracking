{{-- Mermaid renderer — render diagram client-side dari blok ```mermaid```. --}}
<script type="module">
    import mermaid from 'https://cdn.jsdelivr.net/npm/mermaid@10/dist/mermaid.esm.min.mjs';
    mermaid.initialize({
        startOnLoad: true,
        theme: 'default',
        securityLevel: 'strict',
        flowchart:    { htmlLabels: true, curve: 'basis', padding: 12 },
        sequence:     { actorMargin: 50, messageMargin: 35, mirrorActors: false },
        themeVariables: {
            fontFamily: 'Inter, ui-sans-serif, system-ui',
            fontSize:   '15px',
            primaryColor: '#fff7ed',
            primaryTextColor: '#0f172a',
            primaryBorderColor: '#fb923c',
            lineColor: '#475569',
            secondaryColor: '#dbeafe',
            tertiaryColor: '#bbf7d0',
        },
    });
</script>
