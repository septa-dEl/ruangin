@extends('layouts.app')
@section('title', ($schedule->exists ? 'Ubah' : 'Tambah') . ' Jadwal - Ruangin')
@section('content')
@php $field = 'h-11 px-3.5 rounded-lg border border-line bg-white text-sm focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink w-full font-normal'; @endphp
<div class="mb-6"><h1 class="text-[26px] font-bold leading-tight">{{ $schedule->exists ? 'Ubah jadwal kuliah' : 'Tambah jadwal kuliah' }}</h1></div>
<form method="POST" action="{{ $schedule->exists ? route('admin.schedules.update', $schedule) : route('admin.schedules.store') }}" class="max-w-2xl bg-white rounded-xl border border-line p-6 grid sm:grid-cols-2 gap-5">
    @csrf @if($schedule->exists) @method('PUT') @endif
    <label class="flex flex-col gap-1.5 text-[13px] font-medium sm:col-span-2">Mata kuliah
        <input name="course_name" value="{{ old('course_name', $schedule->course_name) }}" required maxlength="150" class="{{ $field }}"></label>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Kelas
        <input name="class_name" value="{{ old('class_name', $schedule->class_name) }}" required maxlength="50" placeholder="TI-3A" class="{{ $field }}"></label>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Dosen
        <input name="lecturer" value="{{ old('lecturer', $schedule->lecturer) }}" required maxlength="150" class="{{ $field }}"></label>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Ruangan
        <select name="room_id" required class="{{ $field }}">@foreach($rooms as $r)<option value="{{ $r->id }}" @selected(old('room_id', $schedule->room_id) == $r->id)>{{ $r->name }}{{ $r->building ? ' · ' . $r->building->name : '' }}</option>@endforeach</select></label>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Hari
        <select name="day_of_week" required class="{{ $field }}">@foreach($days as $n => $d)<option value="{{ $n }}" @selected(old('day_of_week', $schedule->day_of_week) == $n)>{{ $d }}</option>@endforeach</select></label>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Sesi awal
        <select name="start_slot_id" required class="{{ $field }}">@foreach($slots as $t)<option value="{{ $t->id }}" @selected(old('start_slot_id', $schedule->start_slot_id) == $t->id)>{{ $t->code }} · {{ substr($t->start_time, 0, 5) }}-{{ substr($t->end_time, 0, 5) }}</option>@endforeach</select></label>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Sesi akhir
        <select name="end_slot_id" required class="{{ $field }}">@foreach($slots as $t)<option value="{{ $t->id }}" @selected(old('end_slot_id', $schedule->end_slot_id) == $t->id)>{{ $t->code }} · {{ substr($t->start_time, 0, 5) }}-{{ substr($t->end_time, 0, 5) }}</option>@endforeach</select></label>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium sm:col-span-2">Semester
        <input name="semester" value="{{ old('semester', $schedule->semester) }}" required maxlength="50" placeholder="2026/2027 Gasal" class="{{ $field }}"></label>
    <div class="flex gap-3 sm:col-span-2">
        <button class="rounded-lg bg-brand text-black text-sm font-semibold px-5 py-2.5 hover:opacity-90">Simpan</button>
        <a href="{{ route('admin.schedules.index') }}" class="rounded-lg border border-line bg-white text-sm font-semibold px-5 py-2.5">Batal</a>
    </div>
</form>
@endsection
