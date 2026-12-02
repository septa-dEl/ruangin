<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Clock;
use App\Models\Schedule;
use App\Models\ScheduleException;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** F-13: dosen (atau admin) membatalkan satu pertemuan kuliah rutin, misalnya karena dosen sakit. */
class ScheduleCancellationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tz = config('ruangin.timezone', 'Asia/Jakarta');
        $today = Clock::now()->startOfDay();

        $schedules = Schedule::query()
            ->with(['room.building', 'startSlot', 'endSlot'])
            ->when(!$user->isAdmin(), fn ($q) => $q->ownedBy($user))
            ->orderBy('day_of_week')->orderBy('start_slot_id')
            ->get();

        $cancelled = ScheduleException::query()
            ->with(['schedule.room', 'schedule.startSlot'])
            ->whereIn('schedule_id', $schedules->pluck('id'))
            ->whereDate('date', '>=', $today->toDateString())
            ->orderBy('date')
            ->get();
        $cancelledKeys = $cancelled->map(fn ($e) => $e->schedule_id . '|' . $e->date->toDateString())->all();

        // Empat pertemuan berikutnya per jadwal (hari ini ikut bila harinya sama).
        $options = [];
        foreach ($schedules as $s) {
            $d = $today;
            while ((int) $d->format('N') !== $s->day_of_week) {
                $d = $d->addDay();
            }
            for ($i = 0; $i < 4; $i++, $d = $d->addWeek()) {
                $options[$s->id][] = [
                    'date' => $d->toDateString(),
                    'label' => $d->locale('id')->translatedFormat('l, j M Y'),
                    'cancelled' => in_array($s->id . '|' . $d->toDateString(), $cancelledKeys, true),
                ];
            }
        }

        return view('schedules.index', compact('schedules', 'options', 'cancelled'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'schedule_id' => ['required', 'exists:schedules,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $schedule = Schedule::findOrFail($data['schedule_id']);
        $this->authorizeOwner($request, $schedule);

        $today = Clock::today();
        if ($data['date'] < $today) {
            return back()->withErrors(['date' => 'Tanggal pertemuan sudah lewat.']);
        }
        if ((int) CarbonImmutable::parse($data['date'])->format('N') !== $schedule->day_of_week) {
            return back()->withErrors(['date' => 'Tanggal tidak sesuai hari jadwal kuliah ini.']);
        }

        ScheduleException::firstOrCreate(
            ['schedule_id' => $schedule->id, 'date' => $data['date']],
            ['reason' => $data['reason'] ?? null, 'created_by' => $request->user()->id],
        );
        Audit::log('schedule.cancelled', "Pertemuan {$schedule->course_name} ({$schedule->class_name}) tanggal {$data['date']} dibatalkan.", $schedule);

        return back()->with('status', 'Pertemuan dibatalkan, ruangan kini kosong dan bisa dipesan.');
    }

    public function destroy(Request $request, ScheduleException $exception): RedirectResponse
    {
        $this->authorizeOwner($request, $exception->schedule);
        Audit::log('schedule.restored', "Pembatalan pertemuan tanggal {$exception->date->toDateString()} dipulihkan.", $exception->schedule);
        $exception->delete();

        return back()->with('status', 'Pembatalan dipulihkan, jadwal kuliah aktif kembali.');
    }

    private function authorizeOwner(Request $request, Schedule $schedule): void
    {
        $user = $request->user();
        abort_unless(
            $user->isAdmin() || Schedule::ownedBy($user)->whereKey($schedule->id)->exists(),
            403,
        );
    }
}
