<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Room;
use App\Support\RoomStatus;
use Carbon\CarbonInterface;

/** Pantauan ruangan: ruangan mana yang sedang dipakai sekarang, oleh siapa, dan sampai kapan. */
class RoomMonitorService
{
    public function __construct(private readonly RoomUsage $usage = new RoomUsage())
    {
    }

    /**
     * @return array{time: string, date: string, rooms: array<int, array<string, mixed>>}
     */
    public function snapshot(CarbonInterface $now): array
    {
        $date = $now->toDateString();
        $hi = $now->format('H:i');

        // Hanya pemesanan yang sudah disetujui yang dianggap memakai ruangan.
        $intervals = [];
        foreach ($this->usage->on($date, null, [Booking::STATUS_APPROVED]) as $u) {
            $isClass = $u['kind'] === RoomUsage::KIND_SCHEDULE;
            $intervals[$u['room_id']][] = [
                $u['start'], $u['end'],
                $isClass ? "{$u['title']} ({$u['class']}) - {$u['lecturer']}" : "{$u['title']} - {$u['user']}",
                $isClass ? 'kuliah' : 'pemesanan',
            ];
        }

        $rooms = Room::with('building')->where('is_active', true)->orderBy('name')->get()
            ->map(fn (Room $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'building' => $r->building->name,
                'capacity' => $r->capacity,
            ] + RoomStatus::at($hi, $intervals[$r->id] ?? []))
            ->all();

        return ['time' => $now->format('H:i:s'), 'date' => $date, 'rooms' => $rooms];
    }
}
