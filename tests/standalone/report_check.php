<?php

declare(strict_types=1);

// Tes murni tanpa framework: php tests/standalone/report_check.php
require __DIR__ . '/../../app/Support/MonthlyReportBuilder.php';
require __DIR__ . '/../../app/Support/ReportNarrator.php';

use App\Support\MonthlyReportBuilder as B;
use App\Support\ReportNarrator as N;

$total = 0;
$failed = [];

function check(string $name, mixed $expected, mixed $actual): void
{
    global $total, $failed;
    $total++;
    if ($expected !== $actual) {
        $failed[] = sprintf('%s (diharapkan %s, hasil %s)', $name, json_encode($expected), json_encode($actual));
    }
}

$rooms = [1 => ['name' => 'F-208', 'capacity' => 40], 2 => ['name' => 'Lab 1', 'capacity' => 30], 3 => ['name' => 'Aula', 'capacity' => 200]];
$row = fn (int $room, string $status, int $people = 20, int $slots = 1, string $purpose = 'rapat', string $role = 'mahasiswa') =>
    ['room_id' => $room, 'status' => $status, 'role' => $role, 'purpose_type' => $purpose, 'participants' => $people, 'slots' => $slots];

$rows = [
    $row(1, 'approved', 20, 2), $row(1, 'approved', 40, 1, 'seminar', 'dosen'), $row(2, 'approved', 15, 1),
    $row(2, 'rejected'), $row(1, 'cancelled'), $row(2, 'pending'),
];
$s = B::summarize($rows, $rooms);

check('Total 6', 6, $s['total']);
check('Status', ['pending' => 1, 'approved' => 3, 'rejected' => 1, 'cancelled' => 1], $s['by_status']);
check('Persetujuan 3 dari 4 diputuskan = 75', 75, $s['approval_rate']);
check('Pembatalan 1 dari 6 = 17', 17, $s['cancel_rate']);
check('Ruangan teratas F-208 (3 sesi)', ['F-208', 2, 3], [$s['top_rooms'][0]['name'], $s['top_rooms'][0]['bookings'], $s['top_rooms'][0]['slots']]);
check('Ruangan kedua Lab 1', 'Lab 1', $s['top_rooms'][1]['name']);
check('Ruangan tanpa pemesanan disetujui', ['Aula'], $s['idle_rooms']);
check('Rata-rata peserta (20,40,15) = 25', 25.0, $s['avg_participants']);
check('Rata-rata keterisian (0.5, 1.0, 0.5) = 67', 67, $s['avg_fill']);
check('Keperluan terbanyak rapat', 'rapat', array_key_first($s['by_purpose']));
check('Peran terbanyak mahasiswa', 'mahasiswa', array_key_first($s['by_role']));

$e = B::summarize([], $rooms);
check('Bulan kosong total 0', 0, $e['total']);
check('Bulan kosong tanpa approval_rate', null, $e['approval_rate']);
check('Bulan kosong semua ruangan menganggur', 3, count($e['idle_rooms']));
check('Bulan kosong tanpa rata-rata', [null, null], [$e['avg_participants'], $e['avg_fill']]);

$text = N::write($s, 'September 2026', 4);
check('Narasi memuat total', true, str_contains($text, '6 pemesanan'));
check('Narasi memuat tren naik 50%', true, str_contains($text, 'Naik 50%'));
check('Narasi menyebut ruangan teratas', true, str_contains($text, 'F-208 (2 pemesanan)'));
check('Rekomendasi ruangan menganggur', true, str_contains($text, 'Aula'));
check('Rekomendasi pemesanan menunggu', true, str_contains($text, 'menunggu keputusan'));
check('Pembatalan 17% tidak diberi peringatan', false, str_contains($text, 'tergolong tinggi'));
check('Bulan kosong narasi singkat', 'Tidak ada pemesanan ruangan pada Agustus 2026.', N::write($e, 'Agustus 2026'));
check('Tren turun', true, str_contains(N::write($s, 'X', 12), 'Turun 50%'));
check('Tren dari nol', true, str_contains(N::write($s, 'X', 0), 'belum ada pemesanan'));

$bad = B::summarize([$row(1, 'cancelled'), $row(1, 'cancelled'), $row(2, 'rejected'), $row(2, 'rejected'), $row(2, 'approved', 5)], $rooms);
$t = N::write($bad, 'X');
check('Peringatan pembatalan tinggi', true, str_contains($t, 'tergolong tinggi'));
check('Peringatan penolakan banyak', true, str_contains($t, 'alasan penolakan'));
check('Peringatan keterisian rendah', true, str_contains($t, 'terisi 17%'));

if ($failed === []) {
    echo "PASS {$total}/{$total}\n";
    exit(0);
}
$ok = $total - count($failed);
echo "FAIL {$ok}/{$total}\n";
foreach ($failed as $f) {
    echo " - {$f}\n";
}
exit(1);
