<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials-head')
    <title>@yield('title', 'Ruangin')</title>
</head>
<body class="font-sans text-ink bg-white">
<a href="#konten" class="skip-link">Lewati ke konten</a>
<div class="flex h-1 w-full"><span class="w-[20%] bg-ai"></span><span class="w-[10%] bg-brand"></span><span class="flex-1 bg-[#00c9a7]"></span></div>
<div class="min-h-screen flex">
    <section class="hidden lg:flex w-[720px] shrink-0 bg-deep text-white flex-col justify-center gap-5 p-16" style="background-image: repeating-linear-gradient(135deg, rgba(255,255,255,.04) 0 1px, transparent 1px 9px);">
        <div class="flex items-center gap-3">
            <div class="size-9 rounded-lg bg-black"></div>
            <span class="font-display font-semibold text-2xl">Ruangin</span>
        </div>
        <div class="h-10"></div>
        <h2 class="font-display uppercase text-[40px] leading-[1.35] font-bold">Cari dan pesan ruangan kampus tanpa bentrok.</h2>
        <p class="text-[#d4d4d4]">Portal pemesanan ruangan dengan AI Smart Scheduler yang menyarankan ruangan dan waktu terbaik.</p>
        <ul class="flex flex-col gap-3 text-[15px] font-medium">
            @foreach(['Lihat ruangan kosong secara langsung', 'Deteksi bentrok jadwal otomatis', 'Saran ruangan dan waktu alternatif dari AI'] as $point)
                <li class="flex items-center gap-2.5"><span class="size-2 bg-white"></span>{{ $point }}</li>
            @endforeach
        </ul>
    </section>
    <section class="flex-1 flex flex-col p-8 lg:p-16">
        <div class="lg:hidden flex items-center gap-2.5 mb-8">
            <div class="size-8 rounded-lg bg-brand"></div>
            <span class="font-display font-semibold text-[22px]">Ruangin</span>
        </div>
        <main id="konten" class="flex-1 grid place-items-center">
        <div class="w-full max-w-[400px] flex flex-col gap-5">
            @if(session('status'))<div role="status" class="rounded-lg bg-ok-soft text-ok px-4 py-2 text-sm">{{ session('status') }}</div>@endif
            @if($errors->any())
                <div role="alert" class="rounded-lg bg-bad-soft text-bad px-4 py-2 text-sm">
                    <ul class="list-disc pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </div>
        </main>
        <p class="font-mono text-[11px] text-muted text-center mt-8">// RUANGIN · UTS PEMROGRAMAN FRAMEWORK · UNIVERSITAS PANCASAKTI TEGAL</p>
    </section>
</div>
</body>
</html>
