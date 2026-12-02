@extends('layouts.app')
@section('title', 'Log Audit - Ruangin')
@section('content')
@php
    $field = 'h-10 px-3 rounded-lg border border-line bg-white text-[13px] focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink';
    $tone = fn ($a) => str_contains($a, 'failed') || str_contains($a, 'deleted') || str_contains($a, 'rejected') ? 'bg-bad-soft text-bad'
        : (str_starts_with($a, 'permit') ? 'bg-brand-soft text-ink' : 'bg-chip text-muted');
@endphp
<div class="mb-6">
    <p class="ef-label text-muted">// Admin &gt; Keamanan</p>
    <h1 class="text-[26px] font-bold leading-tight mt-1">Log Audit</h1>
    <p class="text-[15px] text-muted mt-1">Jejak aksi penting: siapa, apa, kapan, dari alamat IP mana. Hanya admin yang bisa melihat, dan catatan tidak bisa diubah atau dihapus.</p>
</div>

<form method="GET" action="{{ route('admin.audit.index') }}" class="flex flex-wrap items-end gap-3 mb-4">
    <label class="flex flex-col gap-1 text-[12px] font-medium text-muted">Kelompok
        <select name="kelompok" class="{{ $field }}"><option value="">Semua</option>
            @foreach($groups as $key => $label)<option value="{{ $key }}" @selected(($f['kelompok'] ?? '') === $key)>{{ $label }}</option>@endforeach
        </select></label>
    <label class="flex flex-col gap-1 text-[12px] font-medium text-muted">Dari<input type="date" name="dari" value="{{ $f['dari'] ?? '' }}" class="{{ $field }}"></label>
    <label class="flex flex-col gap-1 text-[12px] font-medium text-muted">Sampai<input type="date" name="sampai" value="{{ $f['sampai'] ?? '' }}" class="{{ $field }}"></label>
    <label class="flex flex-col gap-1 text-[12px] font-medium text-muted grow min-w-[180px]">Cari pelaku atau keterangan<input name="cari" maxlength="100" value="{{ $f['cari'] ?? '' }}" class="{{ $field }}"></label>
    <button class="h-10 px-4 rounded-lg bg-brand text-ink text-[13px] font-semibold border-l-[3px] border-ink">Terapkan</button>
</form>
@if($errors->any())<div class="mb-4 rounded-xl bg-bad-soft text-bad text-sm p-3">{{ $errors->first() }}</div>@endif

<div class="bg-white rounded-xl border border-line overflow-x-auto corner-cut">
    <table class="w-full text-sm">
        <thead class="bg-field text-left text-[13px] font-medium text-muted">
            <tr><th class="p-4">Waktu</th><th class="p-4">Pelaku</th><th class="p-4">Aksi</th><th class="p-4">Keterangan</th><th class="p-4">IP</th></tr>
        </thead>
        <tbody>
        @forelse($logs as $l)
            <tr class="border-t border-line align-top">
                <td class="p-4 whitespace-nowrap font-mono text-[12px]">{{ $l->created_at?->timezone(config('ruangin.timezone'))->format('d/m/Y H:i:s') }}</td>
                <td class="p-4"><div class="font-semibold">{{ $l->actor_name ?? 'Tamu' }}</div><div class="text-xs text-muted">{{ $l->actor_role ? ucfirst($l->actor_role) : '-' }}</div></td>
                <td class="p-4"><span class="rounded-full text-xs font-semibold px-2.5 py-1 font-mono {{ $tone($l->action) }}">{{ $l->action }}</span></td>
                <td class="p-4">{{ $l->description }}</td>
                <td class="p-4 font-mono text-[12px] text-muted">{{ $l->ip_address ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-10 text-center text-muted">Belum ada catatan untuk penyaring ini.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if($logs->hasPages())<div class="mt-4 no-print">{{ $logs->links() }}</div>@endif
@endsection
