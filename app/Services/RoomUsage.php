<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Schedule;
use App\Models\TimeSlot;
use App\Support\BookingRules;

/**
 * Satu-satunya tempat yang menjawab "ruangan mana terpakai pada tanggal ini dan oleh apa".
 * Dipakai deteksi bentrok, saran AI, penjadwalan otomatis, pantauan, dan kalender,
 * sehingga aturannya (kuliah yang dibatalkan dosen tidak dihitung, status mana yang
 * memblokir ruangan) tidak bisa berbeda antar fitur.
 *
 * @phpstan-type Usage array{room_id: int, kind: string, status: ?string, title: string, class: ?string, lecturer: ?string, user: ?string, booking_id: ?int, start: string, end: string}
 */
class RoomUsage
{
    /** Status pemesanan yang memblokir ruangan saat memeriksa bentrok. */
    public const BLOCKING = [Booking::STATUS_PENDING, Booking::STATUS_APPROVED];

    public const KIND_SCHEDULE = 'schedule';
    public const KIND_BOOKING = 'booking';

    /**
     * @param array<int, string> $statuses status pemesanan yang dihitung
     * @return array<int, array<string, mixed>> daftar pemakaian (lihat Usage)
     */
    public function on(string $date, ?int $roomId = null, array $statuses = self::BLOCKING, ?int $ignoreBookingId = null): array
    {
        $usages = [];

        $schedules = Schedule::query()->activeOn($date)
            ->with(['startSlot', 'endSlot'])
            ->where('day_of_week', BookingRules::isoDayOfWeek($date))
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->get();
        foreach ($schedules as $s) {
            [$start, $end] = $this->range($s->startSlot, $s->endSlot);
            $usages[] = [
                'room_id' => $s->room_id, 'kind' => self::KIND_SCHEDULE, 'status' => null,
                'title' => $s->course_name, 'class' => $s->class_name, 'lecturer' => $s->lecturer,
                'user' => null, 'booking_id' => null, 'start' => $start, 'end' => $end,
            ];
        }

        $bookings = Booking::query()
            ->with(['startSlot', 'endSlot', 'user'])
            ->whereDate('date', $date)
            ->whereIn('status', $statuses)
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->get();
        foreach ($bookings as $b) {
            [$start, $end] = $this->range($b->startSlot, $b->endSlot);
            $usages[] = [
                'room_id' => $b->room_id, 'kind' => self::KIND_BOOKING, 'status' => $b->status,
                'title' => $b->title, 'class' => null, 'lecturer' => null,
                'user' => $b->user?->name, 'booking_id' => $b->id, 'start' => $start, 'end' => $end,
            ];
        }

        return $usages;
    }

    /** @return array<int, array<int, array{0: string, 1: string}>> room_id => daftar [mulai, selesai] */
    public function busyMap(string $date): array
    {
        $map = [];
        foreach ($this->on($date) as $u) {
            $map[$u['room_id']][] = [$u['start'], $u['end']];
        }

        return $map;
    }

    /** @return array{0: string, 1: string} */
    private function range(TimeSlot $start, TimeSlot $end): array
    {
        return BookingRules::rangeFromSlots(
            ['start_time' => $start->start_time, 'end_time' => $start->end_time],
            ['start_time' => $end->start_time, 'end_time' => $end->end_time],
        );
    }
}
