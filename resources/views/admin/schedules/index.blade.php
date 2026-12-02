@extends('layouts.app')
@section('title', 'Kelola Jadwal Kuliah - Ruangin')
@section('content')
@php $field = 'h-10 px-3 rounded-lg border border-line bg-white text-sm focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink font-normal'; @endphp
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <p class="ef-label text-muted">// Kelola Jadwal Kuliah</p>
        <h1 class="text-[26px] font-bold leading-tight">Jadwal Kuliah</h1>
        <p class="text-[15px] text-muted mt-1">Jadwal tetap yang memblokir ruangan. Untuk banyak data sekaligus, pakai <a class="underline" href="{{ route('admin.schedules.import') }}">Impor Jadwal</a>.</p>
    </div>
    <a href="{{ route('admin.schedules.create') }}" class="shrink-0 rounded-lg bg-brand text-black text-sm font-semibold px-4 py-2.5 hover:opacity-90">+ Tambah jadwal</a>
</div>
<form method="GET" class="flex flex-wrap gap-2 mb-4">
    <input name="q" value="{{ $filters['q'] }}" placeholder="Cari mata kuliah / dosen / kelas" class="{{ $field }} w-64">
    <select name="room" class="{{ $field }}"><option value="">Semua ruangan</option>@foreach($rooms as $r)<option value="{{ $r->id }}" @selected($filters['room'] == $r->id)>{{ $r->name }}</option>@endforeach</select>
    <select name="day" class="{{ $field }}"><option value="">Semua hari</option>@foreach($days as $n => $d)<option value="{{ $n }}" @selected($filters['day'] == $n)>{{ $d }}</option>@endforeach</select>
    <select name="semester" class="{{ $field }}"><option value="">Semua semester</option>@foreach($semesters as $s)<option value="{{ $s }}" @selected($filters['semester'] === $s)>{{ $s }}</option>@endforeach</select>
    <button class="h-10 rounded-lg border border-line bg-white text-sm font-semibold px-4">Terapkan</button>
</form>
<div class="bg-white rounded-xl border border-line overflow-x-auto corner-cut">
    <table class="w-full text-sm">
        <thead class="bg-field text-left text-[13px] font-medium text-muted">
            <tr><th class="p-4">Mata kuliah</th><th class="p-4">Dosen</th><th class="p-4">Ruangan</th><th class="p-4">Hari & jam</th><th class="p-4">Semester</th><th class="p-4">Aksi</th></tr>
        </thead>
        <tbody>
        @forelse($schedules as $s)
            <tr class="border-t border-line">
                <td class="p-4"><span class="font-semibold">{{ $s->course_name }}</span><span class="text-muted"> · {{ $s->class_name }}</span></td>
                <td class="p-4">{{ $s->lecturer }}</td>
                <td class="p-4">{{ $s->room?->name }}</td>
                <td class="p-4 whitespace-nowrap tabular-nums">{{ $days[$s->day_of_week] ?? '-' }}, {{ substr($s->startSlot->start_time, 0, 5) }}-{{ substr($s->endSlot->end_time, 0, 5) }}</td>
                <td class="p-4 text-muted">{{ $s->semester }}</td>
                <td class="p-4 whitespace-nowrap">
                    <a class="text-ink text-[13px] font-semibold" href="{{ route('admin.schedules.edit', $s) }}">Ubah</a>
                    <form method="POST" action="{{ route('admin.schedules.destroy', $s) }}" class="inline ml-3"
                          data-confirm-title="Hapus jadwal {{ $s->course_name }}?" data-confirm-text="Ruangan akan kosong lagi pada jam itu. Pembatalan per tanggal ikut terhapus." data-confirm-ok="Hapus jadwal">@csrf @method('DELETE')<button class="text-bad text-[13px] font-semibold">Hapus</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-6 text-center text-muted">Tidak ada jadwal yang cocok.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $schedules->links() }}</div>
@endsection
