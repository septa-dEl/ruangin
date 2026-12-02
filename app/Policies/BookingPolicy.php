<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use App\Support\Clock;

class BookingPolicy
{
    /** Pemilik boleh membatalkan pemesanan pending/disetujui yang tanggalnya belum lewat. */
    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id
            && in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_APPROVED], true)
            && $booking->date->toDateString() >= Clock::today();
    }

    /** Ubah judul/keperluan/peserta: aturan sama dengan membatalkan. */
    public function update(User $user, Booking $booking): bool
    {
        return $this->cancel($user, $booking);
    }

    /** Dokumen izin hanya boleh dilihat pemilik dan admin. */
    public function viewPermit(User $user, Booking $booking): bool
    {
        return $user->isAdmin() || $booking->user_id === $user->id;
    }
}
