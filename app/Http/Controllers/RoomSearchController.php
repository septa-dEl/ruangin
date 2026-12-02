<?php

namespace App\Http\Controllers;

use App\Support\Input;
use App\Models\Building;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Services\AiSchedulerService;
use App\Support\RoomScorer;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Cari Ruangan (F-04, F-12): kalimat bebas lewat AI, atau filter tanggal, sesi, kapasitas, gedung. */
class RoomSearchController extends Controller
{
    public function __construct(private readonly AiSchedulerService $ai)
    {
    }

    public function index(Request $request): View
    {
        // Cari dengan AI: kalimat bebas diurai menjadi filter; isian manual menimpa hasil urai.
        $parsed = null;
        $q = mb_substr(trim(Input::text($request, 'q')), 0, 300);
        if ($q !== '') {
            $parsed = $this->ai->parseRequest($q);
        }

        $capacity = $request->integer('capacity') ?: ($parsed['capacity'] ?? null);
        $capacity = $capacity !== null && $capacity > 0 && $capacity <= 1000 ? (int) $capacity : null;
        // Tanggal dan kode sesi dari query string tidak dipercaya: format salah diabaikan, bukan menjadi galat 500.
        $date = $this->validDate(Input::text($request, 'date')) ?? $this->validDate((string) ($parsed['date'] ?? ''));
        $slotCode = preg_match('/^[A-Za-z0-9]{1,5}$/', Input::text($request, 'slot')) ? Input::text($request, 'slot') : '';
        $slotCodes = $slotCode !== '' ? [$slotCode] : ($parsed['slot_codes'] ?? []);
        $facilityNames = $parsed['facilities'] ?? [];

        $availability = null;
        $prefill = [];
        if ($date && $slotCodes) {
            $availability = $this->ai->availability(['date' => $date, 'slot_codes' => $slotCodes]);

            $slots = TimeSlot::whereIn('code', $slotCodes)->orderBy('start_time')->get();
            if ($slots->isNotEmpty()) {
                $prefill = [
                    'date' => $date,
                    'start_slot_id' => $slots->first()->id,
                    'end_slot_id' => $slots->last()->id,
                ];
            }
        }
        if ($capacity) {
            $prefill['participants'] = $capacity;
        }

        $rooms = Room::query()
            ->with(['building', 'facilities'])
            ->where('is_active', true)
            ->when($capacity, fn ($query, $c) => $query->where('capacity', '>=', $c))
            ->when($request->integer('building'), fn ($query, $b) => $query->where('building_id', $b))
            ->when($facilityNames, function ($query, $names) {
                foreach ($names as $name) {
                    $query->whereHas('facilities', fn ($fq) => $fq->whereRaw('LOWER(name) = ?', [$name]));
                }
            })
            ->orderBy('name')
            ->get();

        // Skor kecocokan (PHP murni): hanya bila ada kebutuhan yang bisa dinilai.
        $need = ['capacity' => $capacity, 'facilities' => $facilityNames];
        $scores = [];
        foreach ($rooms as $r) {
            $score = RoomScorer::score(
                ['capacity' => $r->capacity, 'facilities' => $r->facilities->pluck('name')->all()],
                $need,
                $availability === null ? null : ($availability[$r->id] ?? false),
            );
            if ($score !== null) {
                $scores[$r->id] = $score;
            }
        }
        if ($scores !== []) {
            $rooms = $rooms->sortBy([
                fn ($a, $b) => ($availability[$b->id] ?? false) <=> ($availability[$a->id] ?? false),
                fn ($a, $b) => ($scores[$b->id] ?? 0) <=> ($scores[$a->id] ?? 0),
            ])->values();
        }

        return view('rooms.index', [
            'rooms' => $rooms,
            'buildings' => Building::orderBy('name')->get(),
            'slots' => TimeSlot::orderBy('start_time')->get(),
            'q' => $q,
            'parsed' => $parsed,
            'availability' => $availability,
            'scores' => $scores,
            'prefill' => $prefill,
            'filters' => ['date' => $date, 'slot' => $slotCodes[0] ?? '', 'capacity' => $capacity],
        ]);
    }

    private function validDate(string $value): ?string
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $d !== false && $d->format('Y-m-d') === $value ? $value : null;
    }
}
