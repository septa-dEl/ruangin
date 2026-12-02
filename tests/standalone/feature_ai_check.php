<?php

declare(strict_types=1);

// Tes murni tanpa framework: php tests/standalone/feature_ai_check.php
require __DIR__ . '/../../app/Support/NaturalQueryParser.php';
require __DIR__ . '/../../app/Support/RoomScorer.php';
require __DIR__ . '/../../app/Support/BusyPredictor.php';
require __DIR__ . '/../../app/Support/AssistantIntent.php';

use App\Support\AssistantIntent as I;
use App\Support\BusyPredictor as B;
use App\Support\RoomScorer as S;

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

// ---- RoomScorer
$need = ['capacity' => 30, 'facilities' => ['smart tv']];
$fit = ['capacity' => 35, 'facilities' => ['Smart TV', 'AC']];
$huge = ['capacity' => 200, 'facilities' => ['Smart TV']];
$small = ['capacity' => 20, 'facilities' => ['Smart TV']];
$noTv = ['capacity' => 35, 'facilities' => ['AC']];

check('Muat pas dan fasilitas lengkap = 100', 100, S::score($fit, $need, null));
check('Ruangan terlalu besar skornya lebih rendah', true, S::score($huge, $need, null) < S::score($fit, $need, null));
check('Ruangan terlalu kecil: kapasitas 0, fasilitas penuh', 38, S::score($small, $need, null));
check('Tanpa fasilitas yang diminta turun', 63, S::score($noTv, $need, null));
check('Tersedia menambah skor dibanding terpakai', true, S::score($fit, $need, true) > S::score($fit, $need, false));
check('Terpakai dengan kapasitas dan fasilitas pas = 80', 80, S::score($fit, $need, false));
check('Tanpa kebutuhan dan tanpa ketersediaan = null', null, S::score($fit, ['capacity' => null, 'facilities' => []], null));
check('Hanya ketersediaan: bebas 100', 100, S::score($fit, ['capacity' => null, 'facilities' => []], true));
check('Label 90', 'Sangat cocok', S::label(90));
check('Label 70', 'Cocok', S::label(70));
check('Label 40', 'Cukup', S::label(40));

// ---- BusyPredictor (3 ruangan, hari 1 dan 4, sesi 10 dan 11)
$load = [1 => [10 => 3.0, 11 => 0.0], 4 => [10 => 1.6, 11 => 0.3]];
$cells = B::cells($load, [1, 4], [10, 11], 3);
check('4 sel dihitung', 4, count($cells));
check('Beban 3 dari 3 ruangan = penuh', 'penuh', $cells[0]['level']);
check('Beban 0 = longgar', 'longgar', $cells[1]['level']);
check('1.6 dari 3 = 0.53 ramai', 'ramai', $cells[2]['level']);
check('Rasio dibatasi 1.0', 1.0, B::cells([1 => [10 => 9.0]], [1], [10], 3)[0]['ratio']);
check('Tanpa ruangan tidak error', [], B::cells($load, [1], [10], 0));
$peaks = B::peaks($cells, 2);
check('Puncak pertama hari 1 sesi 10', [1, 10], [$peaks[0]['day'], $peaks[0]['slot_id']]);
check('Puncak kedua hari 4 sesi 10', [4, 10], [$peaks[1]['day'], $peaks[1]['slot_id']]);
check('Sel kosong tidak masuk puncak', 3, count(B::peaks($cells, 10)));
$quiet = B::quietest($cells, 1);
check('Paling lengang hari 1 sesi 11', [1, 11], [$quiet[0]['day'], $quiet[0]['slot_id']]);

// ---- AssistantIntent (hari ini Kamis 2026-10-08)
$fac = ['Smart TV', 'AC', 'PC', 'Whiteboard'];
$r = I::fromText('Besok jam berapa ruang untuk 30 orang yang kosong sore?', '2026-10-08', $fac);
check('Ruang kosong = free_rooms', 'free_rooms', $r['intent']);
check('Kapasitas 30 terbaca', 30, $r['capacity']);
check('Besok = 2026-10-09', '2026-10-09', $r['date']);
$r = I::fromText('pemesananku yang masih menunggu apa saja?', '2026-10-08', $fac);
check('Pemesananku = my_bookings', 'my_bookings', $r['intent']);
check('Menunggu = pending', 'pending', $r['status']);
$r = I::fromText('Pemesanan saya', '2026-10-08', $fac);
check('Tanpa status = null', null, $r['status']);
check('Pemesanan saya = my_bookings', 'my_bookings', $r['intent']);
$r = I::fromText('pemesanan saya yang ditolak', '2026-10-08', $fac);
check('Ditolak = rejected', 'rejected', $r['status']);
$r = I::fromText('halo apa kabar', '2026-10-08', $fac);
check('Tanpa petunjuk = help', 'help', $r['intent']);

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
