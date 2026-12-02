<?php

declare(strict_types=1);

// Memeriksa data seeder tanpa framework: php tests/standalone/seed_check.php
require __DIR__ . '/../../app/Support/BookingRules.php';
require __DIR__ . '/../../app/Support/SlotRecommender.php';

use App\Support\BookingRules as R;

$root = dirname(__DIR__, 2);

// Sesi dari TimeSlotSeeder
preg_match_all("/'code' => '(\w+)', 'label' => '[^']+', 'start_time' => '([\d:]+)', 'end_time' => '([\d:]+)'/",
    file_get_contents($root . '/database/seeders/TimeSlotSeeder.php'), $m, PREG_SET_ORDER);
$slots = [];
foreach ($m as $x) {
    $slots[$x[1]] = ['start_time' => $x[2], 'end_time' => $x[3]];
}

// Baris jadwal dari ScheduleSeeder
preg_match_all("/\[(\d), '(\w+)', '(\w+)', '([^']+)', '([^']+)', '([^']+)'\],/",
    file_get_contents($root . '/database/seeders/ScheduleSeeder.php'), $m, PREG_SET_ORDER);
$rows = [];
foreach ($m as $x) {
    $rows[] = ['day' => (int) $x[1], 'slot' => $x[2], 'class' => $x[3], 'course' => $x[4], 'room' => $x[6]];
}

$total = 0;
$failed = [];
function check(string $name, mixed $expected, mixed $actual): void
{
    global $total, $failed;
    $total++;
    if ($expected !== $actual) {
        $failed[] = "$name (diharapkan " . var_export($expected, true) . ', hasil ' . var_export($actual, true) . ')';
    }
}

check('6 sesi terbaca dari seeder', 6, count($slots));
check('Jumlah baris jadwal terbaca', 22, count($rows));

// Tidak ada ruangan yang dipakai dua kelas pada hari dan sesi yang sama
$seen = [];
$dups = 0;
foreach ($rows as $r) {
    $k = "{$r['day']}|{$r['slot']}|{$r['room']}";
    $dups += isset($seen[$k]) ? 1 : 0;
    $seen[$k] = true;
}
check('Tidak ada ruangan ganda per sesi di seeder', 0, $dups);

// Skenario demo: F-208 hari Kamis (4)
$conflict = function (string $room, int $day, string $slot) use ($rows, $slots): array {
    $hit = [];
    foreach ($rows as $r) {
        if ($r['room'] === $room && $r['day'] === $day
            && R::overlaps($slots[$slot]['start_time'], $slots[$slot]['end_time'], $slots[$r['slot']]['start_time'], $slots[$r['slot']]['end_time'])) {
            $hit[] = $r['course'] . ' ' . $r['class'];
        }
    }
    return $hit;
};
check('F-208 Kamis Sesi 4 bentrok dengan IMK 5C', ['Interaksi Manusia dan Komputer 5C'], $conflict('F-208', 4, 'S4'));
check('F-208 Kamis Sesi 2 kosong', [], $conflict('F-208', 4, 'S2'));
check('F-208 Kamis Sore 1 bentrok (irisan 10 menit dengan Sesi 4)', ['Interaksi Manusia dan Komputer 5C'], $conflict('F-208', 4, 'SR1'));
check('F-208 Kamis Sore 2 kosong', [], $conflict('F-208', 4, 'SR2'));
check('Lab. Jaringan Rabu Sesi 3 terpakai IoT 5D', ['IoT (Internet of Thing) 5D'], $conflict('Lab. Jaringan', 3, 'S3'));
check('F-209 Senin kosong sepanjang hari', [], array_merge(...array_map(fn ($s) => $conflict('F-209', 1, $s), array_keys($slots))));

// Rekomendasi AI pada data seeder asli: F-208 Kamis Sesi 4, 30 peserta
preg_match_all("/\['([^']+)', '(\w+)', (\d+), \[([^\]]*)\]\],/", file_get_contents($root . '/database/seeders/RoomSeeder.php'), $m, PREG_SET_ORDER);
$rooms = [];
foreach ($m as $i => $x) {
    preg_match_all("/'([^']+)'/", $x[4], $f);
    $rooms[] = ['id' => $i + 1, 'name' => $x[1], 'building_id' => 1, 'type' => $x[2], 'capacity' => (int) $x[3], 'facilities' => $f[1]];
}
check('9 ruangan terbaca dari seeder', 9, count($rooms));
$idByName = array_column($rooms, 'id', 'name');
$slotList = [];
$i = 0;
foreach ($slots as $code => $t) {
    $slotList[] = ['id' => ++$i, 'label' => $code, 'start_time' => $t['start_time'], 'end_time' => $t['end_time']];
}
$slotId = array_column($slotList, 'id', 'label');
$busy = [];
foreach ($rows as $r) {
    if ($r['day'] === 4) {
        $busy[$idByName[$r['room']]][] = [$slots[$r['slot']]['start_time'], $slots[$r['slot']]['end_time']];
    }
}
$sug = \App\Support\SlotRecommender::recommend(
    ['room_id' => $idByName['F-208'], 'start_slot_id' => $slotId['S4'], 'end_slot_id' => $slotId['S4'], 'participants' => 30, 'facilities' => []],
    $rooms, $slotList, $busy, 3
);
check('Demo: 3 saran tersedia', 3, count($sug));
$bad = 0;
foreach ($sug as $s) {
    foreach ($busy[$s['room_id']] ?? [] as [$bs, $be]) {
        $bad += R::overlaps($s['start'], $s['end'], $bs, $be) ? 1 : 0;
    }
}
check('Demo: semua saran bebas bentrok terhadap jadwal seeder', 0, $bad);
check('Demo: saran teratas bertipe kelas (sama dengan F-208), bukan lab', 'kelas', $rooms[$sug[0]['room_id'] - 1]['type']);
check('Demo: saran teratas bukan F-208 pada Sesi 4', false, $sug[0]['room_id'] === $idByName['F-208'] && $sug[0]['start_slot_id'] === $slotId['S4']);
if (getenv('SHOW_SUGGESTIONS')) {
    foreach ($sug as $s) {
        echo "  {$s['score']}% {$s['reason']}\n";
    }
}

if ($failed === []) {
    echo "PASS {$total}/{$total}\n";
    exit(0);
}
echo 'FAIL ' . ($total - count($failed)) . "/{$total}\n";
foreach ($failed as $f) {
    echo " - {$f}\n";
}
exit(1);
