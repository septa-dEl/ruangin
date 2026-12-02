<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Prediksi keramaian ruangan per hari dan sesi dari rata-rata ruangan terpakai. PHP murni, tanpa API.
 * Beban = jadwal kuliah tetap (tiap minggu) + rata-rata pemesanan beberapa minggu terakhir.
 */
final class BusyPredictor
{
    public const FULL = 0.8;
    public const BUSY = 0.5;

    /**
     * @param array<int, array<int, float>> $load hari ISO => slot_id => rata-rata jumlah ruangan terpakai
     * @param array<int, int> $days hari ISO yang dinilai
     * @param array<int, int> $slotIds id sesi
     * @return array<int, array{day: int, slot_id: int, ratio: float, level: string}>
     */
    public static function cells(array $load, array $days, array $slotIds, int $roomCount): array
    {
        $cells = [];
        if ($roomCount <= 0) {
            return $cells;
        }

        foreach ($days as $day) {
            foreach ($slotIds as $slotId) {
                $ratio = min(1.0, ($load[$day][$slotId] ?? 0.0) / $roomCount);
                $cells[] = ['day' => $day, 'slot_id' => $slotId, 'ratio' => round($ratio, 2), 'level' => self::level($ratio)];
            }
        }

        return $cells;
    }

    public static function level(float $ratio): string
    {
        return $ratio >= self::FULL ? 'penuh' : ($ratio >= self::BUSY ? 'ramai' : 'longgar');
    }

    /**
     * Sel paling padat (rasio tertinggi); seri diurutkan hari lalu sesi supaya hasil deterministik.
     *
     * @param array<int, array{day: int, slot_id: int, ratio: float, level: string}> $cells
     * @return array<int, array{day: int, slot_id: int, ratio: float, level: string}>
     */
    public static function peaks(array $cells, int $limit = 3): array
    {
        usort($cells, fn ($a, $b) => [$b['ratio'], $a['day'], $a['slot_id']] <=> [$a['ratio'], $b['day'], $b['slot_id']]);

        return array_slice(array_values(array_filter($cells, fn ($c) => $c['ratio'] > 0)), 0, $limit);
    }

    /**
     * Sel paling lengang.
     *
     * @param array<int, array{day: int, slot_id: int, ratio: float, level: string}> $cells
     * @return array<int, array{day: int, slot_id: int, ratio: float, level: string}>
     */
    public static function quietest(array $cells, int $limit = 2): array
    {
        usort($cells, fn ($a, $b) => [$a['ratio'], $a['day'], $a['slot_id']] <=> [$b['ratio'], $b['day'], $b['slot_id']]);

        return array_slice($cells, 0, $limit);
    }
}
