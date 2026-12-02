<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Penyimpanan dokumen izin terenkripsi. Dokumen memuat data pribadi dan surat resmi, jadi di disk hanya
 * tersimpan ciphertext (APP_KEY, AES-256) dengan nama acak; isinya baru dibuka saat pemilik atau admin
 * mengunduh lewat Policy. Simpan cadangan APP_KEY: tanpa kunci itu dokumen tidak bisa dibuka lagi.
 */
final class PermitVault
{
    private const DISK = 'local';
    private const TYPES = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'];

    public static function store(UploadedFile $file): string
    {
        $ext = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension()));
        $ext = match ($ext) { 'jpeg', 'jpe' => 'jpg', default => $ext };
        if (!isset(self::TYPES[$ext])) {
            throw new \InvalidArgumentException('Jenis dokumen izin tidak didukung.');
        }

        $path = 'permits/' . Str::uuid() . '.' . $ext . '.enc';
        Storage::disk(self::DISK)->put($path, Crypt::encryptString((string) file_get_contents($file->getRealPath())));

        return $path;
    }

    public static function exists(?string $path): bool
    {
        return $path !== null && $path !== '' && Storage::disk(self::DISK)->exists($path);
    }

    /** Hapus dokumen; hanya path di bawah permits/ yang boleh disentuh. */
    public static function delete(?string $path): void
    {
        if ($path !== null && str_starts_with($path, 'permits/') && !str_contains($path, '..')) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /** Dokumen lama yang tersimpan tanpa enkripsi (sebelum fitur ini) tetap bisa dibuka. */
    public static function download(string $path, string $name): StreamedResponse
    {
        $encrypted = str_ends_with($path, '.enc');
        $ext = strtolower(pathinfo($encrypted ? substr($path, 0, -4) : $path, PATHINFO_EXTENSION));
        $type = self::TYPES[$ext] ?? 'application/octet-stream';
        $raw = (string) Storage::disk(self::DISK)->get($path);
        $content = $encrypted ? Crypt::decryptString($raw) : $raw;

        return response()->streamDownload(
            fn () => print($content),
            $name . '.' . ($ext ?: 'bin'),
            ['Content-Type' => $type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'],
        );
    }
}
