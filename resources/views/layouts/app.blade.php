<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials-head')
    <title>@yield('title', 'Ruangin')</title>
</head>
<body class="bg-page text-ink font-sans min-h-screen">
<a href="#konten" class="skip-link">Lewati ke konten</a>
<div class="flex h-1 w-full"><span class="w-[20%] bg-ai"></span><span class="w-[10%] bg-brand"></span><span class="flex-1 bg-[#00c9a7]"></span></div>
<header class="md:hidden sticky top-0 z-30 bg-white border-b border-line">
    <details class="group">
        <summary class="flex items-center justify-between px-4 h-14 cursor-pointer list-none">
            <span class="flex items-center gap-2.5"><span class="size-7 rounded-lg bg-brand"></span><span class="font-display font-semibold text-[20px]">Ruangin</span></span>
            <span class="font-mono text-xs text-muted group-open:hidden">// MENU</span><span class="font-mono text-xs text-ink hidden group-open:inline">// TUTUP</span>
        </summary>
        <nav class="px-4 pb-4 flex flex-col gap-1.5 ef-pop" aria-label="Menu utama">
            @include('layouts.nav-links')
            @auth
            <form method="POST" action="{{ route('logout') }}" class="mt-2 flex items-center justify-between text-sm">@csrf
                <a href="{{ route('profile.show') }}" class="font-semibold hover:underline">{{ auth()->user()->name }}</a>
                <button class="font-medium hover:underline">Keluar</button>
            </form>
            @endauth
        </nav>
    </details>
</header>
<div class="flex min-h-[calc(100vh-4px)]">
    <aside aria-label="Navigasi" class="w-60 shrink-0 bg-white border-r border-line p-5 hidden md:flex flex-col gap-1.5 sticky top-0 self-start h-screen overflow-y-auto">
        <div class="flex items-center gap-2.5 py-1">
            <div class="size-8 rounded-lg bg-brand"></div>
            <span class="font-display font-semibold text-[22px]">Ruangin</span>
        </div>
        <div class="h-4"></div>
        <nav class="flex flex-col gap-1.5" aria-label="Menu utama">@include('layouts.nav-links')</nav>
        <div class="flex-1"></div>
        @auth
            <form method="POST" action="{{ route('logout') }}" class="flex items-center gap-2.5">@csrf
                <div class="size-9 rounded-full bg-brand-soft text-black grid place-items-center text-sm font-semibold">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="min-w-0">
                    <a href="{{ route('profile.show') }}" class="block text-[13px] font-semibold truncate hover:underline">{{ auth()->user()->name }}</a>
                    <div class="text-xs text-muted">{{ ucfirst(auth()->user()->role) }} · <button class="text-ink font-medium hover:underline">Keluar</button></div>
                </div>
            </form>
        @endauth
    </aside>
    <div class="flex-1 min-w-0 flex flex-col">
    <main id="konten" tabindex="-1" class="flex-1 p-4 md:p-8 focus:outline-none">
        @if(session('status'))<div role="status" class="mb-4 rounded-lg bg-ok-soft text-ok px-4 py-2 text-sm">{{ session('status') }}</div>@endif
        @if($errors->any())
            <div role="alert" class="mb-4 rounded-lg bg-bad-soft text-bad px-4 py-2 text-sm">
                <ul class="list-disc pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
    <footer class="no-print border-t border-line bg-white px-4 md:px-8 py-5 text-xs text-muted">
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
            <div><span class="font-display font-bold text-[15px] text-ink">Ruangin</span> <span class="font-mono">// PEMESANAN RUANGAN KAMPUS</span></div>
            <div>Proyek UTS Pemrograman Framework · S1 Informatika · Universitas Pancasakti Tegal</div>
            <div class="font-mono">&copy; {{ now()->year }} Ruangin</div>
        </div>
    </footer>
    </div>
</div>
    @include('partials.confirm-dialog')
</body>
</html>
