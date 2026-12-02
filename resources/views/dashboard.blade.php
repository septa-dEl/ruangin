@extends('layouts.app')
@section('title', 'Beranda - Ruangin')
@section('content')
@php
    $labels = ['pending' => 'Menunggu', 'approved' => 'Disetujui'];
    $badge = ['pending' => 'bg-warn-soft text-warn', 'approved' => 'bg-ok-soft text-ok'];
    $first = explode(' ', trim(auth()->user()->name))[0];
@endphp
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <p class="ef-label text-muted">// Beranda</p>
        <h1 class="text-[28px] font-bold leading-tight mt-1">Halo, {{ $first }}</h1>
        <p class="text-[15px] text-muted mt-1">Ringkasan pemesananmu minggu ini</p>
    </div>
    <span class="shrink-0 rounded-full bg-chip text-muted text-xs font-medium px-2.5 py-1">{{ $now->locale('id')->translatedFormat('l, j M Y') }}</span>
</div>

<div class="grid sm:grid-cols-3 gap-4 mb-6">
    <div class="corner-cut bg-deep border-l-4 border-brand text-white p-5 flex flex-col gap-1"><div class="text-[15px]">Pemesanan aktif</div><div class="font-display font-bold text-[34px] leading-none text-brand tnum">{{ $stats['active_week'] }}</div><div class="text-[13px] text-[#a8a8a8]">Minggu ini</div></div>
    <div class="corner-cut bg-deep border-l-4 border-brand text-white p-5 flex flex-col gap-1"><div class="text-[15px]">Pemesanan disetujui</div><div class="font-display font-bold text-[34px] leading-none text-brand tnum">{{ $stats['approved'] }}</div><div class="text-[13px] text-[#a8a8a8]">Divalidasi otomatis oleh AI</div></div>
    <div class="corner-cut bg-deep border-l-4 border-brand text-white p-5 flex flex-col gap-1"><div class="text-[15px]">Selesai bulan ini</div><div class="font-display font-bold text-[34px] leading-none text-brand tnum">{{ $stats['done_month'] }}</div><div class="text-[13px] text-[#a8a8a8]">Ruangan terpakai</div></div>
</div>

<form method="GET" action="{{ route('dashboard') }}" class="bg-white rounded-xl border border-line p-5 mb-6 flex flex-col gap-3">
    <div class="flex flex-wrap items-center gap-2.5">
        <span class="font-mono text-[11px] font-medium text-ink bg-brand-soft px-2 py-1">// ASISTEN</span>
        <span class="text-sm text-muted">Tanya apa saja soal ruangan kosong atau pemesananmu.</span>
    </div>
    <div class="flex gap-3">
        <input name="tanya" value="{{ $question }}" maxlength="300" autocomplete="off" placeholder="Besok sore ruang untuk 20 orang yang kosong apa?"
               class="flex-1 min-w-0 h-12 px-4 rounded-lg border border-line bg-page text-sm focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink">
        <button class="shrink-0 rounded-lg bg-brand text-black text-sm font-semibold px-4">Tanya</button>
    </div>
    @if($answer)
        <div class="ef-pop border-l-4 border-black bg-brand-soft p-4 text-sm flex flex-col gap-2">
            <p>{{ $answer['text'] }}</p>
            @foreach($answer['items'] as $item)
                <div class="flex flex-wrap justify-between gap-x-4"><span class="font-semibold">{{ $item['title'] }}</span><span class="text-muted">{{ $item['meta'] }}</span></div>
            @endforeach
            <div class="flex items-center justify-between gap-3 mt-1">
                @if($answer['link'])<a href="{{ $answer['link'] }}" class="font-semibold underline">Lihat selengkapnya</a>@else<span></span>@endif
                <span class="font-mono text-[11px] text-muted">{{ $answer['source'] === 'llm' ? 'dipahami oleh LLM' : 'dipahami oleh aturan' }}</span>
            </div>
        </div>
    @endif
</form>

