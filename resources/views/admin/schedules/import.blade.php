@extends('layouts.app')
@section('title', 'Impor Jadwal Kuliah - Ruangin')
@section('content')
@php $field = 'h-11 px-3.5 rounded-lg border border-line bg-white text-sm font-normal focus:outline-none focus:ring-2 focus:ring-ink/20 focus:border-ink'; @endphp
<div class="mb-6">
    <p class="ef-label text-muted">// Impor Jadwal Kuliah</p>
    <h1 class="text-[26px] font-bold leading-tight">Impor Jadwal Kuliah</h1>
    <p class="text-[15px] text-muted mt-1">Unggah jadwal kuliah tetap satu semester dari file CSV. Ruangan yang terpakai kuliah otomatis tidak bisa dipesan pada jam itu.</p>
</div>

@if(session('import_errors'))
    <div class="mb-6 rounded-xl border border-line border-l-4 border-l-bad bg-bad-soft p-5">
        <div class="font-semibold text-bad mb-2">Tidak ada jadwal yang diimpor: {{ session('import_error_total') }} masalah ditemukan.</div>
        <ul class="text-sm flex flex-col gap-1">
            @foreach(session('import_errors') as $e)<li><span class="font-mono text-xs">Baris {{ $e['line'] }}</span> · {{ $e['message'] }}</li>@endforeach
        </ul>
        @if(session('import_error_total') > count(session('import_errors')))<p class="text-xs text-muted mt-2">Hanya 30 masalah pertama ditampilkan. Perbaiki lalu unggah lagi.</p>@endif
    </div>
@endif

<div class="grid lg:grid-cols-[1fr_360px] gap-6 items-start">
    <form method="POST" action="{{ route('admin.schedules.import.store') }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-line p-6 flex flex-col gap-5">@csrf
        <label class="flex flex-col gap-1.5 text-[13px] font-medium">File CSV
            <input type="file" name="file" accept=".csv,text/csv,text/plain" required class="text-sm font-normal file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:text-black file:font-semibold file:px-3 file:py-2"></label>
        <label class="flex flex-col gap-1.5 text-[13px] font-medium">Semester
            <input name="semester" value="{{ old('semester', $defaultSemester) }}" required maxlength="50" class="{{ $field }}"></label>
        <label class="flex items-start gap-2 text-[13px]"><input type="checkbox" name="replace" value="1" @checked(old('replace')) class="size-4 accent-black mt-0.5">
            <span><span class="font-medium">Ganti seluruh jadwal semester ini</span><br><span class="text-muted">Jadwal lama pada semester yang sama dihapus dulu, termasuk catatan pertemuan yang dibatalkan. Tanpa centang, baris yang sama diperbarui dan baris baru ditambahkan.</span></span></label>
        <div class="flex items-center gap-3">
            <button class="rounded-lg bg-brand text-black text-sm font-semibold px-4 py-3 hover:opacity-90">Impor jadwal</button>
            <a href="{{ route('admin.schedules.import.template') }}" class="text-[13px] font-semibold">Unduh templat CSV</a>
        </div>
    </form>

    <div class="flex flex-col gap-4">
        <div class="bg-white rounded-xl border border-line p-5 text-sm flex flex-col gap-2">
            <span class="self-start font-mono text-[11px] font-medium bg-brand-soft px-2 py-1">// FORMAT CSV</span>
            <p>Baris pertama berisi nama kolom:</p>
            <p class="font-mono text-xs break-words">{{ implode(', ', $columns) }}</p>
            <ul class="text-muted text-[13px] list-disc pl-4 flex flex-col gap-1">
                <li><code>hari</code>: Senin sampai Minggu, atau angka 1 sampai 7</li>
                <li><code>sesi_awal</code>, <code>sesi_akhir</code>: kode sesi (S1 sampai S4, SR1, SR2). <code>sesi_akhir</code> boleh dikosongkan bila hanya satu sesi</li>
                <li><code>ruangan</code>: harus sama dengan nama di Kelola Ruangan</li>
                <li>Pemisah koma atau titik koma; maksimal 500 baris, 1 MB</li>
            </ul>
            <p class="text-xs text-muted">Bila ada satu baris yang salah atau dua kelas bentrok di ruangan yang sama, tidak ada yang diimpor dan daftar masalahnya ditampilkan.</p>
        </div>
        <div class="bg-white rounded-xl border border-line p-5 text-sm">
            <div class="font-semibold mb-2">Jadwal tersimpan</div>
            @forelse($semesters as $name => $total)
                <div class="flex justify-between py-1.5 border-t border-line first:border-t-0"><span>{{ $name }}</span><span class="font-semibold">{{ $total }} baris</span></div>
            @empty
                <p class="text-muted">Belum ada jadwal.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
