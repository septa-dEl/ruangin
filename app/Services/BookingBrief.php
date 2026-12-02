<?php

namespace App\Services;

use App\Models\Booking;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Bahan keputusan admin untuk pengajuan yang menunggu: ringkasan dan penanda risiko.
 * Semua angka dihitung dari database (bukan oleh LLM), sehingga penanda tidak bisa dikarang model.
 * Ringkasan LLM (kolom ai_summary) hanya narasi; bila kosong dipakai ringkasan aturan.
 */
class BookingBrief
{
    /**
     * @param  Collection<int, Booking>  $bookings pengajuan (relasi user, room, startSlot, endSlot sudah dimuat)
     * @return array<int, array{summary: string, source: string, flags: array<int, array{level: string, text: string}>}>
     */
    public function forPending(Collection $bookings): array
    {
        $out = [];
        foreach ($bookings->where('status', Booking::STATUS_PENDING) as $b) {
            $out[$b->id] = [
                'summary' => $b->ai_summary ?: $this->summary($b),
                'source' => $b->ai_summary ? 'llm' : 'rules',
                'flags' => $this->flags($b),
            ];
        }

        return $out;
    }

    public function summary(Booking $b): string
    {
        $type = Booking::PURPOSE_TYPES[$b->purpose_type] ?? $b->purpose_type;
        $pct = $b->room->capacity > 0 ? (int) round($b->participants / $b->room->capacity * 100) : 0;

        return sprintf(
            '%s (%s) mengajukan %s "%s" di %s pada %s pukul %s-%s untuk %d orang (%d%% kapasitas). %s.',
            $b->user->name, $b->user->role, mb_strtolower($type), $b->title, $b->room->name,
            $b->date->locale('id')->translatedFormat('l, j M Y'),
            substr($b->startSlot->start_time, 0, 5), substr($b->endSlot->end_time, 0, 5),
            $b->participants, $pct,
            $b->permit_document ? 'Dokumen izin terlampir' : 'Tidak ada dokumen izin',
        );
    }

    /** @return array<int, array{level: string, text: string}> level: ok | warn */
    public function flags(Booking $b): array
    {
        $flags = [];

        $flags[] = $b->permit_document
            ? ['level' => 'ok', 'text' => 'Dokumen izin terlampir']
            : ['level' => 'warn', 'text' => 'Tanpa dokumen izin'];

        $cap = (int) $b->room->capacity;
        if ($cap > 0) {
            $ratio = $b->participants / $cap;
            if ($ratio >= 0.9) {
                $flags[] = ['level' => 'warn', 'text' => "Peserta mendekati batas kapasitas ({$b->participants} dari {$cap})"];
            } elseif ($cap >= 40 && $ratio < 0.25) {
                $flags[] = ['level' => 'warn', 'text' => "Ruangan jauh lebih besar dari kebutuhan ({$b->participants} dari {$cap} kursi)"];
            } else {
                $flags[] = ['level' => 'ok', 'text' => 'Kapasitas wajar (' . (int) round($ratio * 100) . '% terisi)'];
            }
        }

        $rivals = Booking::query()
            ->where('status', Booking::STATUS_PENDING)->where('room_id', $b->room_id)
            ->whereDate('date', $b->date->toDateString())->where('id', '!=', $b->id)->count();
        if ($rivals > 0) {
            $flags[] = ['level' => 'warn', 'text' => "{$rivals} pengajuan lain menunggu di ruangan dan tanggal yang sama"];
        }

        $week = CarbonImmutable::parse($b->date->toDateString());
        $active = Booking::query()
            ->where('user_id', $b->user_id)->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_APPROVED])
            ->whereBetween('date', [$week->startOfWeek()->toDateString(), $week->endOfWeek()->toDateString()])
            ->where('id', '!=', $b->id)->count();
        $max = (int) config('ruangin.validation.max_active_per_week', 5);
        if ($max > 0 && $active + 1 >= $max) {
            $flags[] = ['level' => 'warn', 'text' => 'Pemohon sudah punya ' . ($active + 1) . ' pemesanan aktif minggu itu'];
        }

        $rejected = Booking::where('user_id', $b->user_id)->where('status', Booking::STATUS_REJECTED)->count();
        if ($rejected >= 2) {
            $flags[] = ['level' => 'warn', 'text' => "Pemohon pernah ditolak {$rejected} kali"];
        }

        $days = CarbonImmutable::parse(Clock::today())->diffInDays($b->date, false);
        if ($days <= 1) {
            $flags[] = ['level' => 'warn', 'text' => 'Kegiatan kurang dari 2 hari lagi, segera putuskan'];
        }

        return $flags;
    }
}
