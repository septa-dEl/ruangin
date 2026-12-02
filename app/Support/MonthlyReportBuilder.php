<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Ringkasan statistik pemesanan satu bulan. PHP murni; semua angka di laporan berasal dari sini,
 * bukan dari LLM.
 */
final class MonthlyReportBuilder
{
    /**
     * @param array<int, array{room_id: int, status: string, role: string, purpose_type: string, participants: int, slots: int}> $rows
     * @param array<int, array{name: string, capacity: int}> $rooms room_id => data ruangan aktif
     * @return array<string, mixed>
     */
    public static function summarize(array $rows, array $rooms): array
    {
        $byStatus = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'cancelled' => 0];
        $byPurpose = [];
        $byRole = [];
        $usage = [];
        $fill = [];
        $participants = [];

        foreach ($rows as $r) {
            $byStatus[$r['status']] = ($byStatus[$r['status']] ?? 0) + 1;
            $byPurpose[$r['purpose_type']] = ($byPurpose[$r['purpose_type']] ?? 0) + 1;
            $byRole[$r['role']] = ($byRole[$r['role']] ?? 0) + 1;

            if ($r['status'] === 'approved') {
                $u = $usage[$r['room_id']] ?? ['bookings' => 0, 'slots' => 0];
                $usage[$r['room_id']] = ['bookings' => $u['bookings'] + 1, 'slots' => $u['slots'] + $r['slots']];
                $participants[] = $r['participants'];
                $cap = $rooms[$r['room_id']]['capacity'] ?? 0;
                if ($cap > 0) {
                    $fill[] = min(1.0, $r['participants'] / $cap);
                }
            }
        }

        $top = [];
        foreach ($usage as $roomId => $u) {
            $top[] = ['room_id' => $roomId, 'name' => $rooms[$roomId]['name'] ?? "Ruang #{$roomId}"] + $u;
        }
        usort($top, fn ($a, $b) => [$b['slots'], $b['bookings'], $a['name']] <=> [$a['slots'], $a['bookings'], $b['name']]);

        $idle = [];
        foreach ($rooms as $roomId => $room) {
            if (!isset($usage[$roomId])) {
                $idle[] = $room['name'];
            }
        }
        sort($idle);

        $decided = $byStatus['approved'] + $byStatus['rejected'];
        $total = count($rows);

        arsort($byPurpose);
        arsort($byRole);

        return [
            'total' => $total,
            'by_status' => $byStatus,
            'approval_rate' => $decided > 0 ? (int) round($byStatus['approved'] / $decided * 100) : null,
            'cancel_rate' => $total > 0 ? (int) round($byStatus['cancelled'] / $total * 100) : 0,
            'by_purpose' => $byPurpose,
            'by_role' => $byRole,
            'top_rooms' => array_slice($top, 0, 3),
            'idle_rooms' => $idle,
            'avg_participants' => $participants === [] ? null : round(array_sum($participants) / count($participants), 1),
            'avg_fill' => $fill === [] ? null : (int) round(array_sum($fill) / count($fill) * 100),
        ];
    }
}
