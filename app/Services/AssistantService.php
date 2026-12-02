<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Support\RoomScorer;

/**
 * Asisten tanya-jawab di Beranda. LLM (atau aturan) hanya menentukan maksud dan parameter;
 * jawabannya selalu dihitung aplikasi dari data sendiri, LLM tidak menyentuh database.
 */
class AssistantService
{
    private const STATUS_LABELS = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'];

    public function __construct(private readonly AiSchedulerService $ai)
    {
    }

    /** @return array{text: string, items: array<int, array{title: string, meta: string}>, link: ?string, source: string} */
    public function answer(User $user, string $question): array
    {
        $q = $this->ai->classify($question);

        $result = match ($q['intent']) {
            'free_rooms' => $this->freeRooms($q),
            'my_bookings' => $this->myBookings($user, $q['status']),
            default => [
                'text' => 'Aku bisa mencari ruangan kosong atau menampilkan pemesananmu. Coba: "ruang untuk 30 orang Kamis sore dengan Smart TV" atau "pemesananku yang masih menunggu".',
                'items' => [],
                'link' => null,
            ],
        };

        return $result + ['source' => $q['source']];
    }

    /** @param array<string, mixed> $q */
    private function freeRooms(array $q): array
    {
        if ($q['date'] === null || $q['slot_codes'] === []) {
            return ['text' => 'Sebutkan juga hari dan waktunya (mis. "Kamis sore" atau "besok sesi 2") supaya bisa kucek ketersediaannya.', 'items' => [], 'link' => null];
        }

        $availability = $this->ai->availability($q) ?? [];
        $need = ['capacity' => $q['capacity'], 'facilities' => $q['facilities']];

        $rooms = Room::with(['building', 'facilities'])->where('is_active', true)
            ->when($q['capacity'], fn ($query, $c) => $query->where('capacity', '>=', $c))
            ->get()
            ->filter(fn (Room $r) => ($availability[$r->id] ?? false)
                && array_diff($q['facilities'], $r->facilities->map(fn ($f) => mb_strtolower($f->name))->all()) === [])
            ->map(fn (Room $r) => [
                'room' => $r,
                'score' => RoomScorer::score(['capacity' => $r->capacity, 'facilities' => $r->facilities->pluck('name')->all()], $need, true) ?? 0,
            ])
            ->sortByDesc('score')->values();

        $when = \Carbon\Carbon::parse($q['date'])->locale('id')->translatedFormat('l, j M Y') . ' (' . implode(', ', $q['slot_codes']) . ')';
        $link = route('rooms.index', array_filter(['date' => $q['date'], 'slot' => $q['slot_codes'][0], 'capacity' => $q['capacity']]));

        if ($rooms->isEmpty()) {
            return ['text' => "Tidak ada ruangan kosong yang cocok pada {$when}. Coba ganti waktu atau kurangi fasilitas.", 'items' => [], 'link' => $link];
        }

        return [
            'text' => "{$rooms->count()} ruangan kosong yang cocok pada {$when}:",
            'items' => $rooms->take(5)->map(fn ($r) => [
                'title' => $r['room']->name,
                'meta' => $r['room']->building->name . ' · ' . $r['room']->capacity . ' orang · ' . RoomScorer::label($r['score']),
            ])->all(),
            'link' => $link,
        ];
    }

    private function myBookings(User $user, ?string $status): array
    {
        $query = $user->bookings()->with(['room', 'startSlot'])
            ->when($status, fn ($q, $s) => $q->where('status', $s));

        $total = (clone $query)->count();
        $label = $status ? mb_strtolower(self::STATUS_LABELS[$status]) : 'semua status';

        if ($total === 0) {
            return ['text' => "Belum ada pemesanan dengan status {$label}.", 'items' => [], 'link' => route('bookings.index')];
        }

        return [
            'text' => "Kamu punya {$total} pemesanan ({$label}). Yang terbaru:",
            'items' => $query->latest('date')->limit(5)->get()->map(fn (Booking $b) => [
                'title' => $b->title,
                'meta' => $b->room->name . ' · ' . $b->date->locale('id')->translatedFormat('j M Y') . ' · ' . self::STATUS_LABELS[$b->status],
            ])->all(),
            'link' => route('bookings.index', $status ? ['status' => $status] : []),
        ];
    }
}
