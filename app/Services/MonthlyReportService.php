<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\MonthlyReport;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Support\MonthlyReportBuilder;
use App\Support\ReportNarrator;
use Carbon\CarbonImmutable;

/**
 * Laporan bulanan otomatis. Angka dihitung PHP (MonthlyReportBuilder); narasi ditulis LLM bila tersedia
 * (hanya menerima angka agregat), selain itu memakai ReportNarrator berbasis aturan.
 */
class MonthlyReportService
{
    public function __construct(private readonly AiSchedulerService $ai)
    {
    }

    public function generate(CarbonImmutable $month): MonthlyReport
    {
        $month = $month->startOfMonth();
        $label = $month->locale('id')->translatedFormat('F Y');

        $stats = $this->stats($month);
        $prevTotal = $this->stats($month->subMonth())['total'];
        $stats['prev_total'] = $prevTotal;

        $llm = $this->ai->narrateReport($stats, $label);

        return MonthlyReport::updateOrCreate(
            ['period' => $month->format('Y-m')],
            [
                'stats' => $stats,
                'narrative' => $llm ?? ReportNarrator::write($stats, $label, $prevTotal),
                'source' => $llm !== null ? 'llm' : 'rules',
                'generated_at' => now(),
            ],
        );
    }

    /** @return array<string, mixed> */
    private function stats(CarbonImmutable $month): array
    {
        $slotIndex = TimeSlot::orderBy('start_time')->pluck('id')->values()->flip()->all();

        $rows = Booking::with('user:id,role')
            ->whereBetween('date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->get()
            ->map(fn (Booking $b) => [
                'room_id' => $b->room_id,
                'status' => $b->status,
                'role' => $b->user?->role ?? 'mahasiswa',
                'purpose_type' => $b->purpose_type,
                'participants' => $b->participants,
                'slots' => max(1, ($slotIndex[$b->end_slot_id] ?? 0) - ($slotIndex[$b->start_slot_id] ?? 0) + 1),
            ])->all();

        $rooms = Room::where('is_active', true)->get()
            ->mapWithKeys(fn (Room $r) => [$r->id => ['name' => $r->name, 'capacity' => $r->capacity]])->all();

        return MonthlyReportBuilder::summarize($rows, $rooms);
    }
}
