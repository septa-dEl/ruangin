<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Narasi laporan bulanan berbasis templat dan aturan. Dipakai sebagai laporan bila LLM tidak
 * tersedia, dan sebagai acuan angka. Semua angka berasal dari MonthlyReportBuilder.
 */
final class ReportNarrator
{
    private const PURPOSE = [
        'kuliah_pengganti' => 'kuliah pengganti', 'bimbingan' => 'bimbingan', 'seminar' => 'seminar',
        'rapat' => 'rapat', 'acara' => 'acara/kegiatan', 'lainnya' => 'keperluan lain',
    ];

    /**
     * @param array<string, mixed> $s hasil MonthlyReportBuilder::summarize
     */
    public static function write(array $s, string $monthLabel, ?int $prevTotal = null): string
    {
        if ($s['total'] === 0) {
            return "Tidak ada pemesanan ruangan pada {$monthLabel}.";
        }

        $st = $s['by_status'];
        $p = ["Pada {$monthLabel} tercatat {$s['total']} pemesanan: {$st['approved']} disetujui, {$st['rejected']} ditolak, "
            . "{$st['cancelled']} dibatalkan, dan {$st['pending']} masih menunggu." . self::trend($s['total'], $prevTotal)];

        if ($s['top_rooms'] !== []) {
            $names = implode(', ', array_map(fn ($r) => "{$r['name']} ({$r['bookings']} pemesanan)", $s['top_rooms']));
            $p[] = "Ruangan yang paling sering dipakai lewat pemesanan: {$names}.";
        }

        if ($s['by_purpose'] !== []) {
            $key = array_key_first($s['by_purpose']);
            $p[] = 'Keperluan terbanyak adalah ' . (self::PURPOSE[$key] ?? $key) . " ({$s['by_purpose'][$key]} pemesanan).";
        }

        $advice = [];
        if ($s['cancel_rate'] >= 20) {
            $advice[] = "Tingkat pembatalan {$s['cancel_rate']}% tergolong tinggi; pertimbangkan pengingat sebelum jadwal dimulai.";
        }
        if ($s['approval_rate'] !== null && $s['approval_rate'] < 70) {
            $advice[] = "Hanya {$s['approval_rate']}% pemesanan yang diputuskan disetujui; periksa alasan penolakan yang paling sering (kapasitas atau dokumen izin).";
        }
        if ($s['avg_fill'] !== null && $s['avg_fill'] < 50) {
            $advice[] = "Rata-rata ruangan terisi {$s['avg_fill']}% dari kapasitas; arahkan pemesan ke ruangan yang lebih kecil.";
        }
        if ($s['idle_rooms'] !== []) {
            $advice[] = count($s['idle_rooms']) . ' ruangan tidak punya pemesanan disetujui (' . implode(', ', array_slice($s['idle_rooms'], 0, 5)) . '); tinjau apakah perlu dipromosikan atau dinonaktifkan.';
        }
        if ($st['pending'] > 0) {
            $advice[] = "Masih ada {$st['pending']} pemesanan yang menunggu keputusan; selesaikan agar pemesan tidak menggantung.";
        }

        $text = implode("\n\n", $p);
        if ($advice !== []) {
            $text .= "\n\nRekomendasi:\n" . implode("\n", array_map(fn ($a) => "- {$a}", $advice));
        }

        return $text;
    }

    private static function trend(int $total, ?int $prev): string
    {
        if ($prev === null) {
            return '';
        }
        if ($prev === 0) {
            return " Bulan sebelumnya belum ada pemesanan.";
        }

        $delta = (int) round(($total - $prev) / $prev * 100);

        return match (true) {
            $delta > 0 => " Naik {$delta}% dibanding bulan sebelumnya ({$prev}).",
            $delta < 0 => ' Turun ' . abs($delta) . "% dibanding bulan sebelumnya ({$prev}).",
            default => " Sama dengan bulan sebelumnya ({$prev}).",
        };
    }
}
