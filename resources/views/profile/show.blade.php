@extends('layouts.app')
@section('title', 'Profil - Ruangin')
@section('content')
<div class="mb-6">
    <p class="ef-label text-muted">// Profil</p>
    <h1 class="text-[26px] font-bold leading-tight mt-1">Profil Saya</h1>
    <p class="text-[15px] text-muted mt-1">Kelola data diri dan keamanan akun</p>
</div>
<div class="grid lg:grid-cols-[360px_1fr] gap-6 items-start">
    <div class="flex flex-col gap-4">
        <div class="bg-white border border-line rounded-xl p-6 flex flex-col gap-4 relative corner-cut">
            <span aria-hidden="true" class="absolute top-0 left-0 w-3.5 h-0.5 bg-ink"></span><span aria-hidden="true" class="absolute top-0 left-0 w-0.5 h-3.5 bg-ink"></span><span aria-hidden="true" class="absolute bottom-0 right-0 w-3.5 h-0.5 bg-ink"></span><span aria-hidden="true" class="absolute bottom-0 right-0 w-0.5 h-3.5 bg-ink"></span>
            <div class="size-24 bg-brand text-black grid place-items-center font-display text-[56px] font-bold">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
            <div>
                <div class="font-display text-[28px] font-bold leading-tight uppercase">{{ $user->name }}</div>
                <div class="text-sm text-muted">{{ $user->email }}</div>
            </div>
            <dl class="grid grid-cols-2 gap-3 text-[13px]">
                <div><dt class="ef-label text-muted">// Peran</dt><dd><span class="ef-label bg-ai text-white px-2 py-1 rounded-lg inline-block mt-0.5">// {{ $user->role }}</span></dd></div>
                <div><dt class="ef-label text-muted">// {{ $user->role === 'mahasiswa' ? 'NIM' : 'NIDN / ID' }}</dt><dd class="font-semibold">{{ $user->nim_nidn ?: '-' }}</dd></div>
            </dl>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="w-full rounded-full border border-line bg-white text-sm font-semibold px-4 py-3 hover:bg-chip">Keluar dari akun</button>
            </form>
        </div>
    </div>
    <div class="flex flex-col gap-6">
        <div class="grid sm:grid-cols-{{ count($stats) }} gap-4">
            @foreach($stats as [$label, $value])
                <div class="corner-cut bg-deep border-l-4 border-brand text-white p-5">
                    <div class="text-[15px]">{{ $label }}</div>
                    <div class="font-display text-[40px] font-bold leading-tight text-brand tnum">{{ $value }}</div>
                </div>
            @endforeach
        </div>
@php
    $field = 'h-11 px-3.5 rounded-lg border border-line bg-white text-[15px] font-normal focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink w-full';
    $lbl = 'flex flex-col gap-1.5 text-[14px] font-medium';
    $brackets = '<span aria-hidden="true" class="absolute top-0 left-0 w-3.5 h-0.5 bg-ink"></span><span aria-hidden="true" class="absolute top-0 left-0 w-0.5 h-3.5 bg-ink"></span><span aria-hidden="true" class="absolute bottom-0 right-0 w-3.5 h-0.5 bg-ink"></span><span aria-hidden="true" class="absolute bottom-0 right-0 w-0.5 h-3.5 bg-ink"></span>';
    $pw = $errors->getBag('password');
@endphp
        <form method="POST" action="{{ route('profile.update') }}" class="relative corner-cut bg-white border border-line rounded-xl p-6 flex flex-col gap-4">@csrf @method('PATCH')
            {!! $brackets !!}
            <div><h2 class="font-display font-semibold text-[22px]">Data diri</h2><div class="mt-2 h-0.5 w-10 bg-ai"></div></div>
            <div class="grid sm:grid-cols-2 gap-4">
                <label class="{{ $lbl }}">Nama lengkap<input name="name" value="{{ old('name', $user->name) }}" required maxlength="100" autocomplete="name" class="{{ $field }}"></label>
                <label class="{{ $lbl }}">Email<input name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email" class="{{ $field }}"></label>
                <label class="{{ $lbl }}">ID Pengguna<input value="{{ $user->nim_nidn ?: '-' }}" disabled aria-describedby="id-note" class="{{ $field }} bg-field text-muted"><span id="id-note" class="text-xs font-normal text-muted">Diubah oleh admin kampus.</span></label>
                <label class="{{ $lbl }}">Nomor HP<input name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="20" inputmode="tel" autocomplete="tel" placeholder="0812-0000-0000" class="{{ $field }}"></label>
            </div>
            <div class="flex items-center gap-3">
                <button class="rounded-lg bg-brand text-black text-[15px] font-semibold px-5 py-3 hover:bg-brand-soft">Simpan perubahan <span class="arrow-shift inline-block">→</span></button>
                <a href="{{ route('profile.show') }}" class="rounded-full border border-line bg-white text-[15px] font-semibold px-5 py-3 hover:bg-chip">Batal</a>
            </div>
        </form>
        <form method="POST" action="{{ route('profile.password') }}" class="relative corner-cut bg-white border border-line rounded-xl p-6 flex flex-col gap-4">@csrf @method('PUT')
            {!! $brackets !!}
            <div><h2 class="font-display font-semibold text-[22px]">Ubah kata sandi</h2><div class="mt-2 h-0.5 w-10 bg-ai"></div></div>
            @if($pw->any())<div role="alert" class="rounded-lg bg-bad-soft text-bad text-sm px-4 py-2"><ul class="list-disc pl-4">@foreach($pw->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
            <div class="grid sm:grid-cols-2 gap-4">
                <label class="{{ $lbl }}">Kata sandi baru<input name="password" type="password" required minlength="8" autocomplete="new-password" class="{{ $field }}"><span class="text-xs font-normal text-muted">Minimal 8 karakter, memuat huruf dan angka.</span></label>
                <label class="{{ $lbl }}">Ulangi kata sandi baru<input name="password_confirmation" type="password" required autocomplete="new-password" class="{{ $field }}"></label>
            </div>
            <div><button class="rounded-full border border-line bg-white text-[15px] font-semibold px-5 py-3 hover:bg-chip">Perbarui kata sandi</button></div>
        </form>
        <div class="bg-white border border-line rounded-xl p-6">
            <span class="ef-label text-muted">// KEWENANGAN {{ strtoupper($user->role) }}</span>
            <ul class="mt-3 flex flex-col gap-2.5">
                @foreach($abilities as $a)
                    <li class="flex items-start gap-2.5 text-[15px]"><x-icon name="check" class="size-4 mt-1 shrink-0 text-ok" /><span>{{ $a }}</span></li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection
