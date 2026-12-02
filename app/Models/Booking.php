<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
    ];

    /** Kunci => label tampilan. */
    public const PURPOSE_TYPES = [
        'kuliah_pengganti' => 'Kuliah Pengganti',
        'bimbingan' => 'Bimbingan',
        'seminar' => 'Seminar',
        'rapat' => 'Rapat',
        'acara' => 'Acara / Kegiatan',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'user_id', 'room_id', 'start_slot_id', 'end_slot_id', 'title', 'purpose',
        'purpose_type', 'permit_document', 'date', 'participants', 'status',
        'reject_reason', 'decision_source', 'decision_note', 'ai_summary', 'needs_attention', 'ai_suggestion',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'participants' => 'integer',
            'needs_attention' => 'boolean',
            'ai_suggestion' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
}
