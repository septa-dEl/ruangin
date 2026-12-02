@extends('layouts.app')
@section('title', 'Ajukan Pemesanan - Ruangin')
@section('content')
@php
    $field = 'h-11 px-3.5 rounded-lg border border-line bg-white text-sm focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink w-full font-normal';
    $label = 'flex flex-col gap-1.5 text-[13px] font-medium';
    $suggestions = session('suggestions');
    $conflicts = session('conflicts');
    $prefill = fn (array $s) => route('bookings.create', [
        'room_id' => $s['room_id'], 'start_slot_id' => $s['start_slot_id'], 'end_slot_id' => $s['end_slot_id'],
        'date' => old('date', request('date')), 'participants' => old('participants', request('participants')),
        'title' => old('title', request('title')), 'purpose' => old('purpose'), 'purpose_type' => old('purpose_type'),
    ]);
@endphp
<div class="mb-6">
    <p class="ef-label text-muted">// Ajukan Pemesanan</p>
    <h1 class="text-[26px] font-bold leading-tight">Ajukan Pemesanan</h1>
    <p class="text-[15px] text-muted mt-1">Isi detail kegiatan, sistem otomatis mengecek bentrok jadwal</p>
</div>

@if($errors->any())
    <div class="mb-5 rounded-xl bg-bad-soft text-bad text-sm p-4">
        <ul class="list-disc pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

@if($conflicts)
    <div class="mb-5 rounded-xl bg-bad-soft border border-bad/20 p-4 text-sm">
        <div class="font-semibold text-bad">Bentrok jadwal terdeteksi</div>
        <ul class="list-disc pl-4 text-bad mt-1">
            @foreach($conflicts as $c)<li>{{ $c['label'] }}, {{ $c['start'] }} - {{ $c['end'] }}</li>@endforeach
        </ul>
    </div>
@endif

{{-- Pop-up saran AI (F-10): terbuka otomatis saat ada bentrok --}}
@if($suggestions)
    <dialog id="ai-modal" class="rounded-xl bg-brand-soft p-0 w-[min(560px,92vw)] shadow-2xl backdrop:bg-ink/40">
        <div class="p-6 flex flex-col gap-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="text-[13px] font-semibold text-ink">AI Smart Scheduler</span>
                    <h2 class="font-display font-semibold text-[22px] mt-2">Jadwal bentrok, ini saran pengganti</h2>
                    <p class="text-[13px] text-muted mt-1">Diurutkan dari skor tertinggi: bebas bentrok, kapasitas pas, selisih waktu terkecil.</p>
                </div>
                <button type="button" onclick="document.getElementById('ai-modal').close()" class="text-muted text-xl leading-none" aria-label="Tutup">&times;</button>
            </div>
            @foreach($suggestions as $i => $s)
                <div class="rounded-xl bg-white border {{ $i === 0 ? 'border-2 border-ink' : 'border-line' }} p-4 flex items-center gap-4">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold">{{ $s['room_name'] }}</span>
                            <span class="rounded-full bg-brand-soft text-ink text-xs font-semibold px-2 py-0.5">Cocok {{ $s['score'] }}%</span>
                        </div>
                        <p class="text-[13px] text-muted mt-1">{{ $s['reason'] }}</p>
                    </div>
                    <a href="{{ $prefill($s) }}" class="shrink-0 text-sm font-semibold px-3.5 py-2 {{ $i === 0 ? 'rounded-lg bg-brand text-black' : 'rounded-full border border-line bg-white' }}">Gunakan <span aria-hidden="true">→</span></a>
                </div>
            @endforeach
            <button type="button" onclick="document.getElementById('ai-modal').close()" class="self-end rounded-lg border border-line text-sm font-semibold px-4 py-2.5">Tutup</button>
        </div>
    </dialog>
    <script>document.addEventListener('DOMContentLoaded', () => document.getElementById('ai-modal')?.showModal());</script>
    <div class="mb-5 rounded-xl bg-ai-soft p-4 text-sm flex items-center justify-between gap-3">
        <span class="text-ai font-medium">{{ count($suggestions) }} saran pengganti tersedia.</span>
        <button type="button" onclick="document.getElementById('ai-modal').showModal()" class="text-ai font-semibold underline">Lihat saran</button>
    </div>
