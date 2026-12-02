<?php

declare(strict_types=1);

// Tes murni tanpa framework: php tests/standalone/ai_check.php
require __DIR__ . '/../../app/Support/BookingRules.php';
require __DIR__ . '/../../app/Support/SlotRecommender.php';
require __DIR__ . '/../../app/Support/NaturalQueryParser.php';

use App\Support\NaturalQueryParser as P;
use App\Support\SlotRecommender as R;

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

// ---- NaturalQueryParser (hari ini Kamis 2026-10-08)
$fac = ['Smart TV', 'AC', 'PC', 'Whiteboard'];
$r = P::parse('Ruang untuk 30 orang hari Kamis sore dengan Smart TV', '2026-10-08', $fac);
check('Kapasitas 30', 30, $r['capacity']);
check('Kamis (hari ini Kamis) = minggu depan', '2026-10-15', $r['date']);
check('Sore = S3,S4 (sesuai mockup)', ['S3', 'S4'], $r['slot_codes']);
check('Fasilitas Smart TV', ['smart tv'], $r['facilities']);

$r = P::parse('butuh ruang 20 peserta besok pagi, ada proyektor dan AC', '2026-10-08', $fac);
check('Besok = 2026-10-09', '2026-10-09', $r['date']);
check('Pagi = S1,S2', ['S1', 'S2'], $r['slot_codes']);
check('Proyektor = smart tv, plus AC', ['ac', 'smart tv'], $r['facilities']);
check('Kapasitas 20 peserta', 20, $r['capacity']);

$r = P::parse('rapat Senin sesi 2 sampai 4', '2026-10-08', $fac);
check('Senin = 2026-10-12', '2026-10-12', $r['date']);
check('Sesi 2 sampai 4', ['S2', 'S3', 'S4'], $r['slot_codes']);
check('Tanpa kapasitas = null', null, $r['capacity']);

$r = P::parse('acara hari ini sore 1', '2026-10-08', $fac);
check('Hari ini', '2026-10-08', $r['date']);
check('Sore 1 = SR1 (bukan "sore" umum)', ['SR1'], $r['slot_codes']);
check('"acara" tidak terbaca sebagai AC', [], $r['facilities']);

$r = P::parse('cari ruang kosong', '2026-10-08', $fac);
check('Kalimat tanpa petunjuk: semua kosong', [null, null, [], []], [$r['capacity'], $r['date'], $r['slot_codes'], $r['facilities']]);

// ---- SlotRecommender
$slots = [
    ['id' => 1, 'label' => 'Sesi 1', 'start_time' => '08:00', 'end_time' => '09:40'],
    ['id' => 2, 'label' => 'Sesi 2', 'start_time' => '10:00', 'end_time' => '11:40'],
    ['id' => 3, 'label' => 'Sesi 3', 'start_time' => '13:00', 'end_time' => '14:40'],
    ['id' => 4, 'label' => 'Sesi 4', 'start_time' => '15:00', 'end_time' => '16:40'],
    ['id' => 5, 'label' => 'Sore 1', 'start_time' => '16:30', 'end_time' => '18:10'],
    ['id' => 6, 'label' => 'Sore 2', 'start_time' => '18:30', 'end_time' => '20:10'],
];
$rooms = [
    ['id' => 207, 'name' => 'Ruang F-207', 'building_id' => 1, 'capacity' => 40, 'facilities' => ['Smart TV', 'AC']],
    ['id' => 208, 'name' => 'Ruang F-208', 'building_id' => 1, 'capacity' => 50, 'facilities' => ['Smart TV', 'AC']],
    ['id' => 209, 'name' => 'Ruang F-209', 'building_id' => 1, 'capacity' => 20, 'facilities' => ['Smart TV', 'AC']],
    ['id' => 210, 'name' => 'Ruang F-210', 'building_id' => 1, 'capacity' => 40, 'facilities' => ['AC']],
    ['id' => 900, 'name' => 'Aula Utama', 'building_id' => 2, 'capacity' => 200, 'facilities' => ['Smart TV', 'AC']],
];
// Skenario demo: F-208 Kamis 15.00-16.40 dipakai IMK; F-207 kosong; F-210 sedang dipakai
$busy = [
    208 => [['15:00', '16:40']],
    210 => [['15:00', '16:40']],
];
$req = ['room_id' => 208, 'start_slot_id' => 4, 'end_slot_id' => 4, 'participants' => 30, 'facilities' => ['smart tv']];

