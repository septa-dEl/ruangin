@extends('layouts.app')
@section('title', 'Cari Ruangan - Ruangin')
@section('content')
@php
    $field = 'h-11 px-3.5 rounded-lg border border-line bg-white text-sm focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink';
    $available = $availability === null ? null : $rooms->filter(fn ($r) => $availability[$r->id] ?? false)->count();
@endphp
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <p class="ef-label text-muted">// Cari Ruangan</p>
        <h1 class="text-[26px] font-bold leading-tight uppercase tracking-[.02em] mt-1">Cari Ruangan</h1>
        <p class="text-[15px] text-muted mt-1">Temukan ruangan kosong sesuai kebutuhan kegiatanmu</p>
    </div>
    <span class="shrink-0 rounded-full bg-chip text-muted text-[13px] font-medium px-2.5 py-1">{{ \App\Support\Clock::now()->locale('id')->translatedFormat('l, j M Y') }}</span>
</div>

<form method="GET" class="relative corner-cut bg-white border border-line rounded-xl p-5 mb-6 flex flex-col gap-3.5">
    <span aria-hidden="true" class="absolute top-0 left-0 w-3.5 h-0.5 bg-ink"></span><span aria-hidden="true" class="absolute top-0 left-0 w-0.5 h-3.5 bg-ink"></span>
    <span aria-hidden="true" class="absolute bottom-0 right-0 w-3.5 h-0.5 bg-ink"></span><span aria-hidden="true" class="absolute bottom-0 right-0 w-0.5 h-3.5 bg-ink"></span>
    <div class="flex flex-wrap items-center gap-2.5">
        <span class="rounded-full bg-brand-soft text-ink text-[13px] font-semibold px-2.5 py-1">AI Smart Scheduler</span>
        <span class="text-[15px] text-muted">Tulis kebutuhanmu dengan kalimat biasa, AI yang mengisi filternya.</span>
    </div>
    <div class="flex gap-3">
        <input name="q" value="{{ $q }}" aria-label="Kebutuhan ruangan" placeholder="Ruang untuk 30 orang hari Kamis sore dengan Smart TV"
               class="flex-1 min-w-0 h-12 px-4 rounded-lg border border-line bg-field text-[15px] focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink">
        <button class="shrink-0 rounded-lg bg-brand-soft border-l-[3px] border-ai text-ink text-[15px] font-semibold px-4 hover:bg-brand">Cari dengan AI</button>
    </div>
    @if($parsed)
        <div class="flex flex-wrap items-center gap-2 text-[13px]">
            <span class="font-medium text-muted">AI mengurai ({{ $parsed['source'] === 'llm' ? 'LLM' : 'aturan' }}):</span>
            @if($parsed['capacity'])<span class="rounded-full bg-chip text-muted font-medium px-2.5 py-1">Kapasitas {{ $parsed['capacity'] }} orang atau lebih</span>@endif
            @if($parsed['date'])<span class="rounded-full bg-chip text-muted font-medium px-2.5 py-1">{{ \Carbon\Carbon::parse($parsed['date'])->locale('id')->translatedFormat('l, j M Y') }}</span>@endif
            @if($parsed['slot_codes'])<span class="rounded-full bg-chip text-muted font-medium px-2.5 py-1">{{ implode(', ', $parsed['slot_codes']) }}</span>@endif
            @foreach($parsed['facilities'] as $f)<span class="rounded-full bg-chip text-muted font-medium px-2.5 py-1">{{ strlen($f) <= 2 ? strtoupper($f) : ucwords($f) }}</span>@endforeach
            @if(!$parsed['capacity'] && !$parsed['date'] && !$parsed['slot_codes'] && !$parsed['facilities'])
                <span class="text-muted">belum ada petunjuk yang terbaca, coba sebut jumlah orang, hari, atau fasilitas.</span>
            @endif
        </div>
    @endif
</form>

