@extends('layouts.guest')
@section('title', 'Masuk - Ruangin')
@section('content')
<h1 class="text-[28px] font-bold">Masuk ke Ruangin</h1>
<p class="text-sm text-muted">Gunakan akun kampus untuk memesan ruangan.</p>
<form method="POST" action="{{ route('login') }}" autocomplete="off" class="flex flex-col gap-5">@csrf
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Email kampus
        <input name="email" type="email" value="{{ old('email') }}" required autocomplete="off" autocapitalize="off" spellcheck="false" readonly onfocus="this.removeAttribute('readonly')" placeholder="nama@student.upstegal.ac.id"
               class="h-11 px-3.5 rounded-lg border border-line text-sm font-normal placeholder:text-muted focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink">
    </label>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Kata sandi
        <input name="password" type="password" required autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" placeholder="••••••••"
               class="h-11 px-3.5 rounded-lg border border-line text-sm font-normal placeholder:text-muted focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink">
    </label>
    <label class="flex items-center gap-2.5 text-sm font-medium cursor-pointer select-none">
        <input type="checkbox" name="remember" value="1" class="size-4 accent-black" @checked(old('remember'))>
        Ingat saya di perangkat ini
    </label>
    <button class="w-full rounded-lg bg-brand text-black text-sm font-semibold px-4 py-2.5 hover:bg-brand-soft">Masuk <span class="arrow-shift inline-block">→</span></button>
</form>
<p class="text-sm text-center text-muted">Belum punya akun? Hubungi admin kampus untuk dibuatkan akun.</p>
@endsection
