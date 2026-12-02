@extends('layouts.app')
@section('title', 'Kelola Sesi - Ruangin')
@section('content')
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <p class="ef-label text-muted">// Kelola Sesi</p>
        <h1 class="text-[26px] font-bold leading-tight">Kelola Sesi Waktu</h1>
        <p class="text-[15px] text-muted mt-1">Sesi yang sudah dipakai jadwal atau pemesanan hanya bisa diubah labelnya</p>
    </div>
    <a href="{{ route('admin.slots.create') }}" class="shrink-0 rounded-lg bg-brand text-black text-sm font-semibold px-4 py-2.5 hover:opacity-90">+ Tambah sesi</a>
</div>
<div class="bg-white rounded-xl border border-line overflow-x-auto corner-cut">
    <table class="w-full text-sm">
        <thead class="bg-field text-left text-[13px] font-medium text-muted">
            <tr><th class="p-4">Kode</th><th class="p-4">Label</th><th class="p-4">Waktu</th><th class="p-4">Status</th><th class="p-4">Aksi</th></tr>
        </thead>
        <tbody>
        @forelse($slots as $s)
            @php $used = isset($usedIds[$s->id]); @endphp
            <tr class="border-t border-line">
                <td class="p-4 font-semibold">{{ $s->code }}</td>
                <td class="p-4">{{ $s->label }}</td>
                <td class="p-4 tabular-nums">{{ substr($s->start_time, 0, 5) }} - {{ substr($s->end_time, 0, 5) }}</td>
                <td class="p-4 text-muted">{{ $used ? 'Dipakai' : 'Belum dipakai' }}</td>
                <td class="p-4 whitespace-nowrap">
                    <a class="text-ink text-[13px] font-semibold" href="{{ route('admin.slots.edit', $s) }}">Ubah</a>
                    @unless($used)
                    <form method="POST" action="{{ route('admin.slots.destroy', $s) }}" class="inline ml-3"
                          data-confirm-title="Hapus sesi {{ $s->code }}?" data-confirm-text="Sesi belum dipakai jadwal atau pemesanan." data-confirm-ok="Hapus sesi">@csrf @method('DELETE')<button class="text-bad text-[13px] font-semibold">Hapus</button></form>
                    @endunless
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-6 text-center text-muted">Belum ada sesi.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
