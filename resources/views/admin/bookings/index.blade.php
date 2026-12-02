@extends('layouts.app')
@section('title', 'Pemantauan Pemesanan - Ruangin')
@section('content')
@php
    $labels = ['approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'pending' => 'Menunggu'];
    $badge = ['pending' => 'bg-warn-soft text-warn', 'approved' => 'bg-ok-soft text-ok', 'rejected' => 'bg-bad-soft text-bad', 'cancelled' => 'bg-chip text-muted'];
    $tabs = ['' => 'Semua', 'pending' => 'Menunggu persetujuan', 'perhatian' => 'Perlu perhatian', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'];
    $stat = fn ($label, $value, $sub) => '<div class="corner-cut bg-deep border-l-4 border-brand text-white p-5 flex flex-col gap-1"><div class="text-[15px]">' . e($label) . '</div><div class="font-display font-bold text-[34px] leading-none text-brand tnum">' . e($value) . '</div><div class="text-[13px] text-[#a8a8a8]">' . e($sub) . '</div></div>';
@endphp
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <p class="ef-label text-muted">// Admin &gt; Pemantauan</p>
        <h1 class="text-[26px] font-bold leading-tight mt-1">Pemantauan Pemesanan</h1>
        <p class="text-[15px] text-muted mt-1">Validator AI memutuskan pengajuan hari kuliah secara otomatis. Admin memantau dan memutuskan pengajuan di luar hari kuliah.</p>
    </div>
    <span class="shrink-0 rounded-full bg-chip text-muted text-xs font-medium px-2.5 py-1">{{ \App\Support\Clock::now()->locale('id')->translatedFormat('l, j M Y') }}</span>
</div>

@if(session('status'))<div class="mb-4 rounded-xl bg-ok-soft text-ok text-sm font-medium p-3">{{ session('status') }}</div>@endif
@if($errors->any())<div class="mb-4 rounded-xl bg-bad-soft text-bad text-sm font-medium p-3">{{ $errors->first() }}</div>@endif
@if(($pendingCount ?? 0) > 0)<a href="{{ route('admin.bookings.index', ['status' => 'pending']) }}" class="mb-4 flex items-center justify-between gap-3 rounded-lg bg-brand-soft border-l-[3px] border-ink p-3 text-sm font-semibold"><span>{{ $pendingCount }} pengajuan di luar hari kuliah menunggu keputusan Anda</span><span class="arrow-shift">→</span></a>@endif
<div class="grid sm:grid-cols-3 gap-4 mb-6">
    {!! $stat('Diputuskan AI hari ini', ($stats['decided_today'] ?? 0), 'Pengajuan baru') !!}
    {!! $stat('Ditolak AI bulan ini', ($stats['rejected_month'] ?? 0), 'Lengkap dengan alasan') !!}
    {!! $stat('Perlu perhatian', ($stats['attention'] ?? 0), 'Disetujui, tetapi ditandai AI') !!}
</div>

<div class="flex flex-wrap gap-5 text-sm font-medium mb-4 border-b border-line">
    @foreach($tabs as $key => $label)
        <a href="{{ route('admin.bookings.index', $key === '' ? [] : ['status' => $key]) }}" class="pb-2.5 -mb-px {{ $filter === $key ? 'text-ink font-semibold border-b-2 border-ink' : 'text-muted' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="bg-white rounded-xl border border-line overflow-x-auto corner-cut">
    <table class="w-full text-sm">
        <thead class="bg-field text-left text-[13px] font-medium text-muted">
            <tr><th class="p-4">Pemohon</th><th class="p-4">Ruangan</th><th class="p-4">Waktu</th><th class="p-4">Keperluan</th><th class="p-4">Keputusan AI</th></tr>
        </thead>
        <tbody>
        @forelse($bookings as $b)
            <tr class="border-t border-line align-top">
                <td class="p-4"><div class="font-semibold">{{ $b->user->name }}</div><div class="text-xs text-muted">{{ ucfirst($b->user->role) }} · {{ $b->user->nim_nidn ?: '-' }}</div></td>
                <td class="p-4"><div class="font-medium">{{ $b->room->name }}</div><div class="text-xs text-muted">{{ $b->room->building->name }}</div></td>
                <td class="p-4"><div class="font-medium">{{ $b->date->locale('id')->translatedFormat('l, j M Y') }}</div><div class="text-xs text-muted">{{ substr($b->startSlot->start_time,0,5) }} - {{ substr($b->endSlot->end_time,0,5) }}</div></td>
                <td class="p-4">{{ $b->title }}
                    @if(isset($briefs[$b->id]))
                        <div class="mt-2 rounded-lg bg-ai-soft p-2.5 text-[13px] max-w-sm">
                            <div class="ef-label text-ai mb-1">// Ringkasan {{ $briefs[$b->id]['source'] === 'llm' ? 'AI' : 'otomatis' }}</div>
                            <p>{{ $briefs[$b->id]['summary'] }}</p>
                            <ul class="mt-1.5 flex flex-wrap gap-1.5">
                                @foreach($briefs[$b->id]['flags'] as $f)
                                    <li class="rounded-full px-2 py-0.5 text-xs font-medium {{ $f['level'] === 'warn' ? 'bg-warn-soft text-warn' : 'bg-ok-soft text-ok' }}">{{ $f['level'] === 'warn' ? '! ' : '✓ ' }}{{ $f['text'] }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="text-xs mt-1">@if($b->permit_document)<a class="text-ink font-medium underline" href="{{ route('bookings.permit', $b) }}">Dokumen izin</a>@else<span class="text-muted">Tanpa dokumen izin</span>@endif</div></td>
                <td class="p-4">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="rounded-full text-xs font-semibold px-2.5 py-1 {{ $badge[$b->status] ?? 'bg-chip text-muted' }}">{{ $labels[$b->status] ?? $b->status }}</span>
                        @if($b->needs_attention && $b->status === 'approved')<span class="ef-label bg-brand text-ink px-2 py-1 rounded-lg">// Perlu perhatian</span>@endif
                    </div>
                    @if($b->status === 'pending')
                        <div class="mt-3 flex flex-col gap-2">
                            <form method="POST" action="{{ route('admin.bookings.approve', $b) }}" data-confirm-tone="default" data-confirm-title="Setujui pemesanan ini?" data-confirm-text="{{ $b->user->name }} akan memakai {{ $b->room->name }} pada {{ $b->date->locale('id')->translatedFormat('l, j M Y') }}." data-confirm-ok="Ya, setujui">@csrf @method('PATCH')<button class="h-9 px-3 rounded-lg bg-brand text-ink text-[13px] font-semibold border-l-[3px] border-ink">Setujui</button></form>
                            <form method="POST" action="{{ route('admin.bookings.reject', $b) }}" class="flex flex-wrap gap-2" data-confirm-title="Tolak pemesanan ini?" data-confirm-text="Pemohon akan melihat alasan penolakan." data-confirm-ok="Ya, tolak">@csrf @method('PATCH')
                                <input name="reason" required maxlength="200" placeholder="Alasan penolakan" class="h-9 px-2.5 rounded-lg border border-line text-[13px] w-44"><button class="h-9 px-3 rounded-lg bg-bad text-white text-[13px] font-semibold">Tolak</button></form>
                        </div>
                    @endif
                    @if($b->status === 'rejected' && $b->reject_reason)<div class="text-xs text-bad mt-1.5">{{ $b->reject_reason }}</div>
                    @elseif($b->decision_note)<div class="text-xs text-muted mt-1.5">{{ $b->decision_note }}</div>@endif
                    @if($b->decision_source)<div class="ef-label text-muted mt-1">// {{ match($b->decision_source) { 'llm' => 'dinilai LLM + aturan', 'admin' => 'diputuskan admin', default => 'dinilai aturan' } }}</div>@endif
                    @if(in_array($b->status, ['rejected', 'cancelled'], true))
                        <form method="POST" action="{{ route('admin.bookings.destroy', $b) }}" class="mt-2" data-confirm-title="Hapus riwayat pemesanan ini?" data-confirm-text="Riwayat dan dokumen izinnya dihapus permanen. Jejak audit tetap tersimpan." data-confirm-ok="Hapus riwayat">@csrf @method('DELETE')<button class="text-bad text-[13px] font-semibold">Hapus riwayat</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-10 text-center text-muted">Belum ada pemesanan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if($bookings->hasPages())<div class="mt-4 no-print">{{ $bookings->links() }}</div>@endif
@endsection
