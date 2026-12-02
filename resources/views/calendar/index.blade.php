@extends('layouts.app')
@section('title', 'Kalender Ketersediaan - Ruangin')
@section('content')
@php
    $style = [
        'kuliah' => 'bg-chip text-muted',
        'approved' => 'bg-brand-soft text-ink',
        'pending' => 'bg-warn-soft text-warn',
        'conflict' => 'bg-bad-soft text-bad',
    ];
    $legend = ['kuliah' => 'Kuliah tetap', 'approved' => 'Disetujui', 'pending' => 'Menunggu', 'conflict' => 'Bentrok'];
    $swatch = ['kuliah' => 'bg-chip', 'approved' => 'bg-brand-soft', 'pending' => 'bg-warn-soft', 'conflict' => 'bg-bad-soft'];
@endphp
<div class="mb-6">
    <p class="ef-label text-muted">// Kalender Ketersediaan</p>
    <h1 class="text-[26px] font-bold leading-tight">Kalender Ketersediaan</h1>
    <p class="text-[15px] text-muted mt-1">Lihat pemakaian semua ruangan dalam satu hari</p>
</div>

<div class="flex flex-wrap items-center gap-3 mb-4">
    <a href="{{ route('calendar.index', ['date' => $prev]) }}" class="size-10 grid place-items-center rounded-full border border-line bg-white font-semibold" aria-label="Hari sebelumnya">‹</a>
    <a href="{{ route('calendar.index', ['date' => $next]) }}" class="size-10 grid place-items-center rounded-full border border-line bg-white font-semibold" aria-label="Hari berikutnya">›</a>
    <form method="GET" class="m-0"><input type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()" class="h-10 px-3 rounded-lg border border-line bg-white text-sm font-semibold"></form>
    <span class="text-base font-semibold">{{ $date->locale('id')->translatedFormat('l, j M Y') }}</span>
    <a href="{{ route('calendar.index', ['date' => $today]) }}" class="h-10 px-3.5 grid place-items-center rounded-full border border-line bg-white text-sm font-semibold">Hari ini</a>
    <div class="ml-auto flex flex-wrap items-center gap-4 text-xs text-muted">
        @foreach($legend as $k => $l)<span class="flex items-center gap-1.5"><i class="size-3 rounded {{ $swatch[$k] }} border border-line"></i>{{ $l }}</span>@endforeach
        <a href="{{ route('bookings.create', ['date' => $date->toDateString()]) }}" class="rounded-lg bg-brand text-black text-sm font-semibold px-4 py-2.5">Ajukan pemesanan <span class="arrow-shift inline-block">→</span></a>
    </div>
</div>

<div class="corner-cut bg-white rounded-xl border border-line overflow-auto max-h-[calc(100vh-230px)] min-h-[320px]">
    <div class="flex min-w-max">
        <div class="w-16 shrink-0 border-r border-line sticky left-0 z-20 bg-white">
            <div class="h-14 border-b border-line bg-field sticky top-0 z-30"></div>
            <div class="relative" style="height: {{ $height }}px">
                @foreach($hours as $i => $h)<span class="absolute right-2 -translate-y-1/2 text-xs text-muted" style="top: {{ $i * $px }}px; {{ $i === 0 ? 'transform:none' : '' }}">{{ sprintf('%02d:00', $h) }}</span>@endforeach
                @if($nowTop !== null)<span class="absolute right-1 -translate-y-1/2 bg-bad text-white font-mono text-[10px] px-1" style="top: {{ $nowTop }}px">{{ $nowLabel }}</span>@endif
            </div>
        </div>
        @foreach($rooms as $room)
            <div class="w-[220px] shrink-0 border-r border-line last:border-r-0">
                <div class="h-14 px-3 py-2 border-b border-line bg-field sticky top-0 z-10"><div class="text-[13px] font-semibold">{{ $room->name }}</div><div class="text-xs text-muted">{{ $room->building->name }}</div></div>
                <div class="relative" style="height: {{ $height }}px; background-image: linear-gradient(to bottom, #dadada 1px, transparent 1px); background-size: 100% {{ $px }}px;">
                    @if($nowTop !== null)<div class="absolute inset-x-0 z-10 border-t-2 border-bad pointer-events-none" style="top: {{ $nowTop }}px" aria-hidden="true"></div>@endif
                    @foreach($blocks[$room->id] ?? [] as $b)
                        <div class="absolute inset-x-1.5 rounded-lg px-2.5 py-1.5 overflow-hidden text-xs {{ $style[$b['kind']] }}" style="top: {{ $b['top'] }}px; height: {{ $b['height'] }}px">
                            <div class="font-semibold truncate">{{ $b['title'] }}</div>
                            <div class="opacity-80 truncate">{{ $b['label'] }}{{ $b['sub'] ? ' · ' . $b['sub'] : '' }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
