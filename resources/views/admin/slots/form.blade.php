@extends('layouts.app')
@section('title', ($slot->exists ? 'Ubah' : 'Tambah') . ' Sesi - Ruangin')
@section('content')
@php $field = 'h-11 px-3.5 rounded-lg border border-line bg-white text-sm focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink w-full font-normal disabled:bg-field disabled:text-muted'; $lock = $used ? 'disabled' : ''; @endphp
<div class="mb-6">
    <h1 class="text-[26px] font-bold leading-tight">{{ $slot->exists ? 'Ubah sesi' : 'Tambah sesi' }}</h1>
    @if($used)<p class="text-[15px] text-muted mt-1">Sesi ini sudah dipakai, jadi hanya label yang bisa diubah.</p>@endif
</div>
<form method="POST" action="{{ $slot->exists ? route('admin.slots.update', $slot) : route('admin.slots.store') }}" class="max-w-xl bg-white rounded-xl border border-line p-6 flex flex-col gap-5">
    @csrf @if($slot->exists) @method('PUT') @endif
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Kode (huruf/angka, maks. 5)
        <input name="code" value="{{ old('code', $slot->code) }}" {{ $lock }} required maxlength="5" placeholder="S1" autocomplete="off" class="{{ $field }}"></label>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Label
        <input name="label" value="{{ old('label', $slot->label) }}" required maxlength="50" placeholder="Sesi 1" autocomplete="off" class="{{ $field }}"></label>
    <div class="grid grid-cols-2 gap-4">
        <label class="flex flex-col gap-1.5 text-[13px] font-medium">Mulai
            <input type="time" name="start_time" value="{{ old('start_time', $slot->start_time ? substr($slot->start_time, 0, 5) : '') }}" {{ $lock }} required class="{{ $field }}"></label>
        <label class="flex flex-col gap-1.5 text-[13px] font-medium">Selesai
            <input type="time" name="end_time" value="{{ old('end_time', $slot->end_time ? substr($slot->end_time, 0, 5) : '') }}" {{ $lock }} required class="{{ $field }}"></label>
    </div>
    <div class="flex gap-3">
        <button class="rounded-lg bg-brand text-black text-sm font-semibold px-5 py-2.5 hover:opacity-90">Simpan</button>
        <a href="{{ route('admin.slots.index') }}" class="rounded-lg border border-line bg-white text-sm font-semibold px-5 py-2.5">Batal</a>
    </div>
</form>
@endsection
