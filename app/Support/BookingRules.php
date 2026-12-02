<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Aturan pemesanan murni PHP (tanpa dependensi Laravel) agar mudah diuji.
 */
final class BookingRules
{
    /** Keperluan yang boleh tanpa dokumen izin pada hari kerja. */
    public const PERMIT_FREE_PURPOSES = ['kuliah_pengganti', 'bimbingan'];

    /**
     * Dua rentang jam bentrok bila A.mulai < B.selesai dan A.selesai > B.mulai.
     * Bersentuhan tepat (A.selesai == B.mulai) TIDAK bentrok. Format H:i (H:i:s ditoleransi).
     */
    public static function overlaps(string $startA, string $endA, string $startB, string $endB): bool
    {
        return self::toMinutes($startA) < self::toMinutes($endB)
            && self::toMinutes($endA) > self::toMinutes($startB);
    }

    /** Izin wajib bila akhir pekan atau keperluan bukan kuliah pengganti/bimbingan. */
    public static function requiresPermit(string $dateYmd, string $purposeType): bool
    {
        if (self::isoDayOfWeek($dateYmd) >= 6) {
            return true;
        }

        return !in_array($purposeType, self::PERMIT_FREE_PURPOSES, true);
    }

    /** Di luar hari kuliah (Sabtu/Minggu): keputusan akhir ada di admin, AI hanya memberi pertimbangan. */
    public static function needsAdminApproval(string $dateYmd): bool
    {
        return self::isoDayOfWeek($dateYmd) >= 6;
    }

    /** Hari dalam minggu ISO: 1 = Senin ... 7 = Minggu. */
    public static function isoDayOfWeek(string $dateYmd): int
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateYmd);
        if ($date === false || $date->format('Y-m-d') !== $dateYmd) {
            throw new InvalidArgumentException("Tanggal tidak valid: {$dateYmd}");
        }

        return (int) $date->format('N');
    }

    /**
     * Rentang jam dari sesi awal dan sesi akhir.
     *
     * @param array{start_time: string, end_time: string} $slotStart
     * @param array{start_time: string, end_time: string} $slotEnd
     * @return array{0: string, 1: string} [mulai, selesai] format H:i
     */
    public static function rangeFromSlots(array $slotStart, array $slotEnd): array
    {
        $start = self::normalize($slotStart['start_time']);
        $end = self::normalize($slotEnd['end_time']);

        if (self::toMinutes($start) >= self::toMinutes($end)) {
            throw new InvalidArgumentException('Sesi akhir harus berakhir setelah sesi awal dimulai.');
        }

        return [$start, $end];
    }

    private static function normalize(string $time): string
    {
        return substr($time, 0, 5);
    }

    private static function toMinutes(string $time): int
    {
        if (!preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $time, $m)) {
            throw new InvalidArgumentException("Format jam tidak valid: {$time}");
        }

        return ((int) $m[1]) * 60 + (int) $m[2];
    }
}
