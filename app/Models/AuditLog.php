<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Jejak audit: hanya bisa ditambah. Ubah dan hapus ditolak di tingkat aplikasi. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /** Kelompok aksi untuk penyaring di halaman admin: awalan => label. */
    public const GROUPS = [
        'auth' => 'Masuk / keluar',
        'booking' => 'Pemesanan',
        'permit' => 'Dokumen izin',
        'user' => 'Pengguna',
        'room' => 'Ruangan & fasilitas',
        'schedule' => 'Jadwal & laporan',
    ];

    protected $fillable = ['user_id', 'actor_name', 'actor_role', 'action', 'subject_type', 'subject_id', 'description', 'ip_address'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Jejak audit tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Jejak audit tidak boleh dihapus.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
