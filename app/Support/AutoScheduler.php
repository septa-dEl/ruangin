<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Penjadwalan otomatis banyak kegiatan sekaligus (F-11). PHP murni, tanpa database dan tanpa LLM,
 * sehingga hasilnya deterministik dan tidak mungkin melanggar constraint.
 *
 * Constraint wajib: tidak bentrok (kuliah, pemesanan lain, maupun kegiatan lain dalam batch yang sama),
 * kapasitas cukup, fasilitas lengkap. Strategi greedy: kegiatan paling "sulit" (peserta terbanyak,
 * sesi terpanjang, fasilitas terbanyak) ditempatkan dulu; tiap kegiatan mengambil tanggal dan jam
 * paling awal, dengan ruangan terkecil yang masih cukup agar ruangan besar tetap tersedia.
 */
final class AutoScheduler
{
    /**
     * Satu kegiatan per baris: "Judul | peserta | jumlah sesi | fasilitas (opsional, pisah koma)".
     *
     * @return array{activities: array<int, array{title: string, participants: int, span: int, facilities: array<int, string>}>, errors: array<int, array{line: int, message: string}>}
     */
    public static function parse(string $text, int $maxActivities = 30): array
    {
        $activities = [];
        $errors = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $i => $raw) {
            $line = trim($raw);
            if ($line === '') {
                continue;
            }
            $n = $i + 1;
            if (count($activities) >= $maxActivities) {
                $errors[] = ['line' => $n, 'message' => "Maksimal {$maxActivities} kegiatan per rencana."];
                break;
            }
            $p = array_map('trim', explode('|', $line));
            $title = $p[0] ?? '';
            if ($title === '' || mb_strlen($title) > 120) {
                $errors[] = ['line' => $n, 'message' => 'Judul wajib diisi dan maksimal 120 karakter.'];
                continue;
            }
            if (!isset($p[1], $p[2]) || !ctype_digit($p[1]) || !ctype_digit($p[2])) {
                $errors[] = ['line' => $n, 'message' => 'Format: Judul | peserta | jumlah sesi | fasilitas (opsional).'];
                continue;
            }
            $participants = (int) $p[1];
            $span = (int) $p[2];
            if ($participants < 1 || $participants > 1000 || $span < 1 || $span > 6) {
                $errors[] = ['line' => $n, 'message' => 'Peserta 1-1000 dan jumlah sesi 1-6.'];
                continue;
            }
            $facilities = [];
            foreach (explode(',', $p[3] ?? '') as $f) {
                $f = trim($f);
                if ($f !== '') {
                    $facilities[] = $f;
                }
            }
            $activities[] = ['title' => $title, 'participants' => $participants, 'span' => $span, 'facilities' => array_values(array_unique($facilities))];
        }

        return ['activities' => $activities, 'errors' => $errors];
    }

    /**
     * @param array<int, array{title: string, participants: int, span: int, facilities: array<int, string>}> $activities
     * @param array<int, array{id: int, name: string, building_id: int, capacity: int, facilities: array<int, string>}> $rooms
     * @param array<int, array{id: int, label: string, start_time: string, end_time: string}> $slots urut waktu mulai
     * @param array<string, array<int, array<int, array{0: string, 1: string}>>> $busyByDate tanggal => room_id => interval terpakai
     * @return array{assigned: array<int, array<string, mixed>>, unscheduled: array<int, array<string, mixed>>}
     */
    public static function plan(array $activities, array $rooms, array $slots, array $busyByDate): array
    {
        $slots = array_values($slots);
        $rooms = array_values($rooms);
        usort($rooms, static fn (array $a, array $b): int => [$a['capacity'], $a['name']] <=> [$b['capacity'], $b['name']]);

        $order = array_keys($activities);
        usort($order, static fn (int $a, int $b): int => [$activities[$b]['participants'], $activities[$b]['span'], count($activities[$b]['facilities']), $a]
            <=> [$activities[$a]['participants'], $activities[$a]['span'], count($activities[$a]['facilities']), $b]);

        $assigned = [];
        $unscheduled = [];
        foreach ($order as $idx) {
            $act = $activities[$idx];
            $needed = array_map('strtolower', $act['facilities']);
            $placed = self::place($act, $needed, $rooms, $slots, $busyByDate);
            if ($placed === null) {
                $unscheduled[$idx] = $act + ['reason' => self::whyNot($act, $needed, $rooms, $slots)];
                continue;
            }
            [$date, $room, $from] = $placed;
            [$start, $end] = BookingRules::rangeFromSlots($slots[$from], $slots[$from + $act['span'] - 1]);
            $busyByDate[$date][$room['id']][] = [$start, $end];
            $assigned[$idx] = $act + [
                'date' => $date, 'room_id' => $room['id'], 'room_name' => $room['name'],
                'start_slot_id' => $slots[$from]['id'], 'end_slot_id' => $slots[$from + $act['span'] - 1]['id'],
                'start' => $start, 'end' => $end,
            ];
        }
        ksort($assigned);
        ksort($unscheduled);

        return ['assigned' => array_values($assigned), 'unscheduled' => array_values($unscheduled)];
    }

    /** @return array{0: string, 1: array<string, mixed>, 2: int}|null */
    private static function place(array $act, array $needed, array $rooms, array $slots, array $busyByDate): ?array
    {
        foreach (array_keys($busyByDate) as $date) {
            for ($i = 0; $i + $act['span'] <= count($slots); $i++) {
                [$start, $end] = BookingRules::rangeFromSlots($slots[$i], $slots[$i + $act['span'] - 1]);
                foreach ($rooms as $room) {
                    if (!self::eligible($room, $act['participants'], $needed)) {
                        continue;
                    }
                    if (self::isFree($busyByDate[$date][$room['id']] ?? [], $start, $end)) {
                        return [$date, $room, $i];
                    }
                }
            }
        }

        return null;
    }

    private static function whyNot(array $act, array $needed, array $rooms, array $slots): string
    {
        if ($act['span'] > count($slots)) {
            return 'Jumlah sesi melebihi sesi yang tersedia dalam sehari.';
        }
        $eligible = array_filter($rooms, static fn (array $r): bool => self::eligible($r, $act['participants'], $needed));
        if ($eligible === []) {
            return 'Tidak ada ruangan aktif dengan kapasitas dan fasilitas yang diminta.';
        }

        return 'Semua ruangan yang cocok sudah terpakai pada rentang tanggal ini. Perluas rentang tanggal.';
    }

    private static function eligible(array $room, int $participants, array $needed): bool
    {
        return $room['capacity'] >= $participants
            && array_diff($needed, array_map('strtolower', $room['facilities'])) === [];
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
}
