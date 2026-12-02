<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Penentu maksud pertanyaan asisten berbasis aturan (fallback bila LLM tidak tersedia).
 * Maksud yang dikenali: free_rooms (cari ruangan kosong), my_bookings (pemesanan milik sendiri), help.
 */
final class AssistantIntent
{
    public const INTENTS = ['free_rooms', 'my_bookings', 'help'];
    public const STATUSES = ['pending', 'approved', 'rejected', 'cancelled'];

    /**
     * @param array<int, string> $knownFacilities
     * @return array{intent: string, status: ?string, capacity: ?int, date: ?string, slot_codes: array<int, string>, facilities: array<int, string>}
     */
    public static function fromText(string $text, string $todayYmd, array $knownFacilities = []): array
    {
        $lower = mb_strtolower($text);
        $parsed = NaturalQueryParser::parse($text, $todayYmd, $knownFacilities);

        if (preg_match('/(pemesanan|booking|pesanan)\s*(ku|saya|aku|gue)|(pemesanan|booking|pesanan)\s+(yang\s+)?(menunggu|pending|disetujui|ditolak|dibatalkan)/u', $lower)) {
            return ['intent' => 'my_bookings', 'status' => self::status($lower)] + $parsed;
        }

        $hasHint = $parsed['capacity'] !== null || $parsed['date'] !== null
            || $parsed['slot_codes'] !== [] || $parsed['facilities'] !== [];

        return ['intent' => $hasHint ? 'free_rooms' : 'help', 'status' => null] + $parsed;
    }

    private static function status(string $t): ?string
    {
        return match (true) {
            (bool) preg_match('/menunggu|pending|belum disetujui/u', $t) => 'pending',
            (bool) preg_match('/disetujui|approved|diterima/u', $t) => 'approved',
            (bool) preg_match('/ditolak|rejected/u', $t) => 'rejected',
            (bool) preg_match('/dibatalkan|batal/u', $t) => 'cancelled',
            default => null,
        };
    }
}
