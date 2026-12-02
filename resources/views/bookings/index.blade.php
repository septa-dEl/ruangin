@extends('layouts.app')
@section('title', 'Pemesanan Saya - Ruangin')
@section('content')
@php
    $labels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'];
    $badge = ['pending' => 'bg-warn-soft text-warn', 'approved' => 'bg-ok-soft text-ok', 'rejected' => 'bg-bad-soft text-bad', 'cancelled' => 'bg-chip text-muted'];
@endphp
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <p class="ef-label text-muted">// Pemesanan Saya</p>
        <h1 class="text-[26px] font-bold leading-tight">Pemesanan Saya</h1>
        <p class="text-[15px] text-muted mt-1">Pantau status pengajuan ruanganmu</p>
    </div>
    <a href="{{ route('bookings.create') }}" class="shrink-0 rounded-lg bg-brand text-black text-sm font-semibold px-4 py-2.5 hover:opacity-90">Pesan ruangan <span class="arrow-shift inline-block">→</span></a>
</div>

@if(session('status'))<div class="mb-4 rounded-xl bg-ok-soft text-ok text-sm font-medium p-3">{{ session('status') }}</div>@endif

<div class="flex flex-wrap gap-5 text-sm font-medium mb-4 border-b border-line">
    <a href="{{ route('bookings.index') }}" class="pb-2.5 -mb-px {{ $status === '' ? 'text-ink font-semibold border-b-2 border-ink' : 'text-muted' }}">Semua</a>
    @foreach($labels as $key => $label)
        <a href="{{ route('bookings.index', ['status' => $key]) }}" class="pb-2.5 -mb-px {{ $status === $key ? 'text-ink font-semibold border-b-2 border-ink' : 'text-muted' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="bg-white rounded-xl border border-line overflow-x-auto corner-cut">
    <table class="w-full text-sm">
        <thead class="bg-field text-left text-[13px] font-medium text-muted">
            <tr><th class="p-4">Ruangan</th><th class="p-4">Waktu</th><th class="p-4">Keperluan</th><th class="p-4">Status</th><th class="p-4">Aksi</th></tr>
        </thead>
        <tbody>
        @forelse($bookings as $b)
            <tr class="border-t border-line align-top">
                <td class="p-4"><div class="font-semibold">{{ $b->room->name }}</div><div class="text-xs text-muted">{{ $b->room->building->name }}</div></td>
                <td class="p-4"><div class="font-medium">{{ $b->date->locale('id')->translatedFormat('l, j M Y') }}</div><div class="text-xs text-muted">{{ substr($b->startSlot->start_time,0,5) }} - {{ substr($b->endSlot->end_time,0,5) }}</div></td>
                <td class="p-4">{{ $b->title }}@if($b->status === 'rejected' && $b->reject_reason)<div class="text-xs text-bad mt-1">Alasan: {{ $b->reject_reason }}</div>@endif</td>
                <td class="p-4"><span class="rounded-full text-xs font-semibold px-2.5 py-1 {{ $badge[$b->status] ?? 'bg-chip text-muted' }}">{{ $labels[$b->status] ?? $b->status }}</span></td>
                <td class="p-4">@can('update', $b)<a href="{{ route('bookings.edit', $b) }}" class="text-ink text-[13px] font-semibold mr-3">Ubah</a>@endcan
                @can('cancel', $b)
                    <form method="POST" action="{{ route('bookings.cancel', $b) }}" data-confirm-title="Batalkan pemesanan ini?" data-confirm-text="Slot ruangan akan dilepas dan bisa dipesan orang lain." data-confirm-ok="Ya, batalkan">@csrf @method('PATCH')<button class="text-bad text-[13px] font-semibold">Batalkan</button></form>
                @endcan
                @if(in_array($b->status, ['rejected', 'cancelled'], true))
                    <a href="{{ route('bookings.create', array_filter([
                        'room_id' => $b->room_id, 'start_slot_id' => $b->start_slot_id, 'end_slot_id' => $b->end_slot_id,
                        'participants' => $b->participants, 'title' => $b->title,
                        'date' => $b->date->isFuture() || $b->date->isToday() ? $b->date->toDateString() : null,
                    ])) }}" class="text-ink text-[13px] font-semibold hover:underline">Pesan ulang</a>
                @endif</td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-10 text-center text-muted">Belum ada pemesanan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if($bookings->hasPages())<div class="mt-4 no-print">{{ $bookings->links() }}</div>@endif
@endsection
