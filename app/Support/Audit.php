<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pencatat jejak audit. Tidak pernah mencatat kata sandi, isi dokumen, atau teks bebas pengguna yang panjang,
 * dan kegagalan mencatat tidak boleh menggagalkan aksi yang sedang berjalan.
 */
final class Audit
{
    public static function log(string $action, string $description, ?Model $subject = null, ?User $actor = null): void
    {
        try {
            $actor ??= auth()->user();
            AuditLog::create([
                'user_id' => $actor?->id,
                'actor_name' => $actor ? mb_substr($actor->name, 0, 100) : null,
                'actor_role' => $actor?->role,
                'action' => $action,
                'subject_type' => $subject ? mb_strtolower(class_basename($subject)) : null,
                'subject_id' => $subject?->getKey(),
                'description' => mb_substr(trim((string) preg_replace('/\s+/u', ' ', $description)), 0, 255),
                'ip_address' => request()?->ip(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Jejak audit gagal dicatat: ' . $e->getMessage());
        }
    }
}
