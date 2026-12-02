@extends('layouts.app')
@section('title', ($building->exists ? 'Ubah' : 'Tambah') . ' Gedung - Ruangin')
@section('content')
@php $field = 'h-11 px-3.5 rounded-lg border border-line bg-white text-sm focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink w-full font-normal'; @endphp
<div class="mb-6"><h1 class="text-[26px] font-bold leading-tight">{{ $building->exists ? 'Ubah gedung' : 'Tambah gedung' }}</h1></div>
<form method="POST" action="{{ $building->exists ? route('admin.buildings.update', $building) : route('admin.buildings.store') }}" class="max-w-xl bg-white rounded-xl border border-line p-6 flex flex-col gap-5">
    @csrf @if($building->exists) @method('PUT') @endif
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Nama gedung
        <input name="name" value="{{ old('name', $building->name) }}" required maxlength="100" placeholder="Gedung A" autocomplete="off" class="{{ $field }}"></label>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Lokasi (opsional)
        <input name="location" value="{{ old('location', $building->location) }}" maxlength="150" placeholder="Kampus 1, dekat gerbang utama" autocomplete="off" class="{{ $field }}"></label>
    <div class="flex gap-3">
        <button class="rounded-lg bg-brand text-black text-sm font-semibold px-5 py-2.5 hover:opacity-90">Simpan</button>
        <a href="{{ route('admin.buildings.index') }}" class="rounded-lg border border-line bg-white text-sm font-semibold px-5 py-2.5">Batal</a>
    </div>
</form>
@endsection
