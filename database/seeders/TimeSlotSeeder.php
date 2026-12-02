<?php

namespace Database\Seeders;

use App\Models\TimeSlot;
use Illuminate\Database\Seeder;

class TimeSlotSeeder extends Seeder
{
    /** Sesi kuliah tetap Prodi S1 Informatika (jadwal semester gasal 2026/2027). */
    public const SLOTS = [
        ['code' => 'S1', 'label' => 'Sesi 1', 'start_time' => '08:00', 'end_time' => '09:40'],
        ['code' => 'S2', 'label' => 'Sesi 2', 'start_time' => '10:00', 'end_time' => '11:40'],
        ['code' => 'S3', 'label' => 'Sesi 3', 'start_time' => '13:00', 'end_time' => '14:40'],
        ['code' => 'S4', 'label' => 'Sesi 4', 'start_time' => '15:00', 'end_time' => '16:40'],
        ['code' => 'SR1', 'label' => 'Sore 1', 'start_time' => '16:30', 'end_time' => '18:10'],
        ['code' => 'SR2', 'label' => 'Sore 2', 'start_time' => '18:30', 'end_time' => '20:10'],
    ];

    public function run(): void
    {
        foreach (self::SLOTS as $slot) {
            TimeSlot::updateOrCreate(['code' => $slot['code']], $slot);
        }
    }
}
