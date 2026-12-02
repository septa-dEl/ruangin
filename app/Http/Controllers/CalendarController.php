<?php

namespace App\Http\Controllers;

use App\Support\Clock;
use App\Models\Booking;
use App\Models\Room;
use App\Services\RoomUsage;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** F-04: kalender ketersediaan semua ruangan dalam satu hari. */
class CalendarController extends Controller
{
    public const START_HOUR = 7;
    public const END_HOUR = 21;
    public const PX_PER_HOUR = 56;

    public function index(Request $request, RoomUsage $usage): View
    {
        $tz = config('ruangin.timezone', 'Asia/Jakarta');
        $date = $this->parseDate($request->query('date'), $tz);
        $ymd = $date->toDateString();

        $rooms = Room::with('building')->where('is_active', true)->orderBy('name')->get();
        $blocks = [];

        foreach ($usage->on($ymd) as $u) {
            $isClass = $u['kind'] === RoomUsage::KIND_SCHEDULE;
            $kind = $isClass ? 'kuliah' : ($u['status'] === Booking::STATUS_APPROVED ? 'approved' : 'pending');
            $blocks[$u['room_id']][] = $this->block($kind, $u['title'], $u['start'], $u['end'], $isClass ? "Sem. {$u['class']}" : null);
        }

        // Pengajuan menunggu yang beririsan dengan blok lain di ruangan yang sama ditandai bentrok.
        foreach ($blocks as $roomId => &$list) {
            foreach ($list as $i => &$a) {
                if ($a['kind'] !== 'pending') {
                    continue;
                }
                foreach ($list as $j => $b) {
                    if ($i !== $j && $a['from'] < $b['to'] && $a['to'] > $b['from']) {
                        $a['kind'] = 'conflict';
                        $a['title'] .= ' (bentrok)';
                        break;
                    }
                }
            }
            unset($a);
        }
        unset($list);

        $hours = range(self::START_HOUR, self::END_HOUR - 1);
        $height = (self::END_HOUR - self::START_HOUR) * self::PX_PER_HOUR;

        // Garis "sekarang" hanya untuk hari ini dan hanya bila masih dalam rentang jam kalender.
        $now = Clock::now();
        $nowMinutes = $now->hour * 60 + $now->minute;
        $nowTop = ($ymd === $now->toDateString() && $nowMinutes >= self::START_HOUR * 60 && $nowMinutes < self::END_HOUR * 60)
            ? ($nowMinutes - self::START_HOUR * 60) * self::PX_PER_HOUR / 60
            : null;

        return view('calendar.index', [
            'nowTop' => $nowTop, 'nowLabel' => $now->format('H:i'),
            'date' => $date, 'rooms' => $rooms, 'blocks' => $blocks, 'hours' => $hours, 'height' => $height,
            'px' => self::PX_PER_HOUR, 'prev' => $date->subDay()->toDateString(), 'next' => $date->addDay()->toDateString(),
            'today' => Clock::today(),
        ]);
    }

    /** @return array{kind: string, title: string, sub: ?string, label: string, from: int, to: int, top: float, height: float} */
    private function block(string $kind, string $title, string $start, string $end, ?string $sub = null): array
    {
        $from = $this->minutes($start);
        $to = $this->minutes($end);
        $origin = self::START_HOUR * 60;
        $scale = self::PX_PER_HOUR / 60;

        return [
            'kind' => $kind, 'title' => $title, 'sub' => $sub,
            'label' => substr($start, 0, 5) . ' – ' . substr($end, 0, 5),
            'from' => $from, 'to' => $to,
            'top' => max(0, ($from - $origin) * $scale) + 2,
            'height' => max(24, ($to - $from) * $scale - 4),
        ];
    }

    /** Tanggal dari query string; kosong atau tidak valid kembali ke hari ini (Carbon 3 melempar galat pada format salah). */
    private function parseDate(mixed $input, string $tz): CarbonImmutable
    {
        if (is_string($input) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $input)) {
            try {
                $d = CarbonImmutable::createFromFormat('!Y-m-d', $input, $tz);
                if ($d !== false && $d->toDateString() === $input) {
                    return $d;
                }
            } catch (\Throwable) {
                // jatuh ke hari ini
            }
        }

        return Clock::now()->startOfDay();
    }

    private function minutes(string $time): int
    {
        return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
    }
}
