@extends('layouts.app')
@section('title', 'Penjadwalan AI - Ruangin')
@section('content')
@php
    $field = 'h-11 px-3.5 rounded-lg border border-line bg-white text-sm font-normal focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink w-full';
    $label = 'flex flex-col gap-1.5 text-[13px] font-medium';
@endphp
<div class="mb-6">
    <p class="ef-label text-muted">// Penjadwalan Otomatis</p>
    <h1 class="text-[26px] font-bold leading-tight">Penjadwalan Otomatis</h1>
    <p class="text-[15px] text-muted mt-1">Tulis daftar kegiatan, sistem menempatkan masing-masing di ruangan dan sesi yang bebas bentrok. Kamu meninjau hasilnya sebelum disimpan.</p>
</div>

@if(session('parse_errors'))
    <div class="mb-6 rounded-xl border border-line border-l-4 border-l-bad bg-bad-soft p-5">
        <div class="font-semibold text-bad mb-2">Daftar kegiatan belum bisa dibaca.</div>
        <ul class="text-sm flex flex-col gap-1">
            @foreach(session('parse_errors') as $e)<li><span class="font-mono text-xs">Baris {{ $e['line'] }}</span> · {{ $e['message'] }}</li>@endforeach
        </ul>
    </div>
@endif
@error('plan')<div class="mb-6 rounded-xl border border-line border-l-4 border-l-bad bg-bad-soft p-4 text-sm text-bad">{{ $message }}</div>@enderror

<div class="grid lg:grid-cols-[1fr_340px] gap-6 items-start">
    <form method="POST" action="{{ route('admin.autoschedule.preview') }}" class="bg-white rounded-xl border border-line p-6 flex flex-col gap-5">@csrf
        <label class="{{ $label }}">Daftar kegiatan
            <textarea name="activities" rows="7" required maxlength="5000" placeholder="Seminar Proposal | 80 | 2 | Smart TV, AC&#10;Rapat Himpunan | 15 | 1" class="px-3.5 py-3 rounded-lg border border-line bg-white text-sm font-mono font-normal focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink">{{ old('activities') }}</textarea>
            @error('activities')<span class="text-bad text-xs font-normal">{{ $message }}</span>@enderror</label>
        <div class="grid sm:grid-cols-3 gap-4">
            <label class="{{ $label }}">Mulai tanggal
                <input type="date" name="from" value="{{ old('from', \App\Support\Clock::today()) }}" min="{{ \App\Support\Clock::today() }}" required class="{{ $field }}">
                @error('from')<span class="text-bad text-xs font-normal">{{ $message }}</span>@enderror</label>
            <label class="{{ $label }}">Rentang (hari)
                <input type="number" name="days" min="1" max="14" value="{{ old('days', 7) }}" required class="{{ $field }}"></label>
            <label class="{{ $label }}">Jenis kegiatan
                <select name="purpose_type" class="{{ $field }}">
                    @foreach(\App\Models\Booking::PURPOSE_TYPES as $k => $v)<option value="{{ $k }}" @selected(old('purpose_type', 'acara') === $k)>{{ $v }}</option>@endforeach
                </select></label>
        </div>
        <div><button class="rounded-lg bg-brand text-black text-sm font-semibold px-4 py-3 hover:opacity-90">Susun jadwal</button></div>
    </form>

    <div class="bg-white rounded-xl border border-line p-5 text-sm flex flex-col gap-2">
        <span class="self-start font-mono text-[11px] font-medium bg-brand-soft px-2 py-1">// FORMAT BARIS</span>
        <p class="font-mono text-xs">Judul | peserta | jumlah sesi | fasilitas</p>
        <ul class="text-muted text-[13px] list-disc pl-4 flex flex-col gap-1">
            <li>Fasilitas boleh dikosongkan; pisahkan dengan koma.</li>
            <li>Maksimal 30 kegiatan, 1 sampai 6 sesi per kegiatan.</li>
            <li>Hari Minggu dilewati. Kuliah dan pemesanan lain tidak akan ditabrak.</li>
            <li>Penempatan dihitung oleh aturan di server, bukan ditebak model bahasa.</li>
        </ul>
    </div>
</div>

@if(!empty($plan))
    @php $labels = $plan['slot_labels'] ?? []; @endphp
    <section class="mt-8">
        <h2 class="text-lg font-bold mb-3">Hasil susunan <span class="font-mono text-xs text-muted font-medium">// {{ count($plan['assigned']) }} TERJADWAL · {{ count($plan['unscheduled']) }} TIDAK</span></h2>

        @if(count($plan['assigned']))
        <div class="bg-white rounded-xl border border-line overflow-x-auto corner-cut">
            <table class="w-full text-sm">
                <thead class="bg-field text-left text-[13px] font-medium text-muted"><tr><th class="p-4">Kegiatan</th><th class="p-4">Tanggal</th><th class="p-4">Waktu</th><th class="p-4">Ruangan</th><th class="p-4">Peserta</th></tr></thead>
                <tbody>
                @foreach($plan['assigned'] as $a)
                    <tr class="border-t border-line">
                        <td class="p-4 font-semibold">{{ $a['title'] }}</td>
                        <td class="p-4 whitespace-nowrap">{{ \Carbon\Carbon::parse($a['date'])->locale('id')->translatedFormat('D, j M Y') }}</td>
                        <td class="p-4 whitespace-nowrap font-mono text-xs">{{ $a['start'] }}-{{ $a['end'] }} <span class="text-muted">({{ $labels[$a['start_slot_id']] ?? '' }}{{ $a['end_slot_id'] !== $a['start_slot_id'] ? ' - ' . ($labels[$a['end_slot_id']] ?? '') : '' }})</span></td>
                        <td class="p-4">{{ $a['room_name'] }}</td>
                        <td class="p-4">{{ $a['participants'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <form method="POST" action="{{ route('admin.autoschedule.store') }}" class="mt-4 flex items-center gap-4">@csrf
            <button class="rounded-lg bg-brand text-black text-sm font-semibold px-5 py-3 hover:opacity-90">Simpan {{ count($plan['assigned']) }} kegiatan</button>
            <span class="text-[13px] text-muted">Disimpan sebagai pemesanan berstatus disetujui. Bentrok diperiksa ulang saat menyimpan.</span>
        </form>
        @endif

        @if(count($plan['unscheduled']))
        <div class="mt-5 rounded-xl border border-line border-l-4 border-l-bad bg-bad-soft p-5">
            <div class="font-semibold text-bad mb-2">Tidak bisa ditempatkan</div>
            <ul class="text-sm flex flex-col gap-1">
                @foreach($plan['unscheduled'] as $u)<li><span class="font-semibold">{{ $u['title'] }}</span> · {{ $u['reason'] }}</li>@endforeach
            </ul>
            <p class="text-xs text-muted mt-2">Perpanjang rentang hari, kurangi sesi, atau ubah fasilitas, lalu susun ulang.</p>
        </div>
        @endif
    </section>
@endif
@endsection
