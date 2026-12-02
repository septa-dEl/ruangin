<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\Schedule;
use App\Models\TimeSlot;
use Illuminate\Database\Seeder;

/**
 * Cuplikan jadwal Semester 5 dari "Jadwal Kuliah Semester Gasal 2026-2027 Informatika".
 * Hanya baris yang ruangannya tidak terpakai dua kelas pada sesi yang sama di PDF;
 * impor lengkap lewat CSV (F-09) menyusul.
 */
class ScheduleSeeder extends Seeder
{
    /** [hari ISO, kode sesi, kelas, mata kuliah, dosen, ruangan] */
    private const ROWS = [
        [1, 'S3', '5A', 'Jaringan Komputer', 'Eko Budiraharjo, M.Kom', 'Lab. Pusat'],
        [1, 'S3', '5B', 'Matematika Diskrit', 'Moh. Saefur Rokhman, M.Si', 'F-207'],
        [1, 'S3', '5C', 'Metodologi Penelitian', 'Gunawan, M.Kom', 'F-211'],
        [1, 'S3', '5D', 'Data Mining', 'Hasbi Firmansyah, M.Kom', 'Lab. RPL'],
        [1, 'S4', '5A', 'Matematika Diskrit', 'Moh. Saefur Rokhman, M.Si', 'F-207'],
        [1, 'S4', '5B', 'Jaringan Komputer', 'Eko Budiraharjo, M.Kom', 'Lab. Pusat'],
        [1, 'S4', '5C', 'Data Mining', 'Hasbi Firmansyah, M.Kom', 'Lab. RPL'],
        [1, 'S4', '5D', 'Metodologi Penelitian', 'Gunawan, M.Kom', 'F-211'],
        [2, 'S3', '5A', 'Grafika Komputer', 'Ali Sofyan, M.Kom', 'Lab. Pusat'],
        [2, 'S3', '5D', 'Interaksi Manusia dan Komputer', 'Hasbi Firmansyah, M.Kom', 'F-208'],
        [3, 'S3', '5A', 'Pemrograman Framework', 'Nur Tulus Ujianto, M.Kom', 'Lab. Multimedia'],
        [3, 'S3', '5D', 'IoT (Internet of Thing)', 'Rizki Prasetyo Tulodo, M.Kom', 'Lab. Jaringan'],
        [4, 'S3', '5A', 'IoT (Internet of Thing)', 'Rizki Prasetyo Tulodo, M.Kom', 'Lab. Jaringan'],
        [4, 'S3', '5B', 'Interaksi Manusia dan Komputer', 'Hasbi Firmansyah, M.Kom', 'F-208'],
        [4, 'S3', '5D', 'Pemrograman Framework', 'Gunawan Raharjo, M.Kom', 'Lab. Pusat'],
        [4, 'S4', '5B', 'IoT (Internet of Thing)', 'Rizki Prasetyo Tulodo, M.Kom', 'Lab. Jaringan'],
        [4, 'S4', '5C', 'Interaksi Manusia dan Komputer', 'Hasbi Firmansyah, M.Kom', 'F-208'],
        [5, 'S3', '5A', 'Interaksi Manusia dan Komputer', 'Hasbi Firmansyah, M.Kom', 'F-208'],
        [5, 'S3', '5B', 'Rekayasa Perangkat Lunak', 'Bei Harira Irawan, M.Kom', 'Lab. Multimedia'],
        [5, 'S3', '5C', 'Jaringan Komputer', 'Eko Budiraharjo, M.Kom', 'Lab. Pusat'],
        [5, 'S3', '5D', 'Rekayasa Perangkat Lunak', 'Ria Indah Fitria, M.Kom', 'Lab. RPL'],
        [5, 'S4', '5D', 'Jaringan Komputer', 'Eko Budiraharjo, M.Kom', 'Lab. Pusat'],
    ];

    public function run(): void
    {
        $slots = TimeSlot::pluck('id', 'code');
        $rooms = Room::pluck('id', 'name');

        foreach (self::ROWS as [$day, $slot, $class, $course, $lecturer, $room]) {
            Schedule::updateOrCreate(
                ['room_id' => $rooms[$room], 'day_of_week' => $day, 'start_slot_id' => $slots[$slot], 'class_name' => $class],
                [
                    'end_slot_id' => $slots[$slot],
                    'course_name' => $course,
                    'lecturer' => $lecturer,
                    'semester' => '2026/2027 Gasal',
                ],
            );
        }
    }
}
