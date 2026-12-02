<?php

namespace App\Services;

use App\Exceptions\BookingConflictException;
use App\Models\Booking;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Models\User;
use App\Support\Audit;
use App\Support\BookingRules;
use App\Support\PermitVault;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Logika bisnis pemesanan ruangan: deteksi bentrok (F-06) dan penyimpanan
 * pemesanan yang aman dari dua permintaan bersamaan (NF-07).
 */
class BookingService
{
    /** Nilai decision_source untuk keputusan manual admin (validator memakai 'rules' atau 'llm'). */
    public const DECIDED_BY_ADMIN = 'admin';

    public function __construct(
        private readonly RoomUsage $usage = new RoomUsage(),
        private readonly ?BookingValidator $validator = null,
    ) {
    }

    /**
     * Cari semua bentrok untuk satu ruangan pada tanggal dan rentang sesi tertentu.
     * Pembanding: jadwal kuliah tetap pada hari yang sama, serta pemesanan
     * berstatus pending atau approved pada tanggal yang sama.
     *
     * @return array<int, array{type: string, label: string, start: string, end: string}>
     */
    public function findConflicts(
        int $roomId,
        string $date,
        TimeSlot $startSlot,
        TimeSlot $endSlot,
        ?int $ignoreBookingId = null,
    ): array {
        [$start, $end] = BookingRules::rangeFromSlots(
            ['start_time' => $startSlot->start_time, 'end_time' => $startSlot->end_time],
            ['start_time' => $endSlot->start_time, 'end_time' => $endSlot->end_time],
        );

        $conflicts = [];
        foreach ($this->usage->on($date, $roomId, RoomUsage::BLOCKING, $ignoreBookingId) as $u) {
            if (!BookingRules::overlaps($start, $end, $u['start'], $u['end'])) {
                continue;
            }
            $conflicts[] = [
                'type' => $u['kind'],
                'label' => $u['kind'] === RoomUsage::KIND_SCHEDULE ? "{$u['title']} (Sem. {$u['class']})" : $u['title'],
                'start' => $u['start'],
                'end' => $u['end'],
            ];
        }

        return $conflicts;
    }

    /**
     * Simpan pemesanan baru. Baris ruangan dikunci di dalam transaksi supaya dua
     * pengajuan bersamaan untuk ruangan yang sama diperiksa satu per satu.
     *
     * @param array<string, mixed> $data room_id, start_slot_id, end_slot_id, date, title,
     *                                   purpose, purpose_type, participants
     *
     * @throws BookingConflictException
     */
    public function create(User $user, array $data, ?UploadedFile $permit = null): Booking
    {
        // Keputusan validator (bisa memanggil LLM) diambil di luar transaksi supaya kunci ruangan tidak menunggu jaringan.
        $verdict = ($this->validator ?? app(BookingValidator::class))->review($user, $data, $permit !== null);

        return DB::transaction(function () use ($user, $data, $permit, $verdict) {
            Room::query()->lockForUpdate()->findOrFail($data['room_id']);

            $startSlot = TimeSlot::findOrFail($data['start_slot_id']);
            $endSlot = TimeSlot::findOrFail($data['end_slot_id']);

            $conflicts = $this->findConflicts(
                (int) $data['room_id'],
                (string) $data['date'],
                $startSlot,
                $endSlot,
            );

            if ($conflicts !== []) {
                throw new BookingConflictException($conflicts);
            }

            $path = $verdict['status'] !== Booking::STATUS_REJECTED && $permit ? PermitVault::store($permit) : null;

            $booking = Booking::create([
                'user_id' => $user->id,
                'room_id' => $data['room_id'],
                'start_slot_id' => $data['start_slot_id'],
                'end_slot_id' => $data['end_slot_id'],
                'title' => $data['title'],
                'purpose' => $data['purpose'],
                'purpose_type' => $data['purpose_type'],
                'permit_document' => $path,
                'date' => $data['date'],
                'participants' => $data['participants'],
                'status' => $verdict['status'],
                'reject_reason' => $verdict['reason'],
                'decision_source' => $verdict['source'],
                'decision_note' => $verdict['note'],
                'ai_summary' => $verdict['summary'] ?? null,
                'needs_attention' => $verdict['needs_attention'],
            ]);

            Audit::log('booking.created', "Pengajuan {$booking->room->name} {$booking->date->toDateString()} diputuskan {$booking->status} ({$booking->decision_source}).", $booking, $user);

            return $booking;
        });
    }

    /**
     * Setujui pengajuan yang menunggu. Status dibaca ulang dengan kunci baris di dalam transaksi supaya dua
     * keputusan bersamaan tidak saling menimpa, dan bentrok diperiksa ulang karena data bisa berubah.
     *
     * @throws BookingConflictException
     * @throws \DomainException bila pemesanan sudah diputuskan
     */
    public function approve(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            Room::query()->lockForUpdate()->findOrFail($booking->room_id);
            $current = $this->lockInState($booking, [Booking::STATUS_PENDING], 'Pemesanan ini sudah diputuskan.');

            $conflicts = $this->findConflicts(
                $current->room_id,
                $current->date->toDateString(),
                $current->startSlot,
                $current->endSlot,
                $current->id,
            );

            if ($conflicts !== []) {
                throw new BookingConflictException($conflicts);
            }

            $current->update(['status' => Booking::STATUS_APPROVED, 'reject_reason' => null, 'decision_source' => self::DECIDED_BY_ADMIN, 'decision_note' => 'Disetujui admin.', 'needs_attention' => false]);
            Audit::log('booking.approved', "Admin menyetujui pemesanan #{$current->id} ({$current->date->toDateString()}).", $current);

            return $current;
        });
    }

    /** @throws \DomainException bila pemesanan sudah diputuskan */
    public function reject(Booking $booking, string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $reason) {
            $current = $this->lockInState($booking, [Booking::STATUS_PENDING], 'Pemesanan ini sudah diputuskan.');
            $current->update(['status' => Booking::STATUS_REJECTED, 'reject_reason' => $reason, 'decision_source' => self::DECIDED_BY_ADMIN, 'decision_note' => 'Ditolak admin.', 'needs_attention' => false]);
            Audit::log('booking.rejected', "Admin menolak pemesanan #{$current->id}: {$reason}", $current);

            return $current;
        });
    }

    /** @throws \DomainException bila pemesanan tidak lagi pending atau disetujui */
    public function cancel(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            $current = $this->lockInState($booking, [Booking::STATUS_PENDING, Booking::STATUS_APPROVED], 'Pemesanan ini tidak bisa dibatalkan lagi.');
            $current->update(['status' => Booking::STATUS_CANCELLED]);
            Audit::log('booking.cancelled', "Pemesanan #{$current->id} ({$current->date->toDateString()}) dibatalkan.", $current);

            return $current;
        });
    }

    /**
     * Baca ulang baris pemesanan dengan kunci dan pastikan statusnya masih sesuai.
     *
     * @param array<int, string> $allowed
     */
    private function lockInState(Booking $booking, array $allowed, string $message): Booking
    {
        $current = Booking::query()->lockForUpdate()->findOrFail($booking->id);
        if (!in_array($current->status, $allowed, true)) {
            throw new \DomainException($message);
        }

        return $current;
    }
}