<form method="GET" class="flex flex-wrap items-end gap-4 mb-6">
    <label class="flex-1 min-w-[150px] flex flex-col gap-1.5 text-[14px] font-medium">Tanggal
        <input type="date" name="date" value="{{ $filters['date'] }}" class="{{ $field }} font-normal"></label>
    <label class="flex-1 min-w-[150px] flex flex-col gap-1.5 text-[14px] font-medium">Sesi kuliah
        <select name="slot" class="{{ $field }} font-normal">
            <option value="">Semua sesi</option>
            @foreach($slots as $s)<option value="{{ $s->code }}" @selected($filters['slot'] === $s->code)>{{ $s->label }} · {{ substr($s->start_time, 0, 5) }}-{{ substr($s->end_time, 0, 5) }}</option>@endforeach
        </select></label>
    <label class="flex-1 min-w-[150px] flex flex-col gap-1.5 text-[14px] font-medium">Kapasitas minimal
        <input type="number" min="1" name="capacity" value="{{ $filters['capacity'] }}" placeholder="orang" class="{{ $field }} font-normal"></label>
    <label class="flex-1 min-w-[150px] flex flex-col gap-1.5 text-[14px] font-medium">Gedung
        <select name="building" class="{{ $field }} font-normal">
            <option value="">Semua gedung</option>
            @foreach($buildings as $b)<option value="{{ $b->id }}" @selected(request('building') == $b->id)>{{ $b->name }}</option>@endforeach
        </select></label>
    <button class="h-11 rounded-full border border-line bg-white text-[15px] font-semibold px-4 hover:bg-chip">Terapkan filter</button>
</form>

<div class="flex items-center justify-between mb-4">
    <h2 class="text-[16px] font-semibold">
        {{ $rooms->count() }} ruangan cocok
        @if($available !== null) · {{ $available }} tersedia pada waktu itu @endif
    </h2>
    <span class="text-[13px] font-medium text-muted">Urutkan: {{ $availability !== null ? 'Tersedia dulu' : 'Nama' }}</span>
</div>

<div class="grid md:grid-cols-2 gap-5">
    @forelse($rooms as $room)
        @php
            $free = $availability === null ? null : ($availability[$room->id] ?? false);
            $code = $room->code ?? \Illuminate\Support\Str::upper(\Illuminate\Support\Str::slug($room->name, ''));
        @endphp
        <article class="corner-cut bg-white border border-line rounded-xl overflow-hidden flex flex-col">
            @if($room->photoUrl())
                <img src="{{ $room->photoUrl() }}" alt="Foto {{ $room->name }}" loading="lazy" class="h-[110px] w-full object-cover">
            @endif
            <div class="relative tex-rings bg-deep p-4 h-[124px] flex flex-col justify-between">
                <div class="flex items-center justify-between gap-2">
                    <span class="ef-label text-brand">// {{ $code }}</span>
                    <span class="flex items-center gap-1.5">
                        @if(isset($scores[$room->id]))<span class="ef-label bg-brand-soft text-ink px-2.5 py-1 rounded-lg" title="Skor kecocokan dengan kebutuhanmu">{{ $scores[$room->id] }}% {{ \App\Support\RoomScorer::label($scores[$room->id]) }}</span>@endif
                        @if($free === true)<span class="ef-label bg-teal text-black px-2.5 py-1 rounded-lg">Tersedia</span>
                        @elseif($free === false)<span class="ef-label bg-bad text-white px-2.5 py-1 rounded-lg">Terpakai</span>@endif
                    </span>
                </div>
                <h3 class="font-display font-bold text-[30px] leading-none uppercase tracking-[.02em] text-white">{{ $room->name }}</h3>
            </div>
            <div class="p-5 flex flex-col gap-3.5 flex-1">
                <div class="flex gap-6">
                    <div><p class="ef-label text-muted">// Lokasi</p><p class="text-base font-semibold">{{ $room->building->name }}</p></div>
                    <div><p class="ef-label text-muted">// Kapasitas</p><p class="text-base font-semibold">Kapasitas {{ $room->capacity }} orang</p></div>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($room->facilities as $f)<span class="ef-label bg-ink text-white px-2.5 py-1 rounded-lg tracking-[.06em]">{{ $f->name }}</span>@endforeach
                </div>
                @if($free === false)
                    <a href="{{ route('calendar.index', ['date' => $filters['date']]) }}" class="mt-auto block text-center rounded-lg bg-brand border-l-[3px] border-ink text-black text-sm font-semibold px-4 py-3 hover:bg-brand-soft">Lihat jadwal <span class="arrow-shift inline-block">→</span></a>
                @else
                    <a href="{{ route('bookings.create', ['room_id' => $room->id] + $prefill) }}" class="mt-auto block text-center rounded-lg bg-brand border-l-[3px] border-ink text-black text-sm font-semibold px-4 py-3 hover:bg-brand-soft">Pesan ruangan <span class="arrow-shift inline-block">→</span></a>
                @endif
            </div>
        </article>
    @empty
        <p class="text-muted text-sm md:col-span-2">Tidak ada ruangan yang cocok.</p>
    @endforelse
</div>
@endsection