$out = R::recommend($req, $rooms, $slots, $busy, 3);
check('Maksimal 3 saran', 3, count($out));
check('Saran teratas: F-207 (waktu sama, gedung sama, kapasitas pas)', 207, $out[0]['room_id']);
check('Saran teratas bertipe pindah ruangan', 'room', $out[0]['type']);
check('Skor saran teratas', 93, $out[0]['score']);
check('Saran kedua: F-208 digeser ke Sesi 3', [208, 'time', 3, 77], [$out[1]['room_id'], $out[1]['type'], $out[1]['start_slot_id'], $out[1]['score']]);
check('Saran ketiga: F-208 digeser ke Sore 2', [208, 'time', 6, 68], [$out[2]['room_id'], $out[2]['type'], $out[2]['start_slot_id'], $out[2]['score']]);

$bentrok = 0;
foreach (R::recommend($req, $rooms, $slots, $busy, 50) as $s) {
    foreach ($busy[$s['room_id']] ?? [] as [$bs, $be]) {
        if (\App\Support\BookingRules::overlaps($s['start'], $s['end'], $bs, $be)) {
            $bentrok++;
        }
    }
}
check('Tidak ada saran yang bentrok dengan jadwal terpakai', 0, $bentrok);

$ids = array_column(R::recommend($req, $rooms, $slots, $busy, 50), 'room_id');
check('F-209 (kapasitas 20) dan F-210 (tanpa Smart TV) tidak disarankan', [], array_values(array_intersect($ids, [209, 210])));

$big = R::recommend(['room_id' => 208, 'start_slot_id' => 4, 'end_slot_id' => 4, 'participants' => 60, 'facilities' => []], $rooms, $slots, $busy, 50);
check('60 peserta: hanya Aula Utama yang memenuhi', [900], array_values(array_unique(array_column($big, 'room_id'))));

$two = R::recommend(['room_id' => 208, 'start_slot_id' => 3, 'end_slot_id' => 4, 'participants' => 30, 'facilities' => []], $rooms, $slots, $busy, 1);
check('Permintaan Sesi 3-4: saran mempertahankan 2 sesi', [3, 4], [$two[0]['start_slot_id'], $two[0]['end_slot_id']]);

// Tipe ruangan: kelas diminta, lab sama persis kapasitasnya -> kelas menang
$typed = [
    ['id' => 1, 'name' => 'F-1', 'building_id' => 1, 'capacity' => 40, 'type' => 'kelas', 'facilities' => []],
    ['id' => 2, 'name' => 'F-2', 'building_id' => 1, 'capacity' => 30, 'type' => 'kelas', 'facilities' => []],
    ['id' => 3, 'name' => 'Lab', 'building_id' => 1, 'capacity' => 30, 'type' => 'lab', 'facilities' => []],
];
$t = R::recommend(['room_id' => 1, 'start_slot_id' => 4, 'end_slot_id' => 4, 'participants' => 30], $typed, $slots, [1 => [['15:00', '16:40']]], 2);
check('Kelas lebih diutamakan daripada lab bila skor dasar sama', [2, 3], [$t[0]['room_id'], $t[1]['room_id']]);
check('Skor lab dikurangi 10%', [100, 90], [$t[0]['score'], $t[1]['score']]);

$full = [['08:00', '20:10']];
$none = R::recommend($req, $rooms, $slots, [208 => $full, 207 => $full, 900 => $full], 3);
check('Semua ruangan penuh: tidak ada saran', [], $none);

$threw = false;
try {
    R::recommend(['room_id' => 208, 'start_slot_id' => 4, 'end_slot_id' => 2, 'participants' => 30], $rooms, $slots, $busy);
} catch (InvalidArgumentException $e) {
    $threw = true;
}
check('Sesi akhir sebelum sesi awal melempar exception', true, $threw);

if ($failed === []) {
    echo "PASS {$total}/{$total}\n";
    exit(0);
}

echo 'FAIL ' . ($total - count($failed)) . "/{$total}\n";
foreach ($failed as $f) {
    echo " - {$f}\n";
}
exit(1);
