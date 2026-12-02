<?php

namespace App\Http\Controllers\Admin;

use App\Support\Audit;
use App\Support\Clock;
use App\Exceptions\BookingConflictException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\AiSchedulerService;
use App\Services\BookingService;
use App\Support\AutoScheduler;
use App\Support\BookingRules;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** F-11: admin menyusun banyak kegiatan sekaligus; sistem menempatkannya tanpa bentrok, admin meninjau lalu menyimpan. */
class AutoScheduleController extends Controller
{
    private const SESSION_KEY = 'autoschedule_plan';

    public function create(): View
    {
        return view('admin.autoschedule.index', ['plan' => session(self::SESSION_KEY)]);
    }

    public function preview(Request $request, AiSchedulerService $ai): RedirectResponse
    {
        $data = $request->validate([
            'activities' => ['required', 'string', 'max:5000'],
            'from' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . Clock::today($request)],
            'days' => ['required', 'integer', 'min:1', 'max:14'],
            'purpose_type' => ['required', 'in:' . implode(',', array_keys(Booking::PURPOSE_TYPES))],
        ], ['activities.required' => 'Tulis minimal satu kegiatan.']);

        $parsed = AutoScheduler::parse($data['activities']);
        if ($parsed['errors'] !== [] || $parsed['activities'] === []) {
            return back()->withInput()->with('parse_errors', $parsed['errors'] ?: [['line' => 1, 'message' => 'Tidak ada kegiatan yang terbaca.']]);
        }

        // Hari Minggu dilewati; jendela pencarian = `days` hari kalender dari tanggal mulai.
        $busy = [];
        $start = CarbonImmutable::parse($data['from']);
        for ($i = 0; $i < (int) $data['days']; $i++) {
            $date = $start->addDays($i)->toDateString();
            if (BookingRules::isoDayOfWeek($date) !== 7) {
                $busy[$date] = $ai->busyMap($date);
            }
        }
        if ($busy === []) {
            return back()->withInput()->with('parse_errors', [['line' => 1, 'message' => 'Rentang tanggal hanya berisi hari Minggu.']]);
        }

        $plan = AutoScheduler::plan($parsed['activities'], $ai->roomsForRecommender(), $ai->slotsForRecommender(), $busy);
        $plan['purpose_type'] = $data['purpose_type'];
        $plan['slot_labels'] = collect($ai->slotsForRecommender())->pluck('label', 'id')->all();

        // put(), bukan flash: rencana harus tetap ada sampai admin menekan Simpan.
        $request->session()->put(self::SESSION_KEY, $plan);

        return redirect()->route('admin.autoschedule.index')->withInput();
    }

    public function store(Request $request, BookingService $bookings): RedirectResponse
    {
        $plan = $request->session()->pull(self::SESSION_KEY);
        if (!$plan || empty($plan['assigned'])) {
            return redirect()->route('admin.autoschedule.index')->withErrors(['plan' => 'Rencana sudah kedaluwarsa. Susun ulang.']);
        }

        // Cek ulang bentrok saat menyimpan: data bisa berubah sejak pratinjau.
        $saved = 0;
        $failed = [];
        foreach ($plan['assigned'] as $a) {
            try {
                // Pemesanan buatan admin langsung disetujui oleh BookingValidator (admin tidak menyetujui dirinya sendiri).
                $bookings->create($request->user(), [
                    'room_id' => $a['room_id'], 'start_slot_id' => $a['start_slot_id'], 'end_slot_id' => $a['end_slot_id'],
                    'date' => $a['date'], 'title' => $a['title'], 'purpose' => 'Dijadwalkan otomatis oleh admin (F-11).',
                    'purpose_type' => $plan['purpose_type'], 'participants' => $a['participants'],
                ]);
                $saved++;
            } catch (BookingConflictException) {
                $failed[] = $a['title'];
            }
        }

        Audit::log('schedule.autoscheduled', "Penjadwalan otomatis: {$saved} kegiatan disimpan, " . count($failed) . ' gagal.');
        $msg = "{$saved} kegiatan dijadwalkan.";
        if ($failed !== []) {
            $msg .= ' Gagal karena kini bentrok: ' . implode(', ', $failed) . '. Susun ulang yang gagal.';
        }

        return redirect()->route('admin.autoschedule.index')->with('status', $msg);
    }
}
