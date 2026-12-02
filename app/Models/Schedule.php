<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    protected $fillable = [
        'room_id', 'start_slot_id', 'end_slot_id', 'course_name',
        'class_name', 'lecturer', 'day_of_week', 'semester',
    ];

    protected function casts(): array
    {
        return ['day_of_week' => 'integer'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function startSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class, 'start_slot_id');
    }

    public function endSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class, 'end_slot_id');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ScheduleException::class);
    }

    /** Hanya jadwal yang pertemuannya tidak dibatalkan pada tanggal Y-m-d tersebut. */
    public function scopeActiveOn(Builder $query, string $date): Builder
    {
        return $query->whereDoesntHave('exceptions', fn ($q) => $q->whereDate('date', $date));
    }

    /**
     * Jadwal milik dosen: nama di jadwal sama persis dengan nama akun, atau nama akun diikuti koma dan gelar
     * ("Gunawan Raharjo, M.Kom"). Awalan saja tidak cukup: akun "Sri" tidak boleh memiliki jadwal "Sri Wahyuni".
     * Karakter khusus LIKE di nama akun di-escape.
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        $name = trim((string) preg_replace('/\s+/', ' ', $user->name));
        if ($name === '') {
            return $query->whereRaw('1 = 0');
        }
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $name);

        return $query->where(fn (Builder $q) => $q->where('lecturer', $name)->orWhereRaw("lecturer LIKE ? ESCAPE '!'", [$escaped . ',%']));
    }
}
