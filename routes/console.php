<?php

use Illuminate\Support\Facades\Schedule;

// Laporan bulanan otomatis: tiap tanggal 1 pukul 06.00 untuk bulan sebelumnya.
// Jalankan `php artisan schedule:work` (lokal) atau cron `* * * * * php artisan schedule:run` (server).
Schedule::command('ruangin:laporan-bulanan')->monthlyOn(1, '06:00')->timezone(config('ruangin.timezone', 'Asia/Jakarta'));
