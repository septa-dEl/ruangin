@extends('layouts.app')
@section('title', 'Kelola Ruangan - Ruangin')
@section('content')
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <p class="ef-label text-muted">// Kelola Ruangan</p>
        <h1 class="text-[26px] font-bold leading-tight">Kelola Ruangan</h1>
        <p class="text-[15px] text-muted mt-1">Tambah, ubah, dan nonaktifkan ruangan beserta fasilitasnya</p>
    </div>
    <a href="{{ route('admin.rooms.create') }}" data-room-open="" class="shrink-0 rounded-lg bg-brand text-black text-sm font-semibold px-4 py-2.5 hover:opacity-90">+ Tambah ruangan <span class="arrow-shift inline-block">→</span></a>
</div>
@if(session('status'))<div class="mb-4 rounded-xl bg-ok-soft text-ok text-sm font-medium p-3">{{ session('status') }}</div>@endif
@if($errors->has('room'))<div class="mb-4 rounded-xl bg-bad-soft text-bad text-sm font-medium p-3">{{ $errors->first('room') }}</div>@endif

<div class="mb-4">
    <input id="room-filter" placeholder="Cari nama ruangan atau gedung" class="w-full h-11 px-3.5 rounded-lg border border-line bg-white text-sm focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink">
</div>

<div class="bg-white rounded-xl border border-line overflow-x-auto corner-cut">
    <table class="w-full text-sm">
        <thead class="bg-field text-left text-[13px] font-medium text-muted">
            <tr><th class="p-4">Nama</th><th class="p-4">Gedung</th><th class="p-4">Tipe</th><th class="p-4">Kapasitas</th><th class="p-4">Fasilitas</th><th class="p-4">Status</th><th class="p-4">Aksi</th></tr>
        </thead>
        <tbody id="room-rows">
        @foreach($rooms as $r)
            <tr class="border-t border-line" data-search="{{ strtolower($r->name . ' ' . $r->building->name) }}">
                <td class="p-4 font-semibold">{{ $r->name }}</td>
                <td class="p-4">{{ $r->building->name }}</td>
                <td class="p-4">{{ ucfirst($r->type) }}</td>
                <td class="p-4">{{ $r->capacity }}</td>
                <td class="p-4"><div class="flex flex-wrap gap-1.5">@foreach($r->facilities as $f)<span class="rounded-full bg-chip text-muted text-xs font-medium px-2.5 py-1">{{ $f->name }}</span>@endforeach</div></td>
                <td class="p-4"><span class="rounded-full text-xs font-semibold px-2.5 py-1 {{ $r->is_active ? 'bg-ok-soft text-ok' : 'bg-chip text-muted' }}">{{ $r->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="p-4 whitespace-nowrap">
                    <a class="text-ink text-[13px] font-semibold" href="{{ route('admin.rooms.edit', $r) }}" data-room-open="{{ $r->id }}">Ubah</a>
                    <form method="POST" action="{{ route('admin.rooms.destroy', $r) }}" class="inline ml-3" data-confirm-title="Hapus ruangan ini?" data-confirm-text="Ruangan yang sudah dipakai di jadwal atau pemesanan tidak bisa dihapus; nonaktifkan saja. Tindakan ini tidak bisa dibatalkan." data-confirm-ok="Hapus ruangan">@csrf @method('DELETE')<button class="text-bad text-[13px] font-semibold">Hapus</button></form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<script>
document.getElementById('room-filter').addEventListener('input', e => {
    const q = e.target.value.toLowerCase();
    document.querySelectorAll('#room-rows tr').forEach(tr => tr.hidden = !tr.dataset.search.includes(q));
});
</script>
@include('admin.rooms._dialog')
@endsection
