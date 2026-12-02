<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Skor kecocokan ruangan 0-100 terhadap kebutuhan pencarian. PHP murni, tanpa API.
 * Bobot: kapasitas 50 (ruangan terlalu besar dikurangi), fasilitas 30, ketersediaan 20.
 * Komponen yang tidak diminta tidak dihitung, skor dinormalkan dari komponen yang ada.
 */
final class RoomScorer
{
    private const W_CAPACITY = 50;
    private const W_FACILITY = 30;
    private const W_FREE = 20;

    /**
     * @param array{capacity: int, facilities: array<int, string>} $room
     * @param array{capacity: ?int, facilities: array<int, string>} $need
     */
    public static function score(array $room, array $need, ?bool $free): ?int
    {
        $earned = 0.0;
        $possible = 0;

        if (($need['capacity'] ?? null) !== null && $need['capacity'] > 0) {
            $possible += self::W_CAPACITY;
            $earned += self::W_CAPACITY * self::capacityFit($room['capacity'], $need['capacity']);
        }

        $wanted = array_map('mb_strtolower', $need['facilities'] ?? []);
        if ($wanted !== []) {
            $possible += self::W_FACILITY;
            $has = array_map('mb_strtolower', $room['facilities']);
            $earned += self::W_FACILITY * count(array_intersect($wanted, $has)) / count($wanted);
        }

        if ($free !== null) {
            $possible += self::W_FREE;
            $earned += $free ? self::W_FREE : 0;
        }

        return $possible === 0 ? null : (int) round($earned / $possible * 100);
    }

    public static function label(int $score): string
    {
        return $score >= 85 ? 'Sangat cocok' : ($score >= 60 ? 'Cocok' : 'Cukup');
    }

    /** 1.0 bila muat dan terisi minimal 70%; turun linear bila terlalu besar; 0 bila tidak muat. */
    private static function capacityFit(int $capacity, int $needed): float
    {
        if ($capacity < $needed) {
            return 0.0;
        }

        $ratio = $needed / $capacity;

        return $ratio >= 0.7 ? 1.0 : $ratio / 0.7;
    }
}
