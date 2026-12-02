@extends('layouts.app')
@section('title', 'Laporan Bulanan - Ruangin')
@section('content')
<div class="mb-6">
    <p class="ef-label text-muted">// Laporan Bulanan</p>
    <h1 class="text-[26px] font-bold leading-tight">Laporan Bulanan</h1>
    <p class="text-[15px] text-muted mt-1">Dibuat otomatis tiap tanggal 1 untuk bulan sebelumnya. Angka dihitung sistem, narasi ditulis AI.</p>
</div>

<form method="POST" action="{{ route('admin.reports.store') }}" class="bg-white rounded-xl border border-line p-5 mb-6 flex flex-wrap items-end gap-4">@csrf
    <label class="flex flex-col gap-1.5 text-[13px] font-medium">Buat laporan untuk bulan
        <input type="month" name="bulan" value="{{ old('bulan', $defaultMonth) }}" max="{{ $maxMonth }}" required
               class="h-11 px-3.5 rounded-lg border border-line bg-white text-sm font-normal focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink"></label>
    <button class="h-11 rounded-lg bg-brand text-black text-sm font-semibold px-4 hover:opacity-90">Buat sekarang</button>
    <span class="text-xs text-muted">Membuat ulang bulan yang sudah ada akan memperbarui laporannya.</span>
</form>

<div class="bg-white rounded-xl border border-line overflow-x-auto corner-cut">
    <table class="w-full text-sm">
        <thead class="bg-field text-left text-[13px] font-medium text-muted">
            <tr><th class="p-4">Periode</th><th class="p-4">Pemesanan</th><th class="p-4">Disetujui</th><th class="p-4">Narasi</th><th class="p-4">Dibuat</th><th class="p-4"></th></tr>
        </thead>
        <tbody>
        @forelse($reports as $r)
            <tr class="border-t border-line">
                <td class="p-4 font-semibold">{{ $r->label() }}</td>
                <td class="p-4">{{ $r->stats['total'] }}</td>
                <td class="p-4">{{ $r->stats['by_status']['approved'] }}</td>
                <td class="p-4"><span class="font-mono text-[11px] bg-chip text-muted px-2 py-1">{{ $r->source === 'llm' ? 'AI (LLM)' : 'Aturan' }}</span></td>
                <td class="p-4 text-muted">{{ $r->generated_at->timezone(config('ruangin.timezone', 'Asia/Jakarta'))->locale('id')->translatedFormat('j M Y H:i') }}</td>
                <td class="p-4"><a href="{{ route('admin.reports.show', $r) }}" class="text-ink text-[13px] font-semibold">Buka</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-6 text-center text-muted">Belum ada laporan. Buat yang pertama dengan tombol di atas.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
