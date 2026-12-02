<?php

namespace App\Services;

use App\Models\Room;
use App\Models\Schedule;
use App\Models\TimeSlot;
use App\Support\ScheduleCsvParser;
use Illuminate\Support\Facades\DB;

/** F-09: impor jadwal kuliah tetap per semester dari CSV. Semua-atau-tidak; baris yang sama diperbarui, bukan digandakan. */
class ScheduleImportService
{
    /**
     * @return array{created: int, updated: int, deleted: int, errors: array<int, array{line: int, message: string}>}
     */
    public function import(string $csv, string $semester, bool $replace): array
    {
        $slots = TimeSlot::orderBy('start_time')->get()->keyBy('code');
        $slotTimes = $slots->map(fn (TimeSlot $s) => ['start' => substr($s->start_time, 0, 5), 'end' => substr($s->end_time, 0, 5)])->all();
        $rooms = Room::pluck('id', 'name')->all();

        $parsed = ScheduleCsvParser::parse($csv, $slotTimes, array_keys($rooms));
        if ($parsed['errors'] !== []) {
            return ['created' => 0, 'updated' => 0, 'deleted' => 0, 'errors' => $parsed['errors']];
        }

        return DB::transaction(function () use ($parsed, $semester, $replace, $slots, $rooms) {
            $deleted = $replace ? Schedule::where('semester', $semester)->delete() : 0;
            $created = $updated = 0;

            foreach ($parsed['rows'] as $r) {
                $schedule = Schedule::updateOrCreate(
                    [
                        'room_id' => $rooms[$r['room']],
                        'day_of_week' => $r['day'],
                        'start_slot_id' => $slots[$r['start']]->id,
                        'class_name' => $r['class'],
                    ],
                    [
                        'end_slot_id' => $slots[$r['end']]->id,
                        'course_name' => $r['course'],
                        'lecturer' => $r['lecturer'],
                        'semester' => $semester,
                    ],
                );
                $schedule->wasRecentlyCreated ? $created++ : $updated++;
            }

            return ['created' => $created, 'updated' => $updated, 'deleted' => $deleted, 'errors' => []];
        });
    }
}
