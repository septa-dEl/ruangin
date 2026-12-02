<?php

declare(strict_types=1);

// Tes murni tanpa framework: php tests/standalone/monitor_check.php
require __DIR__ . '/../../app/Support/RoomStatus.php';

use App\Support\RoomStatus as S;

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

$f208 = [
    ['13:00', '14:40', 'IMK (5B)', 'kuliah'],
    ['15:00', '16:40', 'IMK (5C)', 'kuliah'],
    ['16:30', '18:10', 'Rapat HIMA - Rani', 'pemesanan'], // irisan 10 menit dengan Sesi 4
];

$r = S::at('13:30', $f208);
check('13:30 dipakai kuliah IMK 5B', ['in_use', 'IMK (5B)', '14:40'], [$r['state'], $r['current']['label'], $r['until']]);

$r = S::at('14:50', $f208);
check('14:50 kosong, berikutnya 15:00', ['free', '15:00', 'IMK (5C)'], [$r['state'], $r['next']['start'], $r['next']['label']]);

$r = S::at('16:35', $f208);
check('16:35 rangkaian beririsan: sampai 18:10', ['in_use', '18:10'], [$r['state'], $r['until']]);

$r = S::at('18:10', $f208);
check('Tepat jam selesai = kosong (batas atas eksklusif)', ['free', null], [$r['state'], $r['next']]);

$r = S::at('08:00', $f208);
check('Tepat jam mulai = dipakai', 'in_use', S::at('13:00', $f208)['state']);
check('Pagi kosong, berikutnya Sesi 3', ['free', '13:00'], [$r['state'], $r['next']['start']]);

check('Tanpa jadwal = kosong tanpa berikutnya', ['free', null, null], [S::at('10:00', [])['state'], S::at('10:00', [])['current'], S::at('10:00', [])['next']]);

$r = S::at('16:35', [['16:30', '18:10', 'B', 'pemesanan'], ['15:00', '16:40', 'A', 'kuliah']]);
check('Interval tidak berurutan tetap benar', ['in_use', '18:10'], [$r['state'], $r['until']]);

$r = S::at('10:00', [['08:00', '09:40', 'X', 'kuliah'], ['10:00', '11:40', 'Y', 'kuliah']]);
check('Dua sesi bersebelahan tidak digabung bila ada jeda 20 menit', ['in_use', '11:40', 'Y'], [$r['state'], $r['until'], $r['current']['label']]);

if ($failed === []) {
    echo "PASS {$total}/{$total}\n";
    exit(0);
}
echo 'FAIL ' . ($total - count($failed)) . "/{$total}\n";
foreach ($failed as $f) {
    echo " - {$f}\n";
}
exit(1);
