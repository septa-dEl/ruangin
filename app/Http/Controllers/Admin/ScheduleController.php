<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\TimeSlot;
use App\Support\Audit;
use App\Support\BookingRules;
use App\Support\Input;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** CRUD jadwal kuliah tetap satu per satu (pelengkap impor CSV). Bentrok dengan jadwal lain di ruang dan hari yang sama ditolak. */
class ScheduleController extends Controller
{
    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public function index(Request $request): View
    {
        $q = mb_substr(Input::text($request, 'q'), 0, 100);
        $room = (int) Input::text($request, 'room');
        $day = (int) Input::text($request, 'day');
        $semester = mb_substr(Input::text($request, 'semester'), 0, 50);
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($q)) . '%';

        $schedules = Schedule::query()
            ->with(['room.building', 'startSlot', 'endSlot'])
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->whereRaw("LOWER(course_name) LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("LOWER(lecturer) LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("LOWER(class_name) LIKE ? ESCAPE '!'", [$like])))
            ->when($room > 0, fn ($query) => $query->where('room_id', $room))
            ->when(isset(self::DAYS[$day]), fn ($query) => $query->where('day_of_week', $day))
            ->when($semester !== '', fn ($query) => $query->where('semester', $semester))
            ->orderBy('day_of_week')->orderBy('start_slot_id')->orderBy('room_id')
            ->paginate(20)->withQueryString();

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'rooms' => Room::orderBy('name')->get(),
            'semesters' => Schedule::distinct()->orderByDesc('semester')->pluck('semester'),
            'filters' => compact('q', 'room', 'day', 'semester'),
            'days' => self::DAYS,
        ]);
    }

    public function create(): View
    {
        $blank = new Schedule(['semester' => Schedule::latest('id')->value('semester') ?? '2026/2027 Gasal', 'day_of_week' => 1]);

        return view('admin.schedules.form', $this->formData($blank));
    }

    public function store(Request $request): RedirectResponse
    {
        $schedule = Schedule::create($this->validated($request, null));
        Audit::log('schedule.created', "Jadwal {$schedule->course_name} ({$schedule->class_name}) ditambahkan.", $schedule);

        return redirect()->route('admin.schedules.index')->with('status', 'Jadwal ditambahkan.');
    }

    public function edit(Schedule $schedule): View
    {
        return view('admin.schedules.form', $this->formData($schedule));
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $schedule->update($this->validated($request, $schedule));
        Audit::log('schedule.updated', "Jadwal {$schedule->course_name} ({$schedule->class_name}) diperbarui.", $schedule);

        return redirect()->route('admin.schedules.index')->with('status', 'Jadwal diperbarui.');
    }

    /** Pembatalan per tanggal ikut terhapus (cascade); pemesanan tidak terpengaruh. */
    public function destroy(Schedule $schedule): RedirectResponse
    {
        Audit::log('schedule.deleted', "Jadwal {$schedule->course_name} ({$schedule->class_name}) dihapus.", $schedule);
        $schedule->delete();

        return redirect()->route('admin.schedules.index')->with('status', 'Jadwal dihapus.');
    }

    /** @return array<string, mixed> */
    private function formData(Schedule $schedule): array
    {
        return [
            'schedule' => $schedule,
            'rooms' => Room::with('building')->orderBy('name')->get(),
            'slots' => TimeSlot::orderBy('start_time')->get(),
            'days' => self::DAYS,
        ];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Schedule $schedule): array
    {
        foreach (['course_name', 'class_name', 'lecturer', 'semester'] as $f) {
            $request->merge([$f => trim((string) preg_replace('/\s+/u', ' ', (string) $request->input($f)))]);
        }

        $d = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'day_of_week' => ['required', 'integer', Rule::in(array_keys(self::DAYS))],
            'start_slot_id' => ['required', 'integer', 'exists:time_slots,id'],
            'end_slot_id' => ['required', 'integer', 'exists:time_slots,id'],
            'course_name' => ['required', 'string', 'max:150'],
            'class_name' => ['required', 'string', 'max:50'],
            'lecturer' => ['required', 'string', 'max:150'],
            'semester' => ['required', 'string', 'max:50'],
        ], [
            'room_id.exists' => 'Ruangan tidak ditemukan.', 'day_of_week.in' => 'Hari tidak valid.',
            'course_name.required' => 'Nama mata kuliah wajib diisi.', 'class_name.required' => 'Kelas wajib diisi.',
            'lecturer.required' => 'Nama dosen wajib diisi.', 'semester.required' => 'Semester wajib diisi.',
        ]);

        $start = TimeSlot::findOrFail($d['start_slot_id']);
        $end = TimeSlot::findOrFail($d['end_slot_id']);
        try {
            [$from, $to] = BookingRules::rangeFromSlots($start->only('start_time', 'end_time'), $end->only('start_time', 'end_time'));
        } catch (\InvalidArgumentException) {
            $this->fail('end_slot_id', 'Sesi akhir harus berakhir setelah sesi awal dimulai.');
        }

        $clash = Schedule::with(['startSlot', 'endSlot'])
            ->where('room_id', $d['room_id'])->where('day_of_week', $d['day_of_week'])->where('semester', $d['semester'])
            ->when($schedule, fn ($q) => $q->where('id', '!=', $schedule->id))->get()
            ->first(fn (Schedule $s) => BookingRules::overlaps($from, $to, $s->startSlot->start_time, $s->endSlot->end_time));
        if ($clash) {
            $this->fail('room_id', "Bentrok dengan jadwal {$clash->course_name} ({$clash->class_name}) pukul "
                . substr($clash->startSlot->start_time, 0, 5) . '-' . substr($clash->endSlot->end_time, 0, 5) . ' di ruangan dan hari yang sama.');
        }

        return $d;
    }

    private function fail(string $field, string $message): never
    {
        throw \Illuminate\Validation\ValidationException::withMessages([$field => $message]);
    }
}
