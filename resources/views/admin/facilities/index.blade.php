@extends('layouts.app')
@section('title', 'Kelola Fasilitas - Ruangin')
@section('content')
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <p class="ef-label text-muted">// Kelola Fasilitas</p>
        <h1 class="text-[26px] font-bold leading-tight">Kelola Fasilitas</h1>
        <p class="text-[15px] text-muted mt-1">Daftar fasilitas yang bisa dipasang ke ruangan dan dipakai sebagai filter pencarian</p>
    </div>
    <a href="{{ route('admin.facilities.create') }}" class="shrink-0 rounded-lg bg-brand text-black text-sm font-semibold px-4 py-2.5 hover:opacity-90">+ Tambah fasilitas</a>
</div>
<div class="bg-white rounded-xl border border-line overflow-x-auto corner-cut">
    <table class="w-full text-sm">
        <thead class="bg-field text-left text-[13px] font-medium text-muted">
            <tr><th class="p-4">Nama</th><th class="p-4">Dipakai</th><th class="p-4">Aksi</th></tr>
        </thead>
        <tbody>
        @forelse($facilities as $f)
            <tr class="border-t border-line">
                <td class="p-4 font-semibold">{{ $f->name }}</td>
                <td class="p-4 text-muted">{{ $f->rooms_count }} ruangan</td>
                <td class="p-4 whitespace-nowrap">
                    <a class="text-ink text-[13px] font-semibold" href="{{ route('admin.facilities.edit', $f) }}">Ubah</a>
                    <form method="POST" action="{{ route('admin.facilities.destroy', $f) }}" class="inline ml-3"
                          data-confirm-title="Hapus fasilitas {{ $f->name }}?" data-confirm-text="{{ $f->rooms_count ? 'Fasilitas ini akan dilepas dari ' . $f->rooms_count . ' ruangan.' : 'Fasilitas belum dipakai ruangan mana pun.' }}" data-confirm-ok="Hapus fasilitas">@csrf @method('DELETE')<button class="text-bad text-[13px] font-semibold">Hapus</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="3" class="p-6 text-center text-muted">Belum ada fasilitas.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
