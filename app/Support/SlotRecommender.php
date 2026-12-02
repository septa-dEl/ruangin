<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * Rekomendasi ruangan/sesi pengganti (F-10). PHP murni tanpa dependensi Laravel,
 * jadi bisa diuji tanpa database dan tetap jalan bila API LLM gagal (NF-06).
 *
 * Tahap 1 (syarat wajib): ruangan bebas bentrok, kapasitas cukup, fasilitas lengkap.
 * Tahap 2 (skor 0-100): selisih waktu 45%, kapasitas pas 30%, gedung sama 25%;
 * tipe ruangan berbeda dari yang diminta (mis. kelas -> lab) dikurangi 10% bila kolom type tersedia.
 */
final class SlotRecommender
{
    private const W_TIME = 0.45;
    private const W_FIT = 0.30;
    private const W_BUILDING = 0.25;

    /** Selisih waktu (menit) yang dianggap sama sekali tidak dekat. */
    private const MAX_SHIFT_MINUTES = 480;

    /**
     * @param array{room_id: int, start_slot_id: int, end_slot_id: int, participants: int, facilities?: array<int, string>} $request
     * @param array<int, array{id: int, name: string, building_id: int, capacity: int, facilities: array<int, string>, type?: string}> $rooms
     * @param array<int, array{id: int, label: string, start_time: string, end_time: string}> $slots urut waktu mulai
     * @param array<int, array<int, array{0: string, 1: string}>> $busy room_id => daftar [mulai, selesai] yang terpakai pada tanggal itu
     * @return array<int, array{type: string, room_id: int, room_name: string, start_slot_id: int, end_slot_id: int, start: string, end: string, score: int, reason: string}>
     */
    public static function recommend(array $request, array $rooms, array $slots, array $busy, int $limit = 3): array
    {
        $slots = array_values($slots);
        $startIdx = self::indexOfSlot($slots, $request['start_slot_id']);
        $endIdx = self::indexOfSlot($slots, $request['end_slot_id']);
        if ($endIdx < $startIdx) {
            throw new InvalidArgumentException('Sesi akhir harus setelah sesi awal.');
        }

        $span = $endIdx - $startIdx + 1;
        $participants = $request['participants'];
        $needed = array_map('strtolower', $request['facilities'] ?? []);
        $requestedBuilding = null;
        $requestedType = null;
        foreach ($rooms as $room) {
            if ($room['id'] === $request['room_id']) {
                $requestedBuilding = $room['building_id'];
                $requestedType = $room['type'] ?? null;
            }
        }
        [$reqStart] = self::window($slots, $startIdx, $span);

        $results = [];
        foreach ($rooms as $room) {
            if (!self::eligible($room, $participants, $needed)) {
                continue;
            }
            $sameRoom = $room['id'] === $request['room_id'];

            for ($i = 0; $i + $span <= count($slots); $i++) {
                $isOriginalWindow = $i === $startIdx;
                // Kandidat harus mengubah ruangan atau waktu; ruangan dan waktu asli = sumber bentrok.
                if ($sameRoom && $isOriginalWindow) {
                    continue;
                }
                // Ruangan lain hanya diusulkan pada waktu yang sama (pindah ruangan);
                // ruangan yang sama hanya digeser waktunya.
                if (!$sameRoom && !$isOriginalWindow) {
                    continue;
                }

                [$start, $end] = self::window($slots, $i, $span);
                if (!self::isFree($busy[$room['id']] ?? [], $start, $end)) {
                    continue;
                }

                $results[] = self::candidate(
                    $room, $sameRoom, $slots, $i, $span, $start, $end,
                    $reqStart, $participants, $requestedBuilding, $requestedType
                );
            }
        }

        usort($results, static fn (array $a, array $b): int => [$b['score'], $a['room_name'], $a['start']]
            <=> [$a['score'], $b['room_name'], $b['start']]);

        return array_slice($results, 0, $limit);
    }

    /** @param array{id: int, name: string, building_id: int, capacity: int, facilities: array<int, string>} $room */
    private static function eligible(array $room, int $participants, array $needed): bool
    {
        if ($room['capacity'] < $participants) {
            return false;
        }
        $have = array_map('strtolower', $room['facilities']);

        return array_diff($needed, $have) === [];
    }

    /** @param array<int, array{0: string, 1: string}> $intervals */
    private static function isFree(array $intervals, string $start, string $end): bool
    {
        foreach ($intervals as [$s, $e]) {
            if (BookingRules::overlaps($start, $end, $s, $e)) {
                return false;
            }
        }

        return true;
    }

    /** @return array{0: string, 1: string} */
    private static function window(array $slots, int $from, int $span): array
    {
        return BookingRules::rangeFromSlots($slots[$from], $slots[$from + $span - 1]);
    }

    private static function candidate(
        array $room, bool $sameRoom, array $slots, int $from, int $span,
        string $start, string $end, string $reqStart, int $participants, ?int $requestedBuilding,
        ?string $requestedType = null
    ): array {
        $shift = abs(self::minutes($start) - self::minutes($reqStart));
        $timeScore = max(0.0, 1 - $shift / self::MAX_SHIFT_MINUTES);
        $fit = $participants > 0 ? min(1.0, $participants / max(1, $room['capacity'])) : 0.5;
        $building = ($sameRoom || $room['building_id'] === $requestedBuilding) ? 1.0 : 0.0;

        $raw = self::W_TIME * $timeScore + self::W_FIT * $fit + self::W_BUILDING * $building;
        if ($requestedType !== null && isset($room['type']) && $room['type'] !== $requestedType) {
            $raw *= 0.9;
        }
        $score = (int) round(100 * $raw);

        $label = $slots[$from]['label'] . ($span > 1 ? ' - ' . $slots[$from + $span - 1]['label'] : '');
        $reason = $sameRoom
            ? "Ruangan sama, geser ke {$label} ({$start}-{$end})"
            : "Waktu sama ({$start}-{$end}), pindah ke {$room['name']} (kapasitas {$room['capacity']} untuk {$participants} peserta)";

        return [
            'type' => $sameRoom ? 'time' : 'room',
            'room_id' => $room['id'],
            'room_name' => $room['name'],
            'start_slot_id' => $slots[$from]['id'],
            'end_slot_id' => $slots[$from + $span - 1]['id'],
            'start' => $start,
            'end' => $end,
            'score' => $score,
            'reason' => $reason,
        ];
    }

    private static function indexOfSlot(array $slots, int $id): int
    {
        foreach ($slots as $i => $slot) {
            if ($slot['id'] === $id) {
                return $i;
            }
        }
        throw new InvalidArgumentException("Sesi tidak ditemukan: {$id}");
    }

    private static function minutes(string $hhmm): int
    {
        [$h, $m] = explode(':', $hhmm);

        return ((int) $h) * 60 + (int) $m;
    }
}
