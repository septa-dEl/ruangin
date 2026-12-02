<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;

/**
 * Pengurai kalimat bebas berbasis aturan (F-12), dipakai sebagai fallback bila API LLM
 * gagal atau tidak dikonfigurasi. Contoh: "ruang untuk 30 orang Kamis sore dengan proyektor".
 */
final class NaturalQueryParser
{
    private const DAYS = [
        'senin' => 1, 'selasa' => 2, 'rabu' => 3, 'kamis' => 4,
        'jumat' => 5, "jum'at" => 5, 'sabtu' => 6, 'minggu' => 7,
    ];

    /** Kata umum => nama fasilitas di tabel facilities (huruf kecil). */
    private const FACILITY_ALIASES = [
        'proyektor' => 'smart tv', 'projector' => 'smart tv', 'tv' => 'smart tv',
        'komputer' => 'pc', 'papan tulis' => 'whiteboard',
    ];

    /**
     * @param array<int, string> $knownFacilities nama fasilitas yang ada di database
     * @return array{capacity: ?int, date: ?string, slot_codes: array<int, string>, facilities: array<int, string>}
     */
    public static function parse(string $text, string $todayYmd, array $knownFacilities = []): array
    {
        $lower = mb_strtolower($text);

        return [
            'capacity' => self::capacity($lower),
            'date' => self::date($lower, $todayYmd),
            'slot_codes' => self::slotCodes($lower),
            'facilities' => self::facilities($lower, $knownFacilities),
        ];
    }

    private static function capacity(string $t): ?int
    {
        if (preg_match('/(\d+)\s*(?:orang|org|peserta|mahasiswa|kursi)/u', $t, $m)
            || preg_match('/untuk\s+(\d+)/u', $t, $m)) {
            $n = (int) $m[1];

            return $n > 0 ? $n : null;
        }

        return null;
    }

    private static function date(string $t, string $todayYmd): ?string
    {
        $today = DateTimeImmutable::createFromFormat('!Y-m-d', $todayYmd);
        if ($today === false) {
            return null;
        }

        if (preg_match('/\bhari ini\b/u', $t)) {
            return $today->format('Y-m-d');
        }
        if (preg_match('/\blusa\b/u', $t)) {
            return $today->modify('+2 days')->format('Y-m-d');
        }
        if (preg_match('/\bbesok\b/u', $t)) {
            return $today->modify('+1 day')->format('Y-m-d');
        }

        foreach (self::DAYS as $name => $iso) {
            if (preg_match('/\b' . preg_quote($name, '/') . '\b/u', $t)) {
                $diff = ($iso - (int) $today->format('N') + 7) % 7;
                $diff = $diff === 0 ? 7 : $diff; // nama hari yang sama = minggu depan

                return $today->modify("+{$diff} days")->format('Y-m-d');
            }
        }

        return null;
    }

    /** @return array<int, string> kode sesi berurutan dari paling awal sampai paling akhir */
    private static function slotCodes(string $t): array
    {
        $order = ['S1', 'S2', 'S3', 'S4', 'SR1', 'SR2'];

        if (preg_match('/\bsore\s*([12])\b/u', $t, $m)) {
            return ['SR' . $m[1]];
        }
        if (preg_match('/\bsesi\s*([1-4])(?:\s*(?:dan|sampai|sd|s\/d|-)\s*(?:sesi\s*)?([1-4]))?/u', $t, $m)) {
            $a = (int) $m[1];
            $b = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : $a;

            return array_map(static fn (int $n): string => 'S' . $n, range(min($a, $b), max($a, $b)));
        }

        $codes = [];
        if (preg_match('/\bpagi\b/u', $t)) {
            array_push($codes, 'S1', 'S2');
        }
        if (preg_match('/\bsiang\b/u', $t)) {
            $codes[] = 'S3';
        }
        if (preg_match('/\bsore\b/u', $t)) {
            array_push($codes, 'S3', 'S4');
        }
        if (preg_match('/\bmalam\b/u', $t)) {
            array_push($codes, 'SR1', 'SR2');
        }

        $codes = array_values(array_unique($codes));
        usort($codes, static fn (string $a, string $b): int => array_search($a, $order, true) <=> array_search($b, $order, true));

        return $codes;
    }

    /** @return array<int, string> */
    private static function facilities(string $t, array $known): array
    {
        $found = [];
        $names = array_map('mb_strtolower', $known);

        foreach ($names as $name) {
            if (preg_match('/(?<![\p{L}\d])' . preg_quote($name, '/') . '(?![\p{L}\d])/u', $t)) {
                $found[$name] = true;
            }
        }
        foreach (self::FACILITY_ALIASES as $alias => $target) {
            if (in_array($target, $names, true)
                && preg_match('/(?<![\p{L}\d])' . preg_quote($alias, '/') . '(?![\p{L}\d])/u', $t)) {
                $found[$target] = true;
            }
        }

        return array_keys($found);
    }
}
