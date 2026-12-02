@extends('layouts.guest')
@section('title', 'Daftar - Ruangin')
@section('content')
@php $field = 'h-11 px-3.5 rounded-lg border border-line text-sm font-normal bg-white placeholder:text-muted focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink'; @endphp
<h1 class="text-[28px] font-bold">Buat akun Ruangin</h1>
<p class="text-sm text-muted">Daftar dengan data kampus. Akun admin dibuat oleh staf sarpras.</p>
<form method="POST" action="{{ route('register') }}" autocomplete="off" class="flex flex-col gap-5">@csrf
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Nama lengkap
        <input name="name" value="{{ old('name') }}" required autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="{{ $field }}"></label>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Email kampus
        <input name="email" type="email" value="{{ old('email') }}" required autocomplete="off" autocapitalize="off" spellcheck="false" readonly onfocus="this.removeAttribute('readonly')" placeholder="nama@student.upstegal.ac.id" class="{{ $field }}"></label>
    <div class="grid grid-cols-2 gap-4">
        <label class="flex flex-col gap-1.5 text-[13px] font-medium">Peran
            <select name="role" class="{{ $field }}">
                <option value="mahasiswa" @selected(old('role') === 'mahasiswa')>Mahasiswa</option>
                <option value="dosen" @selected(old('role') === 'dosen')>Dosen</option>
            </select></label>
        <label class="flex flex-col gap-1.5 text-[13px] font-medium">NIM / NIDN
            <input name="nim_nidn" value="{{ old('nim_nidn') }}" required autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="{{ $field }}"></label>
    </div>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Kata sandi (min. 8 karakter)
        <input name="password" type="password" required autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" placeholder="••••••••" class="{{ $field }}"></label>
    <button class="w-full rounded-lg bg-brand text-black text-sm font-semibold px-4 py-2.5 hover:opacity-90">Daftar</button>
</form>
<p class="text-sm text-center text-muted">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-ink">Masuk</a></p>
@endsection
