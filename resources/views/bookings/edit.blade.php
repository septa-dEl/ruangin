@extends('layouts.app')
@section('title', 'Ubah Pemesanan - Ruangin')
@section('content')
@php $field = 'px-3.5 rounded-lg border border-line bg-white text-sm focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink w-full font-normal'; @endphp
<div class="mb-6">
    <h1 class="text-[26px] font-bold leading-tight">Ubah pemesanan</h1>
    <p class="text-[15px] text-muted mt-1">{{ $booking->room->name }} · {{ $booking->date->locale('id')->translatedFormat('l, j M Y') }}, {{ substr($booking->startSlot->start_time,0,5) }}-{{ substr($booking->endSlot->end_time,0,5) }}. Ruangan dan waktu tidak bisa diubah; batalkan lalu pesan ulang bila perlu.</p>
</div>
<form method="POST" action="{{ route('bookings.update', $booking) }}" class="max-w-xl bg-white rounded-xl border border-line p-6 flex flex-col gap-5">
    @csrf @method('PUT')
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Judul kegiatan
        <input name="title" value="{{ old('title', $booking->title) }}" required minlength="3" maxlength="150" class="h-11 {{ $field }}"></label>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Keperluan
        <textarea name="purpose" required minlength="5" maxlength="1000" rows="4" class="py-2.5 {{ $field }}">{{ old('purpose', $booking->purpose) }}</textarea></label>
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Jumlah peserta (kapasitas {{ $booking->room->capacity }})
        <input type="number" name="participants" value="{{ old('participants', $booking->participants) }}" required min="1" max="{{ $booking->room->capacity }}" class="h-11 {{ $field }}"></label>
    <div class="flex gap-3">
        <button class="rounded-lg bg-brand text-black text-sm font-semibold px-5 py-2.5 hover:opacity-90">Simpan</button>
        <a href="{{ route('bookings.index') }}" class="rounded-lg border border-line bg-white text-sm font-semibold px-5 py-2.5">Batal</a>
    </div>
</form>
@endsection
