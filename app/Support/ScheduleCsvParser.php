<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pengurai CSV jadwal kuliah tetap (F-09). PHP murni: memvalidasi tiap baris dan bentrok antarbaris
 * di dalam file, tanpa menyentuh database. Semua-atau-tidak: bila ada galat, tidak ada baris yang valid dipakai.
 *
 * Kolom: hari, sesi_awal, sesi_akhir (opsional), kelas, mata_kuliah, dosen, ruangan.
 */
final class ScheduleCsvParser
{
    public const MAX_ROWS = 500;
    public const COLUMNS = ['hari', 'sesi_awal', 'sesi_akhir', 'kelas', 'mata_kuliah', 'dosen', 'ruangan'];
    private const REQUIRED = ['hari', 'sesi_awal', 'kelas', 'mata_kuliah', 'dosen', 'ruangan'];
    private const DAYS = ['senin' => 1, 'selasa' => 2, 'rabu' => 3, 'kamis' => 4, 'jumat' => 5, "jum'at" => 5, 'sabtu' => 6, 'minggu' => 7];

    /**
     * @param array<string, array{start: string, end: string}> $slots kode sesi => jam (H:i)
     * @param array<int, string> $roomNames nama ruangan yang ada
     * @return array{rows: array<int, array<string, mixed>>, errors: array<int, array{line: int, message: string}>}
     */
    public static function parse(string $csv, array $slots, array $roomNames): array
    {
        $csv = self::normalize($csv);
        $lines = array_values(array_filter(preg_split('/\R/u', $csv) ?: [], fn ($l) => trim($l) !== ''));
        if ($lines === []) {
            return ['rows' => [], 'errors' => [['line' => 1, 'message' => 'File kosong.']]];
        }

        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $header = array_map(fn ($h) => self::key((string) $h), str_getcsv($lines[0], $delimiter, '"', ''));
        $missing = array_values(array_diff(self::REQUIRED, $header));
        if ($missing !== []) {
            return ['rows' => [], 'errors' => [['line' => 1, 'message' => 'Kolom wajib tidak ditemukan: ' . implode(', ', $missing) . '.']]];
        }
        if (count($lines) - 1 > self::MAX_ROWS) {
            return ['rows' => [], 'errors' => [['line' => 1, 'message' => 'Maksimal ' . self::MAX_ROWS . ' baris per impor.']]];
        }

        $slotCodes = array_keys($slots);
        $order = array_flip($slotCodes);
        $rooms = [];
        foreach ($roomNames as $n) {
            $rooms[mb_strtolower($n)] = $n;
        }

        $rows = [];
        $errors = [];
        foreach (array_slice($lines, 1, null, true) as $i => $line) {
            $lineNo = $i + 1;
            $cells = str_getcsv($line, $delimiter, '"', '');
            $get = function (string $col) use ($header, $cells): string {
                $idx = array_search($col, $header, true);

                return $idx === false ? '' : trim((string) ($cells[$idx] ?? ''));
            };

            $problems = [];
            $dayRaw = mb_strtolower($get('hari'));
            $day = ctype_digit($dayRaw) ? (int) $dayRaw : (self::DAYS[$dayRaw] ?? 0);
            if ($day < 1 || $day > 7) {
                $problems[] = "hari \"{$get('hari')}\" tidak dikenal";
            }

            $start = strtoupper($get('sesi_awal'));
            $end = strtoupper($get('sesi_akhir')) ?: $start;
            foreach ([['sesi_awal', $start], ['sesi_akhir', $end]] as [$col, $code]) {
                if (!isset($order[$code])) {
                    $problems[] = "{$col} \"{$code}\" tidak dikenal (pakai " . implode(', ', $slotCodes) . ')';
                }
            }
            if (isset($order[$start], $order[$end]) && $order[$end] < $order[$start]) {
                $problems[] = 'sesi_akhir lebih awal dari sesi_awal';
            }

            $room = $rooms[mb_strtolower($get('ruangan'))] ?? null;
            if ($room === null) {
                $problems[] = "ruangan \"{$get('ruangan')}\" tidak ada di data ruangan";
            }
            foreach (['kelas', 'mata_kuliah', 'dosen'] as $col) {
                if ($get($col) === '') {
                    $problems[] = "{$col} kosong";
                }
            }
            foreach (['kelas' => 30, 'mata_kuliah' => 150, 'dosen' => 150] as $col => $max) {
                if (mb_strlen($get($col)) > $max) {
                    $problems[] = "{$col} lebih dari {$max} karakter";
                }
            }

            if ($problems !== []) {
                $errors[] = ['line' => $lineNo, 'message' => implode('; ', $problems) . '.'];
                continue;
            }

            $rows[] = [
                'line' => $lineNo, 'day' => $day, 'start' => $start, 'end' => $end, 'room' => $room,
                'class' => $get('kelas'), 'course' => $get('mata_kuliah'), 'lecturer' => $get('dosen'),
            ];
        }

        // Bentrok antarbaris: ruangan dan hari sama, jam beririsan.
        foreach ($rows as $a => $x) {
            for ($b = $a + 1; $b < count($rows); $b++) {
                $y = $rows[$b];
                if ($x['room'] === $y['room'] && $x['day'] === $y['day']
                    && BookingRules::overlaps($slots[$x['start']]['start'], $slots[$x['end']]['end'], $slots[$y['start']]['start'], $slots[$y['end']]['end'])) {
                    $errors[] = ['line' => $y['line'], 'message' => "bentrok dengan baris {$x['line']}: {$x['room']} dipakai dua kelas pada waktu yang beririsan."];
                }
            }
        }
        usort($errors, fn ($p, $q) => $p['line'] <=> $q['line']);

        return ['rows' => $errors === [] ? $rows : [], 'errors' => $errors];
    }

    /** Contoh isi file templat. */
    public static function template(): string
    {
        return "hari,sesi_awal,sesi_akhir,kelas,mata_kuliah,dosen,ruangan\n"
            . "Senin,S3,S3,5A,Jaringan Komputer,\"Eko Budiraharjo, M.Kom\",Lab. Pusat\n"
            . "Kamis,S3,S4,5D,Pemrograman Framework,\"Gunawan Raharjo, M.Kom\",Lab. Pusat\n";
    }

    private static function normalize(string $csv): string
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv;

        return mb_check_encoding($csv, 'UTF-8') ? $csv : mb_convert_encoding($csv, 'UTF-8', 'Windows-1252');
    }

    private static function key(string $h): string
    {
        return str_replace([' ', '-'], '_', mb_strtolower(trim($h)));
    }
}
