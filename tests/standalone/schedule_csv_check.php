<?php

declare(strict_types=1);

// Tes murni tanpa framework: php tests/standalone/schedule_csv_check.php
require __DIR__ . '/../../app/Support/BookingRules.php';
require __DIR__ . '/../../app/Support/ScheduleCsvParser.php';

use App\Support\ScheduleCsvParser as P;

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

$slots = [
    'S1' => ['start' => '08:00', 'end' => '09:40'], 'S2' => ['start' => '10:00', 'end' => '11:40'],
    'S3' => ['start' => '13:00', 'end' => '14:40'], 'S4' => ['start' => '15:00', 'end' => '16:40'],
    'SR1' => ['start' => '16:30', 'end' => '18:10'],
];
$rooms = ['F-208', 'Lab. Pusat'];
$head = "hari,sesi_awal,sesi_akhir,kelas,mata_kuliah,dosen,ruangan\n";

// templat valid
$r = P::parse(P::template(), $slots, ['Lab. Pusat']);
check('Templat tanpa galat', [], $r['errors']);
check('Templat 2 baris', 2, count($r['rows']));
check('Hari Kamis = 4', 4, $r['rows'][1]['day']);
check('Dosen dengan koma dalam tanda kutip utuh', 'Gunawan Raharjo, M.Kom', $r['rows'][1]['lecturer']);
check('Rentang sesi S3-S4', ['S3', 'S4'], [$r['rows'][1]['start'], $r['rows'][1]['end']]);

// sesi_akhir opsional, hari angka, nama ruangan tak peka huruf besar
$r = P::parse("hari,sesi_awal,kelas,mata_kuliah,dosen,ruangan\n1,s1,5A,Kalkulus,Dosen A,f-208\n", $slots, $rooms);
check('Tanpa kolom sesi_akhir diterima', [], $r['errors']);
check('sesi_akhir bawaan = sesi_awal', 'S1', $r['rows'][0]['end']);
check('Nama ruangan dikanonkan', 'F-208', $r['rows'][0]['room']);

// pemisah titik koma, BOM, CRLF
$r = P::parse("\xEF\xBB\xBFhari;sesi_awal;kelas;mata_kuliah;dosen;ruangan\r\nRabu;S2;5B;Basis Data;Dosen B;F-208\r\n", $slots, $rooms);
check('Titik koma, BOM, dan CRLF diterima', [[], 3], [$r['errors'], $r['rows'][0]['day']]);

// galat per baris
$bad = $head . "Hari Libur,S9,S1,5A,MK,Dosen,Ruang X\nSenin,S3,S2,5A,MK,Dosen,F-208\nSenin,S1,S1,,MK,Dosen,F-208\n";
$r = P::parse($bad, $slots, $rooms);
check('3 baris bermasalah', [2, 3, 4], array_column($r['errors'], 'line'));
check('Tidak ada baris dipakai bila ada galat', [], $r['rows']);
check('Pesan hari tak dikenal', true, str_contains($r['errors'][0]['message'], 'hari "Hari Libur"'));
check('Pesan ruangan tak ada', true, str_contains($r['errors'][0]['message'], 'Ruang X'));
check('Pesan sesi terbalik', true, str_contains($r['errors'][1]['message'], 'lebih awal'));
check('Pesan kelas kosong', true, str_contains($r['errors'][2]['message'], 'kelas kosong'));

// bentrok antarbaris
$conf = $head . "Senin,S4,S4,5A,MK1,D1,F-208\nSenin,SR1,SR1,5B,MK2,D2,F-208\nSenin,S3,S3,5C,MK3,D3,F-208\nSelasa,S4,S4,5A,MK1,D1,F-208\n";
$r = P::parse($conf, $slots, $rooms);
check('Hanya S4 vs SR1 yang bentrok (irisan 10 menit)', [[3, 'bentrok dengan baris 2']], array_map(fn ($e) => [$e['line'], substr($e['message'], 0, 22)], $r['errors']));
$ok = $head . "Senin,S3,S3,5A,MK1,D1,F-208\nSenin,S4,S4,5B,MK2,D2,F-208\nSenin,S4,S4,5C,MK3,D3,Lab. Pusat\n";
check('Sesi bersebelahan dan ruangan beda tidak bentrok', [], P::parse($ok, $slots, $rooms)['errors']);

// struktur file
check('File kosong', 'File kosong.', P::parse("  \n\n", $slots, $rooms)['errors'][0]['message']);
check('Kolom wajib hilang', true, str_contains(P::parse("hari,kelas\nSenin,5A\n", $slots, $rooms)['errors'][0]['message'], 'sesi_awal'));
$many = $head . str_repeat("Senin,S1,S1,5A,MK,D,F-208\n", 501);
check('Lebih dari 500 baris ditolak', true, str_contains(P::parse($many, $slots, $rooms)['errors'][0]['message'], 'Maksimal 500'));
$latin = "hari,sesi_awal,kelas,mata_kuliah,dosen,ruangan\nSenin,S1,5A,Pengantar,Dr. Andr\xE9,F-208\n";
check('Windows-1252 dikonversi ke UTF-8', 'Dr. André', P::parse($latin, $slots, $rooms)['rows'][0]['lecturer']);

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
