@extends('layouts.app')
@section('title', 'Laporan ' . $report->label() . ' - Ruangin')
@section('content')
@php
    $s = $report->stats;
    $st = $s['by_status'];
    $purpose = \App\Models\Booking::PURPOSE_TYPES;
    $tiles = [
        ['Total pemesanan', $s['total'], isset($s['prev_total']) ? 'Bulan lalu: ' . $s['prev_total'] : null],
        ['Disetujui', $st['approved'], $s['approval_rate'] !== null ? $s['approval_rate'] . '% dari yang diputuskan' : 'Belum ada keputusan'],
        ['Ditolak', $st['rejected'], null],
        ['Dibatalkan', $st['cancelled'], $s['cancel_rate'] . '% dari total'],
    ];
@endphp
<div class="no-print mb-4"><a href="{{ route('admin.reports.index') }}" class="font-mono text-xs text-muted hover:underline">// LAPORAN BULANAN</a></div>
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <h1 class="text-[26px] font-bold leading-tight">Laporan {{ $report->label() }}</h1>
        <p class="text-[15px] text-muted mt-1">Dibuat {{ $report->generated_at->timezone(config('ruangin.timezone', 'Asia/Jakarta'))->locale('id')->translatedFormat('j M Y H:i') }} · narasi: {{ $report->source === 'llm' ? 'ditulis AI (LLM) dari angka di bawah' : 'disusun otomatis dari aturan' }}</p>
    </div>
    <button type="button" onclick="window.print()" class="no-print shrink-0 rounded-lg border border-line bg-white text-sm font-semibold px-4 py-2.5 hover:bg-chip">Cetak / simpan PDF</button>
</div>

<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @foreach($tiles as [$label, $value, $note])
        <div class="bg-white rounded-xl border border-line p-5"><div class="text-[13px] text-muted">{{ $label }}</div><div class="text-[32px] font-bold leading-tight">{{ $value }}</div>@if($note)<div class="text-xs text-muted">{{ $note }}</div>@endif</div>
    @endforeach
</div>

<div class="bg-white rounded-xl border border-line border-l-4 border-l-black p-6 mb-6">
    <div class="font-mono text-[11px] font-medium text-muted mb-3">// RINGKASAN</div>
    <div class="text-[15px] leading-relaxed whitespace-pre-line">{{ $report->narrative }}</div>
</div>

<div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl border border-line p-5">
        <h2 class="text-base font-semibold mb-3">Ruangan paling sering dipakai</h2>
        @forelse($s['top_rooms'] as $r)
            <div class="flex justify-between gap-3 py-2 border-t border-line first:border-t-0 text-sm"><span class="font-semibold">{{ $r['name'] }}</span><span class="text-muted">{{ $r['bookings'] }} pemesanan · {{ $r['slots'] }} sesi</span></div>
        @empty
            <p class="text-sm text-muted">Belum ada pemesanan disetujui.</p>
        @endforelse
        @if($s['idle_rooms'])
            <p class="text-xs text-muted mt-3">Tanpa pemesanan disetujui: {{ implode(', ', $s['idle_rooms']) }}</p>
        @endif
    </div>
    <div class="bg-white rounded-xl border border-line p-5">
        <h2 class="text-base font-semibold mb-3">Keperluan dan pemesan</h2>
        @forelse($s['by_purpose'] as $key => $n)
            <div class="flex justify-between gap-3 py-2 border-t border-line first:border-t-0 text-sm"><span>{{ $purpose[$key] ?? $key }}</span><span class="font-semibold">{{ $n }}</span></div>
        @empty
            <p class="text-sm text-muted">Tidak ada data.</p>
        @endforelse
        <p class="text-xs text-muted mt-3">
            @foreach($s['by_role'] as $role => $n){{ ucfirst($role) }} {{ $n }}@if(!$loop->last) · @endif @endforeach
            @if($s['avg_participants'] !== null) · rata-rata {{ $s['avg_participants'] }} peserta, terisi {{ $s['avg_fill'] }}% dari kapasitas @endif
        </p>
    </div>
</div>
@endsection
