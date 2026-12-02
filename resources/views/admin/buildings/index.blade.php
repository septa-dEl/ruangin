@extends('layouts.app')
@section('title', 'Kelola Gedung - Ruangin')
@section('content')
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <p class="ef-label text-muted">// Kelola Gedung</p>
        <h1 class="text-[26px] font-bold leading-tight">Kelola Gedung</h1>
        <p class="text-[15px] text-muted mt-1">Gedung dipakai untuk mengelompokkan ruangan</p>
    </div>
    <a href="{{ route('admin.buildings.create') }}" class="shrink-0 rounded-lg bg-brand text-black text-sm font-semibold px-4 py-2.5 hover:opacity-90">+ Tambah gedung</a>
</div>
<div class="bg-white rounded-xl border border-line overflow-x-auto corner-cut">
    <table class="w-full text-sm">
        <thead class="bg-field text-left text-[13px] font-medium text-muted">
            <tr><th class="p-4">Nama</th><th class="p-4">Lokasi</th><th class="p-4">Ruangan</th><th class="p-4">Aksi</th></tr>
        </thead>
        <tbody>
        @forelse($buildings as $b)
            <tr class="border-t border-line">
                <td class="p-4 font-semibold">{{ $b->name }}</td>
                <td class="p-4 text-muted">{{ $b->location ?: '-' }}</td>
                <td class="p-4 text-muted">{{ $b->rooms_count }} ruangan</td>
                <td class="p-4 whitespace-nowrap">
                    <a class="text-ink text-[13px] font-semibold" href="{{ route('admin.buildings.edit', $b) }}">Ubah</a>
                    <form method="POST" action="{{ route('admin.buildings.destroy', $b) }}" class="inline ml-3"
                          data-confirm-title="Hapus gedung {{ $b->name }}?" data-confirm-text="{{ $b->rooms_count ? 'Gedung masih punya ' . $b->rooms_count . ' ruangan, jadi tidak bisa dihapus.' : 'Gedung belum punya ruangan.' }}" data-confirm-ok="Hapus gedung">@csrf @method('DELETE')<button class="text-bad text-[13px] font-semibold">Hapus</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="p-6 text-center text-muted">Belum ada gedung.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
