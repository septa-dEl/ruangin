<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookingConflictException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Services\AiSchedulerService;
use Throwable;
use App\Services\BookingService;
use App\Support\BookingRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** F-07: persetujuan atau penolakan pemesanan, termasuk melihat dokumen izin. */
class BookingApprovalController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly AiSchedulerService $ai,
    ) {
    }

    public function index(Request $request): View
    {
        $status = $request->string('status', Booking::STATUS_PENDING)->toString();

        $bookings = Booking::query()
            ->with(['user', 'room.building', 'startSlot', 'endSlot'])
            ->when(in_array($status, Booking::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->orderBy('date')
            ->get();

        $stats = $this->stats();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'status' => $status,
            'stats' => $stats,
            'suggestions' => $this->suggestionsForConflicts($bookings, $stats['conflict_ids']),
        ]);
    }

    /**
     * Saran pengganti (F-10) untuk pengajuan yang bentrok, dihitung dengan aturan (tanpa LLM).
     * Dibatasi supaya halaman tetap ringan; kegagalan = tanpa saran, admin tetap bisa menyetujui atau menolak.
     *
     * @param \Illuminate\Support\Collection<int, Booking> $bookings
     * @return array<int, array<int, array<string, mixed>>> id pemesanan => daftar saran
     */
    private function suggestionsForConflicts($bookings, array $conflictIds): array
    {
        $out = [];
        foreach ($bookings->whereIn('id', $conflictIds)->take(10) as $b) {
            try {
                $out[$b->id] = $this->ai->suggestAlternatives([
                    'room_id' => $b->room_id, 'start_slot_id' => $b->start_slot_id, 'end_slot_id' => $b->end_slot_id,
                    'date' => $b->date->toDateString(), 'participants' => $b->participants,
                ]);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $out;
    }

    /** Pindahkan pengajuan menunggu ke ruangan atau sesi lain (dari saran AI). Status tetap menunggu. */
    public function move(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status !== Booking::STATUS_PENDING) {
            return back()->withErrors(['booking' => self::STALE]);
        }

        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'start_slot_id' => ['required', 'exists:time_slots,id'],
            'end_slot_id' => ['required', 'exists:time_slots,id'],
        ]);

        $room = Room::findOrFail($data['room_id']);
        $start = TimeSlot::findOrFail($data['start_slot_id']);
        $end = TimeSlot::findOrFail($data['end_slot_id']);

        if (!$room->is_active || $room->capacity < $booking->participants) {
            return back()->withErrors(['booking' => 'Ruangan pengganti tidak aktif atau kapasitasnya kurang.']);
        }
        if ($end->start_time < $start->start_time) {
            return back()->withErrors(['booking' => 'Sesi akhir tidak boleh lebih awal dari sesi awal.']);
        }
        if ($this->bookings->findConflicts($room->id, $booking->date->toDateString(), $start, $end, $booking->id) !== []) {
            return back()->withErrors(['booking' => 'Ruangan pengganti ternyata sudah terpakai pada waktu itu.']);
        }

        $booking->update($data);

        return back()->with('status', "Pemesanan dipindahkan ke {$room->name}. Setujui bila sudah sesuai.");
    }

    /** Angka ringkas di atas tabel; "bentrok" = pengajuan menunggu yang beririsan dengan pemesanan disetujui. */
    private function stats(): array
    {
        $tz = config('ruangin.timezone', 'Asia/Jakarta');
        $pending = Booking::with(['startSlot', 'endSlot'])->where('status', Booking::STATUS_PENDING)->get();
        $approved = Booking::with(['startSlot', 'endSlot'])->where('status', Booking::STATUS_APPROVED)
            ->whereIn('date', $pending->pluck('date')->unique())->get();

        $conflictIds = [];
        foreach ($pending as $p) {
            foreach ($approved as $a) {
                if ($a->room_id === $p->room_id && $a->date->equalTo($p->date)
                    && BookingRules::overlaps(
                        substr($p->startSlot->start_time, 0, 5), substr($p->endSlot->end_time, 0, 5),
                        substr($a->startSlot->start_time, 0, 5), substr($a->endSlot->end_time, 0, 5),
                    )) {
                    $conflictIds[] = $p->id;
                    break;
                }
            }
        }

        return [
            'pending' => $pending->count(),
            'approved_today' => Booking::where('status', Booking::STATUS_APPROVED)
                ->where('updated_at', '>=', now($tz)->startOfDay()->utc())->count(),
            'conflicts' => count($conflictIds),
            'conflict_ids' => $conflictIds,
        ];
    }

    private const STALE = 'Pemesanan ini sudah diproses atau dibatalkan pemesannya. Muat ulang halaman untuk melihat status terbaru.';

    public function approve(Booking $booking): RedirectResponse
    {
        if ($booking->status !== Booking::STATUS_PENDING) {
            return back()->withErrors(['booking' => self::STALE]);
        }

        try {
            $this->bookings->approve($booking);
        } catch (BookingConflictException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('status', 'Pemesanan disetujui.');
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status !== Booking::STATUS_PENDING) {
            return back()->withErrors(['booking' => self::STALE]);
        }

        $data = $request->validate(['reject_reason' => ['required', 'string', 'max:500']]);
        $this->bookings->reject($booking, $data['reject_reason']);

        return back()->with('status', 'Pemesanan ditolak.');
    }

    public function permit(Booking $booking): StreamedResponse
    {
        $this->authorize('viewPermit', $booking);
        abort_unless($booking->permit_document && Storage::disk('local')->exists($booking->permit_document), 404);

        return Storage::disk('local')->download($booking->permit_document);
    }
}
