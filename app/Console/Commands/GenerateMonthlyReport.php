<?php

namespace App\Console\Commands;

use App\Services\MonthlyReportService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class GenerateMonthlyReport extends Command
{
    protected $signature = 'ruangin:laporan-bulanan {--bulan= : Periode YYYY-MM, bawaan bulan lalu}';

    protected $description = 'Buat laporan penggunaan ruangan bulanan (dijadwalkan tiap tanggal 1)';

    public function handle(MonthlyReportService $reports): int
    {
        $tz = config('ruangin.timezone', 'Asia/Jakarta');
        $opt = $this->option('bulan');

        if ($opt) {
            // Carbon 3 melempar galat (bukan false) pada format yang salah.
            try {
                $month = CarbonImmutable::createFromFormat('!Y-m', (string) $opt, $tz);
            } catch (\Throwable) {
                $month = false;
            }
            if ($month === false || $month->format('Y-m') !== $opt) {
                $this->error('Format bulan harus YYYY-MM.');

                return self::FAILURE;
            }
        } else {
            $month = CarbonImmutable::now($tz)->subMonthNoOverflow()->startOfMonth();
        }

        $report = $reports->generate($month);
        $this->info("Laporan {$report->label()} dibuat ({$report->source}).");

        return self::SUCCESS;
    }
}
