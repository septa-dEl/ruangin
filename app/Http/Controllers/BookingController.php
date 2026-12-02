<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Input;
use App\Support\PurposeCheck;
use App\Exceptions\BookingConflictException;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Services\AiSchedulerService;
use App\Services\BookingService;
use Throwable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pemesanan oleh mahasiswa dan dosen: ajukan (F-05), riwayat dan status (F-08), batalkan. */
class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly AiSchedulerService $ai,
    )
    {
    }

    public function index(Request $request): View
    {
        $status = Input::text($request, 'status');

        $bookings = $request->user()->bookings()
            ->with(['room.building', 'startSlot', 'endSlot'])
            ->when(in_array($status, Booking::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->latest('date')->latest('id')
            ->paginate(15)->withQueryString();

        return view('bookings.index', ['bookings' => $bookings, 'status' => $status]);
    }

    public function create(Request $request): View
    {
        return view('bookings.create', [
            'rooms' => Room::with('building')->where('is_active', true)->orderBy('name')->get(),
            'slots' => TimeSlot::orderBy('start_time')->get(),
            'purposeTypes' => Booking::PURPOSE_TYPES,
            'selectedRoom' => $request->integer('room_id') ?: null,
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        try {
            $booking = $this->bookings->create(
                $request->user(),
                $request->safe()->except('permit_document'),
                $request->file('permit_document'),
            );
        } catch (BookingConflictException $e) {
            return back()->withInput()
                ->with('conflicts', $e->conflicts())
                ->with('suggestions', $this->suggestionsFor($request))
                ->withErrors(['room_id' => $e->getMessage()]);
        }

        // Validator AI sudah memutuskan; yang ditolak tetap tersimpan sebagai riwayat dengan alasannya.
        if ($booking->status === Booking::STATUS_REJECTED) {
            return redirect()->route('bookings.index')->withErrors(['booking' => 'Pemesanan ditolak otomatis: ' . $booking->reject_reason]);
        }

        if ($booking->status === Booking::STATUS_PENDING) {
            return redirect()->route('bookings.index')->with('status', 'Pengajuan lolos pemeriksaan AI. Karena di luar hari kuliah, pemesanan menunggu persetujuan admin.');
        }

        return redirect()->route('bookings.index')->with('status', 'Pemesanan disetujui otomatis oleh validator AI.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('cancel', $booking);
        try {
            $this->bookings->cancel($booking);
        } catch (\DomainException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('status', 'Pemesanan dibatalkan.');
    }

    public function edit(Booking $booking): View
    {
        $this->authorize('update', $booking);

        return view('bookings.edit', ['booking' => $booking->load(['room.building', 'startSlot', 'endSlot']), 'purposeTypes' => Booking::PURPOSE_TYPES]);
    }

    /** Hanya judul, keperluan, dan jumlah peserta; ruangan/waktu tidak diubah (batalkan lalu pesan ulang). */
    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('update', $booking);
        $request->merge([
            'title' => trim((string) preg_replace('/\s+/u', ' ', (string) $request->input('title'))),
            'purpose' => trim((string) $request->input('purpose')),
        ]);
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'purpose' => ['required', 'string', 'min:5', 'max:1000'],
            'participants' => ['required', 'integer', 'min:1', 'max:1000'],
        ], [
            'title.min' => 'Judul kegiatan minimal 3 karakter.',
            'purpose.min' => 'Keperluan minimal 5 karakter.',
        ]);

        if ($data['participants'] > $booking->room->capacity) {
            return back()->withInput()->withErrors(['participants' => "Jumlah peserta melebihi kapasitas ruangan ({$booking->room->capacity} orang)."]);
        }
        if (PurposeCheck::looksMeaningless($data['purpose']) || PurposeCheck::looksMeaningless($data['title'])) {
            return back()->withInput()->withErrors(['purpose' => 'Judul atau keperluan tampak asal ketik. Jelaskan kegiatannya dengan kalimat yang jelas.']);
        }

        // Ringkasan AI lama tidak berlaku lagi untuk teks yang berubah.
        $booking->update($data + ($booking->status === Booking::STATUS_PENDING ? ['ai_summary' => null] : []));
        Audit::log('booking.updated', "Pemesanan #{$booking->id} diubah oleh pemilik.", $booking);

        return redirect()->route('bookings.index')->with('status', 'Pemesanan diperbarui.');
    }

    /** Saran AI saat bentrok (F-10). Gagal = tanpa saran, pemesanan tetap bisa diubah manual (NF-06). */
    private function suggestionsFor(StoreBookingRequest $request): array
    {
        try {
            return $this->ai->suggestAlternatives($request->safe()->only([
                'room_id', 'start_slot_id', 'end_slot_id', 'date', 'participants',
            ]));
        } catch (Throwable $e) {
            report($e);

            return [];
        }
    }
}
