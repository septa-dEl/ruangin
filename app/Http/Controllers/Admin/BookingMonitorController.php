<?php

namespace App\Http\Controllers\Admin;

use App\Services\BookingBrief;
use App\Support\Input;
use App\Http\Controllers\Controller;
use App\Exceptions\BookingConflictException;
use App\Models\Booking;
use App\Services\BookingService;
use App\Support\Audit;
use App\Support\Clock;
use App\Support\PermitVault;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pemantauan pemesanan (read-only). Keputusan setujui/tolak diambil validator AI (BookingValidator);
 * admin hanya melihat hasilnya, termasuk pemesanan yang ditandai "perlu perhatian", dan dokumen izin.
 */
class BookingMonitorController extends Controller
{
    public const FILTER_ATTENTION = 'perhatian';

    public function __construct(private readonly BookingService $bookings)
    {
    }

    public function index(Request $request): View
    {
        $filter = Input::text($request, 'status');
        $now = Clock::now();

        $bookings = Booking::query()
            ->with(['user', 'room.building', 'startSlot', 'endSlot'])
            ->when($filter === self::FILTER_ATTENTION, fn ($q) => $q->where('needs_attention', true)->where('status', Booking::STATUS_APPROVED))
            ->when(in_array($filter, Booking::STATUSES, true), fn ($q) => $q->where('status', $filter))
            ->latest('id')
            ->paginate(20)->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'briefs' => app(BookingBrief::class)->forPending($bookings->getCollection()),
            'filter' => $filter,
            'pendingCount' => Booking::where('status', Booking::STATUS_PENDING)->count(),
            'stats' => [
                'decided_today' => Booking::whereNotNull('decision_source')->where('created_at', '>=', $now->startOfDay()->utc())->count(),
                'rejected_month' => Booking::whereNotNull('decision_source')->where('status', Booking::STATUS_REJECTED)
                    ->where('created_at', '>=', $now->startOfMonth()->utc())->count(),
                'attention' => Booking::where('needs_attention', true)->where('status', Booking::STATUS_APPROVED)
                    ->where('date', '>=', $now->toDateString())->count(),
            ],
        ]);
    }

    /** Hanya pengajuan di luar hari kuliah yang menunggu; selebihnya sudah diputuskan validator AI. */
    public function approve(Booking $booking): RedirectResponse
    {
        if ($booking->date->toDateString() < Clock::today()) {
            return back()->withErrors(['booking' => 'Tanggal pemesanan sudah lewat; pengajuan ini tidak bisa disetujui lagi. Tolak atau biarkan sebagai riwayat.']);
        }

        try {
            $this->bookings->approve($booking);
        } catch (BookingConflictException $e) {
            return back()->withErrors(['booking' => 'Tidak bisa disetujui: ' . $e->getMessage()]);
        } catch (\DomainException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('status', 'Pemesanan disetujui.');
    }

    /** Hanya riwayat ditolak/dibatalkan yang boleh dihapus; yang aktif harus ditolak/dibatalkan dulu. */
    public function destroy(Booking $booking): RedirectResponse
    {
        if (! in_array($booking->status, [Booking::STATUS_REJECTED, Booking::STATUS_CANCELLED], true)) {
            return back()->withErrors(['booking' => 'Hanya pemesanan berstatus ditolak atau dibatalkan yang bisa dihapus.']);
        }

        Audit::log('booking.deleted', "Admin menghapus riwayat pemesanan #{$booking->id} ({$booking->status}).", $booking);
        PermitVault::delete($booking->permit_document);
        $booking->delete();

        return back()->with('status', 'Riwayat pemesanan dihapus.');
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']], ['reason.required' => 'Alasan penolakan wajib diisi.']);

        try {
            $this->bookings->reject($booking, $data['reason']);
        } catch (\DomainException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('status', 'Pemesanan ditolak.');
    }

    public function permit(Booking $booking): StreamedResponse
    {
        $this->authorize('viewPermit', $booking);
        abort_unless(PermitVault::exists($booking->permit_document), 404);

        Audit::log('permit.viewed', "Dokumen izin pemesanan #{$booking->id} dibuka.", $booking);

        return PermitVault::download($booking->permit_document, 'izin-pemesanan-' . $booking->id);
    }
}
