@extends('layouts.app')
@section('title', ($user->exists ? 'Ubah' : 'Tambah') . ' Akun - Ruangin')
@section('content')
@php
    $field = 'h-11 px-3.5 rounded-lg border border-line bg-white text-sm focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink w-full font-normal';
    $label = 'flex flex-col gap-1.5 text-[13px] font-medium';
    $self = $user->exists && $user->is(auth()->user());
@endphp
<div class="mb-6">
    <h1 class="text-[26px] font-bold leading-tight">{{ $user->exists ? 'Ubah akun' : 'Tambah akun' }}</h1>
    <p class="text-[15px] text-muted mt-1">{{ $user->exists ? 'Kosongkan kata sandi bila tidak ingin mengubahnya' : 'Berikan email dan kata sandi awal kepada pemilik akun' }}</p>
</div>
<form method="POST" autocomplete="off" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="max-w-xl bg-white rounded-xl border border-line p-6 flex flex-col gap-5">
    @csrf @if($user->exists) @method('PUT') @endif
    <label class="{{ $label }}">Nama lengkap
        <input name="name" value="{{ old('name', $user->name) }}" required class="{{ $field }}"></label>
    <label class="{{ $label }}">Email
        <input type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="off" class="{{ $field }}"></label>
    <div class="grid grid-cols-2 gap-4">
        <label class="{{ $label }}">Peran
            <select name="role" class="{{ $field }}" @disabled($self)>
                @foreach($roles as $r)<option value="{{ $r }}" @selected(old('role', $user->role) === $r)>{{ ucfirst($r) }}</option>@endforeach
            </select></label>
        <label class="{{ $label }}">NIM / NIDN
            <input name="nim_nidn" value="{{ old('nim_nidn', $user->nim_nidn) }}" class="{{ $field }}"></label>
    </div>
    @if($self)<input type="hidden" name="role" value="{{ $user->role }}"><p class="text-xs text-muted -mt-3">Peran akunmu sendiri tidak bisa diubah.</p>@endif
    <label class="{{ $label }}">Kata sandi {{ $user->exists ? '(opsional)' : '' }}
        <input type="password" name="password" minlength="8" @required(! $user->exists) autocomplete="new-password" class="{{ $field }}"></label>
    <div class="flex gap-3">
        <button class="rounded-lg bg-brand text-black text-sm font-semibold px-5 py-2.5 hover:opacity-90">Simpan</button>
        <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-line bg-white text-sm font-semibold px-5 py-2.5">Batal</a>
    </div>
</form>
@endsection
