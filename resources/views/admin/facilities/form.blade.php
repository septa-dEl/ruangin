@extends('layouts.app')
@section('title', ($facility->exists ? 'Ubah' : 'Tambah') . ' Fasilitas - Ruangin')
@section('content')
@php $field = 'h-11 px-3.5 rounded-lg border border-line bg-white text-sm focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink w-full font-normal'; @endphp
<div class="mb-6">
    <h1 class="text-[26px] font-bold leading-tight">{{ $facility->exists ? 'Ubah fasilitas' : 'Tambah fasilitas' }}</h1>
    @if($facility->exists)<p class="text-[15px] text-muted mt-1">Dipakai {{ $facility->rooms_count }} ruangan. Perubahan nama berlaku di semua ruangan itu.</p>@endif
</div>
<form method="POST" action="{{ $facility->exists ? route('admin.facilities.update', $facility) : route('admin.facilities.store') }}" class="max-w-xl bg-white rounded-xl border border-line p-6 flex flex-col gap-5">
    @csrf @if($facility->exists) @method('PUT') @endif
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Nama fasilitas
        <input name="name" value="{{ old('name', $facility->name) }}" required maxlength="50" placeholder="Smart TV" autocomplete="off" class="{{ $field }}"></label>
    <div class="flex gap-3">
        <button class="rounded-lg bg-brand text-black text-sm font-semibold px-5 py-2.5 hover:opacity-90">Simpan</button>
        <a href="{{ route('admin.facilities.index') }}" class="rounded-lg border border-line bg-white text-sm font-semibold px-5 py-2.5">Batal</a>
    </div>
</form>
@endsection
