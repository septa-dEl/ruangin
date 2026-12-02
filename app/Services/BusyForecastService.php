<?php

namespace App\Services;

use App\Support\Clock;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\TimeSlot;
use App\Support\BookingRules;
use App\Support\BusyPredictor;
use Carbon\CarbonImmutable;

/**
 * Prediksi keramaian (tanpa API): jadwal kuliah tetap + rata-rata pemesanan disetujui 8 minggu terakhir,
 * dihitung per hari kerja dan sesi, lalu diurutkan oleh BusyPredictor.
 */
class BusyForecastService
{
    private const WEEKS = 8;
    private const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat'];

    /** @return array{peaks: array<int, array<string, mixed>>, quiet: array<int, array<string, mixed>>} */
    public function forecast(): array
    {
        $slots = TimeSlot::orderBy('start_time')->get();
        $roomCount = Room::where('is_active', true)->count();
        $index = $slots->pluck('id')->values()->flip()->all(); // slot_id => urutan
        $ids = $slots->pluck('id')->all();

        $load = [];
        $add = function (int $day, int $startId, int $endId, float $weight) use (&$load, $ids, $index) {
            for ($i = $index[$startId] ?? 0; $i <= ($index[$endId] ?? -1); $i++) {
                $load[$day][$ids[$i]] = ($load[$day][$ids[$i]] ?? 0.0) + $weight;
            }
        };

        foreach (Schedule::all() as $s) {
            $add((int) $s->day_of_week, $s->start_slot_id, $s->end_slot_id, 1.0);
        }

        $today = Clock::now();
        $history = Booking::where('status', Booking::STATUS_APPROVED)
            ->whereBetween('date', [$today->subWeeks(self::WEEKS)->toDateString(), $today->subDay()->toDateString()])
            ->get();
        foreach ($history as $b) {
            $add(BookingRules::isoDayOfWeek($b->date->toDateString()), $b->start_slot_id, $b->end_slot_id, 1 / self::WEEKS);
        }

        $cells = BusyPredictor::cells($load, array_keys(self::DAYS), $ids, $roomCount);
        $labels = $slots->mapWithKeys(fn (TimeSlot $s) => [$s->id => $s->label . ' (' . substr($s->start_time, 0, 5) . '-' . substr($s->end_time, 0, 5) . ')'])->all();
        $decorate = fn (array $c) => $c + ['day_name' => self::DAYS[$c['day']], 'slot_label' => $labels[$c['slot_id']] ?? '', 'percent' => (int) round($c['ratio'] * 100)];

        return [
            'peaks' => array_map($decorate, BusyPredictor::peaks($cells, 3)),
            'quiet' => array_map($decorate, BusyPredictor::quietest($cells, 2)),
        ];
    }
}