<div class="grid lg:grid-cols-[1fr_340px] gap-6 items-start">
    <div class="relative corner-cut bg-white rounded-xl border border-line p-6">
        <span aria-hidden="true" class="absolute top-0 left-0 w-3.5 h-0.5 bg-ink"></span><span aria-hidden="true" class="absolute top-0 left-0 w-0.5 h-3.5 bg-ink"></span><span aria-hidden="true" class="absolute bottom-0 right-0 w-3.5 h-0.5 bg-ink"></span><span aria-hidden="true" class="absolute bottom-0 right-0 w-0.5 h-3.5 bg-ink"></span>
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-display font-semibold text-[20px]">Pemesanan mendatang</h2>
            <a href="{{ route('bookings.index') }}" class="text-[13px] font-semibold text-ink">Lihat semua</a>
        </div>
        <div class="flex flex-col gap-3">
            @forelse($upcoming as $b)
                <div class="rounded-xl border border-line p-3.5 flex items-center gap-4">
                    <div class="size-14 rounded-xl bg-brand-soft text-ink grid place-items-center text-center leading-none shrink-0">
                        <div><div class="ef-label !text-[10px]">// {{ $b->date->locale('id')->translatedFormat('D') }}</div><div class="font-display text-[22px] font-bold mt-0.5">{{ $b->date->format('j') }}</div></div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="font-semibold truncate">{{ $b->title }}</div>
                        <div class="text-[13px] text-muted">{{ $b->room->name }} · {{ substr($b->startSlot->start_time, 0, 5) }} – {{ substr($b->endSlot->end_time, 0, 5) }}</div>
                    </div>
                    <span class="rounded-full text-xs font-semibold px-2.5 py-1 {{ $badge[$b->status] }}">{{ $labels[$b->status] }}</span>
                </div>
            @empty
                <p class="text-sm text-muted py-6 text-center">Belum ada pemesanan mendatang.</p>
            @endforelse
        </div>
    </div>

    <div class="flex flex-col gap-6">
    <div class="bg-white rounded-xl border border-line p-5 flex flex-col gap-3">
        <span class="self-start font-mono text-[11px] font-medium text-ink bg-brand-soft px-2 py-1">// PREDIKSI KERAMAIAN</span>
        @php $lv = ['penuh' => 'bg-bad-soft text-bad', 'ramai' => 'bg-warn-soft text-warn', 'longgar' => 'bg-ok-soft text-ok']; @endphp
        @if($forecast['peaks'])
            <div class="text-[13px] text-muted">Biasanya paling penuh, pesan lebih awal:</div>
            @foreach($forecast['peaks'] as $c)
                <div class="flex items-center justify-between gap-3 text-sm"><span class="font-semibold">{{ $c['day_name'] }} · {{ $c['slot_label'] }}</span><span class="rounded-full text-xs font-semibold px-2.5 py-1 {{ $lv[$c['level']] }}">{{ $c['percent'] }}%</span></div>
            @endforeach
            <div class="text-[13px] text-muted mt-1">Paling lengang:</div>
            @foreach($forecast['quiet'] as $c)
                <div class="flex items-center justify-between gap-3 text-sm"><span class="font-semibold">{{ $c['day_name'] }} · {{ $c['slot_label'] }}</span><span class="rounded-full text-xs font-semibold px-2.5 py-1 {{ $lv[$c['level']] }}">{{ $c['percent'] }}%</span></div>
            @endforeach
            <p class="text-xs text-muted">Dihitung dari jadwal kuliah tetap dan pemesanan 8 minggu terakhir.</p>
        @else
            <p class="text-sm text-muted">Belum ada data untuk diprediksi.</p>
        @endif
    </div>
    <div class="rounded-xl bg-brand-soft p-5 flex flex-col gap-3">
        <span class="self-start text-xs font-semibold text-ink">Saran AI Smart Scheduler</span>
        <p class="text-sm leading-relaxed">Butuh ruangan? Tulis kebutuhanmu dengan kalimat biasa, mis. “ruang untuk 30 orang Kamis sore dengan Smart TV”, dan AI mencarikan yang kosong.</p>
        <a href="{{ route('rooms.index') }}" class="rounded-lg bg-brand text-black text-sm font-semibold px-4 py-3 text-center hover:opacity-90">Pesan sekarang</a>
    </div>
    </div>
</div>
@endsection
