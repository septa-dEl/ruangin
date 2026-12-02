@extends('layouts.app')
@section('title', 'Pantauan Ruangan - Ruangin')
@section('content')
<div class="flex items-end justify-between mb-4">
    <div>
        <p class="ef-label text-muted">// Pantauan Ruangan</p>
        <h1 class="text-2xl font-bold">Pantauan Ruangan</h1>
        <p class="text-sm text-slate-500">Ruangan yang sedang dipakai sekarang. Diperbarui otomatis tiap 15 detik.</p>
    </div>
    <div class="text-sm text-slate-500 text-right">
        <div id="clock" class="text-lg font-semibold text-slate-800"></div>
        <div id="updated"></div>
    </div>
</div>
<div class="flex gap-4 text-sm mb-4">
    <span class="rounded-full px-3 py-1 bg-red-100 text-red-700" id="count-use"></span>
    <span class="rounded-full px-3 py-1 bg-emerald-100 text-emerald-700" id="count-free"></span>
</div>
<div id="grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4"></div>
<p id="error" class="hidden mt-4 text-sm text-red-700">Gagal memperbarui data. Mencoba lagi...</p>

<script>
    const dataUrl = {{ Illuminate\Support\Js::from(route('monitor.data')) }};
    let snapshot = {{ Illuminate\Support\Js::from($snapshot) }};

    function el(tag, cls, text) {
        const e = document.createElement(tag);
        if (cls) e.className = cls;
        if (text !== undefined) e.textContent = text; // textContent: nama kegiatan dari pengguna tidak dieksekusi sebagai HTML
        return e;
    }

    function render() {
        const grid = document.getElementById('grid');
        grid.replaceChildren();
        let inUse = 0;
        for (const r of snapshot.rooms) {
            const busy = r.state === 'in_use';
            inUse += busy ? 1 : 0;
            const card = el('div', 'bg-white rounded-xl border p-4 ' + (busy ? 'border-red-200' : 'border-slate-200'));
            const head = el('div', 'flex items-center justify-between');
            const name = el('div', 'font-semibold', r.name);
            name.appendChild(el('span', 'ml-2 text-xs font-normal text-slate-500', r.building + ' · ' + r.capacity + ' orang'));
            head.appendChild(name);
            head.appendChild(el('span', 'text-xs rounded-full px-2 py-0.5 ' + (busy ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700'), busy ? 'Dipakai' : 'Kosong'));
            card.appendChild(head);
            if (busy) {
                card.appendChild(el('div', 'text-sm mt-2', r.current.label));
                card.appendChild(el('div', 'text-xs text-slate-500 mt-1',
                    (r.current.source === 'kuliah' ? 'Kuliah' : 'Pemesanan') + ' · sampai ' + r.until));
            } else {
                card.appendChild(el('div', 'text-sm text-slate-500 mt-2',
                    r.next ? 'Berikutnya ' + r.next.start + ': ' + r.next.label : 'Tidak ada pemakaian lagi hari ini'));
            }
            grid.appendChild(card);
        }
        document.getElementById('count-use').textContent = inUse + ' dipakai';
        document.getElementById('count-free').textContent = (snapshot.rooms.length - inUse) + ' kosong';
        document.getElementById('clock').textContent = snapshot.time.slice(0, 5) + ' WIB';
        document.getElementById('updated').textContent = snapshot.date + ' · diperbarui ' + snapshot.time;
    }

    async function refresh() {
        try {
            const res = await fetch(dataUrl, {headers: {'Accept': 'application/json'}});
            if (!res.ok) throw new Error(res.status);
            snapshot = await res.json();
            document.getElementById('error').classList.add('hidden');
            render();
        } catch (e) {
            document.getElementById('error').classList.remove('hidden');
        }
    }

    render();
    setInterval(refresh, 15000);
</script>
@endsection
