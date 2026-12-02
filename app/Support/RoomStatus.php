<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Status satu ruangan pada jam tertentu (pantauan ruangan). PHP murni agar mudah diuji.
 *
 * Interval: [mulai, selesai, label, sumber] dengan jam format H:i; sumber = 'kuliah' atau 'pemesanan'.
 */
final class RoomStatus
{
    /**
     * @param array<int, array{0: string, 1: string, 2: string, 3: string}> $intervals
     * @return array{state: string, current: ?array<string, string>, until: ?string, next: ?array<string, string>}
     */
    public static function at(string $now, array $intervals): array
    {
        usort($intervals, static fn (array $a, array $b): int => strcmp($a[0], $b[0]));

        $current = null;
        foreach ($intervals as $iv) {
            if ($iv[0] <= $now && $now < $iv[1]) {
                $current = $iv;
                break;
            }
        }

        if ($current !== null) {
            // Pemakaian beruntun (mis. Sesi 4 lalu Sore 1 yang beririsan) dihitung satu rangkaian.
            $until = $current[1];
            foreach ($intervals as $iv) {
                if ($iv[0] <= $until && $iv[1] > $until) {
                    $until = $iv[1];
                }
            }

            return ['state' => 'in_use', 'current' => self::describe($current), 'until' => $until, 'next' => null];
        }

        $next = null;
        foreach ($intervals as $iv) {
            if ($iv[0] > $now) {
                $next = $iv;
                break;
            }
        }

        return ['state' => 'free', 'current' => null, 'until' => null, 'next' => $next ? self::describe($next) : null];
    }

    /** @return array{start: string, end: string, label: string, source: string} */
    private static function describe(array $iv): array
    {
        return ['start' => $iv[0], 'end' => $iv[1], 'label' => $iv[2], 'source' => $iv[3]];
    }
}
