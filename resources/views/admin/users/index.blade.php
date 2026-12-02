@extends('layouts.app')
@section('title', 'Kelola Pengguna - Ruangin')
@section('content')
@php $badge = ['admin' => 'bg-brand text-black', 'dosen' => 'bg-ai-soft text-ai', 'mahasiswa' => 'bg-chip text-muted']; @endphp
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <p class="ef-label text-muted">// Kelola Pengguna</p>
        <h1 class="text-[26px] font-bold leading-tight">Kelola Pengguna</h1>
        <p class="text-[15px] text-muted mt-1">Akun dibuat admin. Tidak ada pendaftaran mandiri.</p>
    </div>
    <a href="{{ route('admin.users.create') }}" class="shrink-0 rounded-lg bg-brand text-black text-sm font-semibold px-4 py-2.5 hover:opacity-90">+ Tambah akun</a>
</div>
<div class="flex flex-wrap gap-2 mb-4 text-[13px] font-semibold">
    <a href="{{ route('admin.users.index') }}" class="rounded-lg px-3 py-1.5 {{ $role ? 'bg-white border border-line' : 'bg-brand text-black' }}">Semua</a>
    @foreach($roles as $r)
        <a href="{{ route('admin.users.index', ['role' => $r]) }}" class="rounded-lg px-3 py-1.5 {{ $role === $r ? 'bg-brand text-black' : 'bg-white border border-line' }}">{{ ucfirst($r) }}</a>
    @endforeach
</div>
<div class="bg-white rounded-xl border border-line overflow-x-auto corner-cut">
    <table class="w-full text-sm">
        <thead class="bg-field text-left text-[13px] font-medium text-muted">
            <tr><th class="p-4">Nama</th><th class="p-4">Email</th><th class="p-4">NIM / NIDN</th><th class="p-4">Peran</th><th class="p-4">Aksi</th></tr>
        </thead>
        <tbody>
        @forelse($users as $u)
            <tr class="border-t border-line">
                <td class="p-4 font-semibold">{{ $u->name }}</td>
                <td class="p-4">{{ $u->email }}</td>
                <td class="p-4 font-mono text-[13px]">{{ $u->nim_nidn }}</td>
                <td class="p-4"><span class="rounded-full text-xs font-semibold px-2.5 py-1 {{ $badge[$u->role] ?? 'bg-chip text-muted' }}">{{ ucfirst($u->role) }}</span></td>
                <td class="p-4 whitespace-nowrap">
                    <a class="text-ink text-[13px] font-semibold" href="{{ route('admin.users.edit', $u) }}">Ubah</a>
                    @unless($u->is(auth()->user()))
                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline ml-3" data-confirm-title="Hapus akun ini?" data-confirm-text="Pengguna tidak bisa masuk lagi. Tindakan ini tidak bisa dibatalkan." data-confirm-ok="Hapus akun">@csrf @method('DELETE')<button class="text-bad text-[13px] font-semibold">Hapus</button></form>
                    @endunless
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-6 text-center text-muted">Belum ada akun.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if($users->hasPages())<div class="mt-4">{{ $users->links() }}</div>@endif
@endsection
