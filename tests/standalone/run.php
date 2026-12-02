<?php

declare(strict_types=1);

// Tes murni tanpa framework: php tests/standalone/run.php
require __DIR__ . '/../../app/Support/BookingRules.php';

use App\Support\BookingRules as R;

$total = 0;
$failed = [];

function check(string $name, mixed $expected, mixed $actual): void
{
    global $total, $failed;
    $total++;
    if ($expected !== $actual) {
        $failed[] = sprintf(
            '%s (diharapkan %s, hasil %s)',
            $name,
            var_export($expected, true),
            var_export($actual, true)
        );
    }
}

// overlaps
check('Sesi 4 vs Sore 1 bentrok (10 menit irisan)', true, R::overlaps('15:00', '16:40', '16:30', '18:10'));
check('Simetris: Sore 1 vs Sesi 4 bentrok', true, R::overlaps('16:30', '18:10', '15:00', '16:40'));
check('Bersentuhan tepat tidak bentrok', false, R::overlaps('08:00', '09:40', '09:40', '11:40'));
check('Bersentuhan tepat (urutan terbalik)', false, R::overlaps('09:40', '11:40', '08:00', '09:40'));
check('Sesi 2 vs Sesi 3 tidak bentrok', false, R::overlaps('10:00', '11:40', '13:00', '14:40'));
check('Sesi 1 vs Sesi 2 tidak bentrok', false, R::overlaps('08:00', '09:40', '10:00', '11:40'));
check('Rentang identik bentrok', true, R::overlaps('13:00', '14:40', '13:00', '14:40'));
check('Rentang A mengandung B bentrok', true, R::overlaps('08:00', '12:00', '09:00', '10:00'));
check('Sore 1 vs Sore 2 tidak bentrok', false, R::overlaps('16:30', '18:10', '18:30', '20:10'));
check('Format H:i:s ditoleransi', true, R::overlaps('15:00:00', '16:40:00', '16:30:00', '18:10:00'));

// isoDayOfWeek
check('2026-10-15 = Kamis (4)', 4, R::isoDayOfWeek('2026-10-15'));
check('2026-10-12 = Senin (1)', 1, R::isoDayOfWeek('2026-10-12'));
check('2026-10-17 = Sabtu (6)', 6, R::isoDayOfWeek('2026-10-17'));
check('2026-10-18 = Minggu (7)', 7, R::isoDayOfWeek('2026-10-18'));
$threw = false;
try {
    R::isoDayOfWeek('2026-02-30');
} catch (InvalidArgumentException $e) {
    $threw = true;
}
check('Tanggal tidak valid melempar exception', true, $threw);

// requiresPermit
check('Sabtu kuliah_pengganti butuh izin', true, R::requiresPermit('2026-10-17', 'kuliah_pengganti'));
check('Minggu bimbingan butuh izin', true, R::requiresPermit('2026-10-18', 'bimbingan'));
check('Kamis seminar butuh izin', true, R::requiresPermit('2026-10-15', 'seminar'));

// needsAdminApproval: hanya Sabtu dan Minggu menunggu admin
check('Jumat tidak menunggu admin', false, R::needsAdminApproval('2026-10-16'));
check('Sabtu menunggu admin', true, R::needsAdminApproval('2026-10-17'));
check('Minggu menunggu admin', true, R::needsAdminApproval('2026-10-18'));
check('Senin tidak menunggu admin', false, R::needsAdminApproval('2026-10-12'));
check('Kamis acara butuh izin', true, R::requiresPermit('2026-10-15', 'acara'));
check('Kamis kuliah_pengganti tanpa izin', false, R::requiresPermit('2026-10-15', 'kuliah_pengganti'));
check('Kamis bimbingan tanpa izin', false, R::requiresPermit('2026-10-15', 'bimbingan'));

// rangeFromSlots
$s4 = ['start_time' => '15:00:00', 'end_time' => '16:40:00'];
$sr1 = ['start_time' => '16:30:00', 'end_time' => '18:10:00'];
check('Rentang satu sesi', ['15:00', '16:40'], R::rangeFromSlots($s4, $s4));
check('Rentang Sesi 4 sampai Sore 1', ['15:00', '18:10'], R::rangeFromSlots($s4, $sr1));
$threw = false;
try {
    R::rangeFromSlots($sr1, ['start_time' => '08:00', 'end_time' => '09:40']);
} catch (InvalidArgumentException $e) {
    $threw = true;
}
check('Sesi akhir sebelum sesi awal melempar exception', true, $threw);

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
