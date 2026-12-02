<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu pertemuan jadwal kuliah rutin yang dibatalkan pada tanggal tertentu (F-13). */
class ScheduleException extends Model
{
    protected $fillable = ['schedule_id', 'date', 'reason', 'created_by'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
}
