<?php

namespace App\Http\Controllers\Admin;

use App\Support\Audit;
use App\Http\Controllers\Controller;
use App\Models\MonthlyReport;
use App\Services\MonthlyReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Laporan Bulanan: daftar, buat manual untuk satu bulan, dan lihat/cetak. */
class MonthlyReportController extends Controller
{
    public function index(): View
    {
        $tz = config('ruangin.timezone', 'Asia/Jakarta');

        return view('admin.reports.index', [
            'reports' => MonthlyReport::orderByDesc('period')->get(),
            'defaultMonth' => \App\Support\Clock::now()->subMonthNoOverflow()->format('Y-m'),
            'maxMonth' => \App\Support\Clock::now()->format('Y-m'),
        ]);
    }

    public function store(Request $request, MonthlyReportService $service): RedirectResponse
    {
        $tz = config('ruangin.timezone', 'Asia/Jakarta');
        $max = \App\Support\Clock::now()->format('Y-m');

        $data = $request->validate([
            'bulan' => ['required', 'date_format:Y-m', 'before_or_equal:' . $max],
        ], [
            'bulan.required' => 'Pilih bulan laporan.',
            'bulan.date_format' => 'Format bulan tidak valid.',
            'bulan.before_or_equal' => 'Laporan tidak bisa dibuat untuk bulan yang belum berjalan.',
        ]);

        $report = $service->generate(CarbonImmutable::createFromFormat('!Y-m', $data['bulan'], $tz));

        Audit::log('schedule.report_generated', "Laporan {$report->label()} dibuat.", $report);

        return redirect()->route('admin.reports.show', $report)->with('status', "Laporan {$report->label()} dibuat.");
    }

    public function show(MonthlyReport $report): View
    {
        return view('admin.reports.show', ['report' => $report]);
    }
}