@elseif($conflicts)
    <p class="mb-5 text-sm text-muted">Tidak ada ruangan pengganti yang memenuhi syarat pada hari itu. Coba ubah tanggal atau jumlah peserta.</p>
@endif

<form method="POST" action="{{ route('bookings.store') }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-line p-6 grid md:grid-cols-2 gap-5 max-w-4xl">
    @csrf
    <label class="{{ $label }} md:col-span-2">Ruangan
        <select name="room_id" class="{{ $field }}">
            @foreach($rooms as $r)<option value="{{ $r->id }}" @selected(old('room_id', $selectedRoom) == $r->id)>{{ $r->name }} · {{ $r->building->name }} ({{ $r->capacity }} orang)</option>@endforeach
        </select></label>
    <label class="{{ $label }}">Tanggal
        <input type="date" name="date" min="{{ \App\Support\Clock::today() }}" value="{{ old('date', request('date')) }}" required class="{{ $field }}"></label>
    <div class="grid grid-cols-2 gap-3">
        <label class="{{ $label }}">Sesi awal
            <select name="start_slot_id" class="{{ $field }}">
                @foreach($slots as $s)<option value="{{ $s->id }}" @selected(old('start_slot_id', request('start_slot_id')) == $s->id)>{{ $s->label }} · {{ substr($s->start_time,0,5) }}-{{ substr($s->end_time,0,5) }}</option>@endforeach
            </select></label>
        <label class="{{ $label }}">Sesi akhir
            <select name="end_slot_id" class="{{ $field }}">
                @foreach($slots as $s)<option value="{{ $s->id }}" @selected(old('end_slot_id', request('end_slot_id')) == $s->id)>{{ $s->label }} · {{ substr($s->start_time,0,5) }}-{{ substr($s->end_time,0,5) }}</option>@endforeach
            </select></label>
    </div>
    <label class="{{ $label }}">Judul kegiatan
        <input name="title" value="{{ old('title', request('title')) }}" required class="{{ $field }}"></label>
    <label class="{{ $label }}">Jumlah peserta
        <input type="number" min="1" name="participants" value="{{ old('participants', request('participants')) }}" required class="{{ $field }}"></label>
    <label class="{{ $label }}">Jenis keperluan
        <select name="purpose_type" class="{{ $field }}">
            @foreach($purposeTypes as $key => $text)<option value="{{ $key }}" @selected(old('purpose_type', request('purpose_type')) === $key)>{{ $text }}</option>@endforeach
        </select></label>
    <label class="{{ $label }}">Dokumen izin
        <input type="file" name="permit_document" accept=".pdf,.jpg,.jpeg,.png" class="{{ $field }} pt-2.5">
        <span class="text-xs text-muted font-normal">Wajib untuk seminar, acara, atau di luar hari kuliah. PDF/JPG/PNG maks. 2 MB.</span></label>
    <label class="{{ $label }} md:col-span-2">Keperluan
        <textarea name="purpose" rows="3" required class="px-3.5 py-3 rounded-lg border border-line text-sm font-normal focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink">{{ old('purpose', request('purpose')) }}</textarea></label>
    <div class="md:col-span-2 flex justify-end gap-3">
        <a href="{{ route('rooms.index') }}" class="rounded-lg border border-line bg-white text-sm font-semibold px-4 py-3">Batal</a>
        <button class="rounded-lg bg-brand text-black text-sm font-semibold px-5 py-3 hover:opacity-90">Ajukan pemesanan</button>
    </div>
</form>
@endsection
