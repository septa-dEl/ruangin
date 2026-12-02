@extends('layouts.app')
@section('title', 'Jadwal Mengajar - Ruangin')
@section('content')
@php $hari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu']; @endphp
<div class="mb-6">
    <p class="ef-label text-muted">// Jadwal Mengajar</p>
    <h1 class="text-[26px] font-bold leading-tight">Jadwal Mengajar</h1>
    <p class="text-[15px] text-muted mt-1">Batalkan satu pertemuan bila berhalangan hadir, ruangan otomatis kosong untuk dipesan orang lain</p>
</div>
@if(session('status'))<div class="mb-4 rounded-xl bg-ok-soft text-ok text-sm font-medium p-3">{{ session('status') }}</div>@endif
@if($errors->any())<div class="mb-4 rounded-xl bg-bad-soft text-bad text-sm font-medium p-3">{{ $errors->first() }}</div>@endif

@if($cancelled->isNotEmpty())
    <h2 class="text-base font-semibold mb-3">Pertemuan yang dibatalkan</h2>
    <div class="bg-white rounded-xl border border-line divide-y divide-line mb-8">
        @foreach($cancelled as $e)
            <div class="p-4 flex flex-wrap items-center gap-3 justify-between text-sm">
                <div>
                    <div class="font-semibold">{{ $e->schedule->course_name }} · {{ $e->schedule->class_name }} · {{ $e->schedule->room->name }}</div>
                    <div class="text-xs text-muted">{{ $e->date->locale('id')->translatedFormat('l, j M Y') }}@if($e->reason) · {{ $e->reason }}@endif</div>
                </div>
                <div class="flex items-center gap-4">
                    <a class="text-ink text-[13px] font-semibold" href="{{ route('rooms.index', ['date' => $e->date->toDateString(), 'slot' => $e->schedule->startSlot->code]) }}">Cari ruangan pengganti</a>
                    <form method="POST" action="{{ route('schedules.restore', $e) }}">@csrf @method('DELETE')<button class="text-bad text-[13px] font-semibold">Pulihkan</button></form>
                </div>
            </div>
        @endforeach
    </div>
@endif

<h2 class="text-base font-semibold mb-3">Jadwal kuliah rutin</h2>
<div class="bg-white rounded-xl border border-line overflow-x-auto corner-cut">
    <table class="w-full text-sm">
        <thead class="bg-field text-left text-[13px] font-medium text-muted">
            <tr><th class="p-4">Mata kuliah</th><th class="p-4">Ruangan</th><th class="p-4">Hari & jam</th><th class="p-4">Batalkan pertemuan</th></tr>
        </thead>
        <tbody>
        @forelse($schedules as $s)
            <tr class="border-t border-line align-top">
                <td class="p-4"><div class="font-semibold">{{ $s->course_name }}</div><div class="text-xs text-muted">Kelas {{ $s->class_name }} · {{ $s->lecturer }}</div></td>
                <td class="p-4">{{ $s->room->name }}<div class="text-xs text-muted">{{ $s->room->building->name }}</div></td>
                <td class="p-4">{{ $hari[$s->day_of_week] }}<div class="text-xs text-muted">{{ substr($s->startSlot->start_time, 0, 5) }} - {{ substr($s->endSlot->end_time, 0, 5) }}</div></td>
                <td class="p-4">
                    <form method="POST" action="{{ route('schedules.cancel') }}" class="flex flex-wrap gap-2" data-confirm-title="Batalkan pertemuan ini?" data-confirm-text="Ruangan dilepas untuk tanggal yang dipilih dan mahasiswa bisa melihat pembatalannya." data-confirm-ok="Ya, batalkan">@csrf
                        <input type="hidden" name="schedule_id" value="{{ $s->id }}">
                        <select name="date" class="h-9 px-2.5 rounded-lg border border-line bg-white text-[13px]">
                            @foreach($options[$s->id] as $o)<option value="{{ $o['date'] }}" @disabled($o['cancelled'])>{{ $o['label'] }}{{ $o['cancelled'] ? ' (dibatalkan)' : '' }}</option>@endforeach
                        </select>
                        <input name="reason" maxlength="200" placeholder="Alasan (mis. sakit)" class="h-9 px-2.5 rounded-lg border border-line text-[13px] w-40">
                        <button class="h-9 rounded-lg bg-bad text-white text-[13px] font-semibold px-3">Batalkan</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="p-10 text-center text-muted">Tidak ada jadwal atas namamu. Nama akun harus sama dengan nama dosen di jadwal kuliah.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
