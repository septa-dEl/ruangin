<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#141414">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' fill='%23ffe800'/%3E%3Crect width='7' height='32' fill='%23141414'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Saira+Condensed:wght@500;600;700&family=Barlow:wght@400;500;600;700&family=Roboto+Mono:wght@400;500&display=swap" rel="stylesheet">
{{-- Sementara memakai Tailwind CDN; diganti Vite + Tailwind saat dependensi frontend terpasang. --}}
<script src="https://cdn.tailwindcss.com"></script>
<style>
    h1, h2, h3, .font-display { font-family: 'Saira Condensed', Barlow, sans-serif; letter-spacing: .01em; }
    button, a, input, select, textarea { transition: background-color .15s ease, color .15s ease, border-color .15s ease, transform .1s ease; }
    button:active:not(:disabled) { transform: translateY(1px); }
    html { scroll-behavior: smooth; }
    :focus-visible { outline: 2px solid #141414; outline-offset: 2px; }
    .skip-link { position: absolute; left: 8px; top: -48px; z-index: 100; background: #ffe800; color: #141414; font-weight: 600; padding: 10px 16px; border-left: 4px solid #141414; }
    .skip-link:focus { top: 8px; }
    body { background-image: radial-gradient(#dfe3e8 1px, transparent 1px); background-size: 28px 28px; }
    /* Potongan sudut kanan atas ala Endfield */
    h1 { text-transform: uppercase; letter-spacing: .02em; }
    button.bg-brand, a.bg-brand { border-left: 3px solid #141414; }
    .corner-cut { clip-path: polygon(0 0, calc(100% - 18px) 0, 100% 18px, 100% 100%, 0 100%); }
    /* Tekstur cincin konsentris untuk kepala kartu */
    .tex-rings { background-image: repeating-radial-gradient(circle at 82% 55%, transparent 0 26px, rgba(255,232,0,.14) 26px 27px); }
    .ef-label { font-family: 'Roboto Mono', ui-monospace, monospace; font-size: 11px; font-weight: 500; letter-spacing: .08em; text-transform: uppercase; }
    .tnum { font-variant-numeric: tabular-nums; }
    .arrow-shift { transition: transform .15s ease; }
    a:hover .arrow-shift, button:hover .arrow-shift { transform: translateX(3px); }
    @keyframes ef-pop { from { opacity: 0; transform: translateY(6px) scale(.98); } to { opacity: 1; transform: none; } }
    .ef-pop { animation: ef-pop .16s ease-out; }
    dialog[open] { animation: ef-pop .18s ease-out; }
    dialog::backdrop { animation: ef-fade .18s ease-out; }
    @keyframes ef-fade { from { opacity: 0; } to { opacity: 1; } }
    @media print { .skip-link { display: none !important; } }
    @media print { aside, header, .no-print { display: none !important; } main { padding: 0 !important; } body { background: #fff; } }
    @media (prefers-reduced-motion: reduce) { * { transition: none !important; animation: none !important; } }
</style>
<script>
    tailwind.config = {theme: {extend: {
        fontFamily: {
            sans: ['Barlow', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            display: ['"Saira Condensed"', 'Barlow', 'sans-serif'],
            mono: ['"Roboto Mono"', 'ui-monospace', 'monospace'],
        },
        colors: {
            brand: '#ffe800', 'brand-soft': '#fff7a8', deep: '#2b2b2b', page: '#f8fafc', field: '#f2f2f2', teal: '#00c9a7',
            line: '#b9b9b9', ink: '#141414', muted: '#5c5c5c', chip: '#dadada',
            ok: '#00694e', 'ok-soft': '#d9f4ea', warn: '#7a5c00', 'warn-soft': '#fff1a0',
            bad: '#c0122f', 'bad-soft': '#fde0e5', ai: '#d6006f', 'ai-soft': '#fce3f0',
        },
        borderRadius: {lg: '2px', xl: '2px', '2xl': '4px'},
    }}}
</script>

<script>
    // Kirim jam peramban (epoch ms) lewat cookie supaya "sekarang" di peladen mengikuti jam asli pengguna.
    (function () {
        function sync() { try { document.cookie = 'ruangin_clock=' + Date.now() + '; path=/; max-age=86400; SameSite=Lax'; } catch (e) {} }
        sync(); setInterval(sync, 15000);
        ['click', 'submit', 'keydown', 'pagehide', 'beforeunload', 'visibilitychange', 'pageshow'].forEach(function (ev) { addEventListener(ev, sync, true); });
    })();
</script>
<script>
    // Cegah kirim ganda: formulir POST yang sudah terkirim tidak dikirim lagi sampai halaman dimuat ulang.
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (e.defaultPrevented || String(f.method).toLowerCase() === 'get') { return; }
        if (f.dataset.sent) { e.preventDefault(); return; }
        f.dataset.sent = '1';
        f.querySelectorAll('button:not([type]),button[type=submit]').forEach(function (b) { b.setAttribute('aria-busy', 'true'); b.classList.add('opacity-60', 'cursor-wait'); });
    });
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) { document.querySelectorAll('form[data-sent]').forEach(function (f) { delete f.dataset.sent; }); }
    });
</script>
