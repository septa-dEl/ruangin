<?php

namespace App\Services;

use App\Support\Clock;
use App\Models\Facility;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Support\AssistantIntent;
use App\Support\BookingRules;
use App\Support\NaturalQueryParser;
use App\Support\SlotRecommender;
use DateTimeImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * AI Smart Scheduler. Logika constraint (bentrok, kapasitas, fasilitas, skor) berjalan di PHP
 * lewat SlotRecommender. API LLM hanya dipakai untuk mengurai kalimat bebas (F-12); bila gagal,
 * NaturalQueryParser mengambil alih sehingga pemesanan tetap berjalan (NF-06).
 */
class AiSchedulerService
{
    public function __construct(private readonly RoomUsage $usage = new RoomUsage())
    {
    }

    /**
     * Saran ruangan/waktu pengganti untuk pemesanan yang bentrok (F-10).
     *
     * @param array<string, mixed> $data room_id, start_slot_id, end_slot_id, date, participants
     * @return array<int, array<string, mixed>> kosong bila tidak ada kandidat
     */
    public function suggestAlternatives(array $data, int $limit = 3): array
    {
        $rooms = $this->roomsForRecommender();
        $slots = $this->slotsForRecommender();
        $busy = $this->busyMap((string) $data['date']);

        return SlotRecommender::recommend(
            [
                'room_id' => (int) $data['room_id'],
                'start_slot_id' => (int) $data['start_slot_id'],
                'end_slot_id' => (int) $data['end_slot_id'],
                'participants' => (int) $data['participants'],
                'facilities' => $data['facilities'] ?? [],
            ],
            array_values($rooms),
            $slots,
            $busy,
            $limit,
        );
    }

    /**
     * Ubah kalimat bebas menjadi filter terstruktur (F-12). LLM dicoba lebih dulu, fallback ke aturan.
     *
     * @return array{capacity: ?int, date: ?string, slot_codes: array<int, string>, facilities: array<int, string>, source: string}
     */
    public function parseRequest(string $text, ?string $today = null): array
    {
        $today ??= Clock::today();
        $facilities = Facility::pluck('name')->all();

        $viaLlm = $this->parseWithLlm($text, $today, $facilities);
        if ($viaLlm !== null) {
            return $viaLlm + ['source' => 'llm'];
        }

        return NaturalQueryParser::parse($text, $today, $facilities) + ['source' => 'rules'];
    }

    /**
     * Ketersediaan tiap ruangan untuk tanggal dan sesi hasil parsing; null bila belum cukup informasi.
     *
     * @param array{date: ?string, slot_codes: array<int, string>} $parsed
     * @return array<int, bool>|null room_id => bebas
     */
    public function availability(array $parsed): ?array
    {
        if ($parsed['date'] === null || $parsed['slot_codes'] === []) {
            return null;
        }

        $slots = TimeSlot::whereIn('code', $parsed['slot_codes'])->orderBy('start_time')->get();
        if ($slots->isEmpty()) {
            return null;
        }

        [$start, $end] = BookingRules::rangeFromSlots(
            ['start_time' => $slots->first()->start_time, 'end_time' => $slots->first()->end_time],
            ['start_time' => $slots->last()->start_time, 'end_time' => $slots->last()->end_time],
        );

        $busy = $this->busyMap($parsed['date']);
        $result = [];
        foreach (Room::where('is_active', true)->pluck('id') as $roomId) {
            $free = true;
            foreach ($busy[$roomId] ?? [] as [$s, $e]) {
                if (BookingRules::overlaps($start, $end, $s, $e)) {
                    $free = false;
                    break;
                }
            }
            $result[$roomId] = $free;
        }

        return $result;
    }

    /** @return array<int, array<int, array{0: string, 1: string}>> room_id => interval terpakai */
    public function busyMap(string $date): array
    {
        return $this->usage->busyMap($date);
    }

    /** @return array<int, array<string, mixed>> */
    public function roomsForRecommender(): array
    {
        return Room::with('facilities')->where('is_active', true)->get()
            ->mapWithKeys(fn (Room $r) => [$r->id => [
                'id' => $r->id,
                'name' => $r->name,
                'building_id' => $r->building_id,
                'capacity' => $r->capacity,
                'type' => $r->type,
                'facilities' => $r->facilities->pluck('name')->all(),
            ]])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function slotsForRecommender(): array
    {
        return TimeSlot::orderBy('start_time')->get()
            ->map(fn (TimeSlot $s) => [
                'id' => $s->id, 'label' => $s->label,
                'start_time' => $s->start_time, 'end_time' => $s->end_time,
            ])
            ->all();
    }

    /**
     * @param array<int, string> $facilities
     * @return array{capacity: ?int, date: ?string, slot_codes: array<int, string>, facilities: array<int, string>}|null
     */
    private function parseWithLlm(string $text, string $today, array $facilities): ?array
    {
        $key = config('ruangin.ai.key');
        if (!$key) {
            return null;
        }

        $codes = TimeSlot::pluck('code')->all();
        $system = 'Ubah permintaan ruangan kampus menjadi JSON saja, tanpa teks lain. Kunci: '
            . 'capacity (integer atau null), date (YYYY-MM-DD atau null), '
            . 'slot_codes (array dari ' . implode(', ', $codes) . '), '
            . 'facilities (array, hanya dari: ' . implode(', ', $facilities) . '). '
            . "Hari ini {$today}; nama hari tanpa keterangan lain berarti kemunculan berikutnya setelah hari ini. "
            . 'Pagi = S1,S2; siang = S3; sore = S3,S4; malam = SR1,SR2.';

        $json = $this->callLlm($system, $text, 300);

        return $json !== null ? $this->sanitize($json, $codes, $facilities) : null;
    }

    /**
     * Tentukan maksud pertanyaan asisten. LLM dicoba lebih dulu; keluarannya divalidasi ulang,
     * bila gagal dipakai AssistantIntent berbasis aturan.
     *
     * @return array{intent: string, status: ?string, capacity: ?int, date: ?string, slot_codes: array<int, string>, facilities: array<int, string>, source: string}
     */
    public function classify(string $text, ?string $today = null): array
    {
        $today ??= Clock::today();
        $facilities = Facility::pluck('name')->all();
        $codes = TimeSlot::pluck('code')->all();

        if (config('ruangin.ai.key')) {
            $system = 'Tentukan maksud pertanyaan pengguna aplikasi pemesanan ruangan kampus. Balas JSON saja. Kunci: '
                . 'intent (free_rooms = mencari ruangan kosong, my_bookings = menanyakan pemesanan miliknya, help = lainnya), '
                . 'status (pending, approved, rejected, cancelled, atau null; hanya untuk my_bookings), '
                . 'capacity (integer atau null), date (YYYY-MM-DD atau null), '
                . 'slot_codes (array dari ' . implode(', ', $codes) . '), '
                . 'facilities (array, hanya dari: ' . implode(', ', $facilities) . '). '
                . "Hari ini {$today}; nama hari tanpa keterangan lain berarti kemunculan berikutnya setelah hari ini. "
                . 'Pagi = S1,S2; siang = S3; sore = S3,S4; malam = SR1,SR2.';
            $json = $this->callLlm($system, $text, 300);

            if ($json !== null && in_array($json['intent'] ?? null, AssistantIntent::INTENTS, true)) {
                $status = in_array($json['status'] ?? null, AssistantIntent::STATUSES, true) ? $json['status'] : null;

                return ['intent' => $json['intent'], 'status' => $status]
                    + $this->sanitize($json, $codes, $facilities) + ['source' => 'llm'];
            }
        }

        return AssistantIntent::fromText($text, $today, $facilities) + ['source' => 'rules'];
    }

    /**
     * Pintu masuk JSON-LLM untuk layanan lain (mis. BookingValidator). Keluaran tetap tidak tepercaya: pemanggil wajib memvalidasi.
     *
     * @return array<string, mixed>|null
     */
    public function askJson(string $system, string $text, int $maxTokens = 200): ?array
    {
        return $this->callLlm($system, $text, $maxTokens);
    }

    /** @return array<string, mixed>|null JSON hasil LLM, null bila gagal atau tidak dikonfigurasi */
    private function callLlm(string $system, string $text, int $maxTokens): ?array
    {
        $raw = $this->callLlmText($system, $text, $maxTokens, json: true);
        if ($raw !== null) {
            // Jaga-jaga bila model tetap membungkus JSON dengan pagar kode ```json ... ```.
            $raw = trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($raw)));
        }
        $json = $raw === null ? null : json_decode($raw, true);
        // Model sering menambah kalimat pengantar: ambil objek JSON terluar bila penguraian langsung gagal.
        if (!is_array($json) && $raw !== null && ($i = strpos($raw, '{')) !== false && ($j = strrpos($raw, '}')) > $i) {
            $json = json_decode(substr($raw, $i, $j - $i + 1), true);
        }

        return is_array($json) ? $json : null;
    }

    /**
     * Panggil NVIDIA API Catalog (chat/completions, format OpenAI). Kunci dikirim lewat header Authorization,
     * bukan URL, supaya tidak tercatat di log. Mode $json hanya menambah instruksi "balas dengan satu objek JSON"
     * (tidak semua model mendukung response_format); penguraian dan validasi dilakukan pemanggil.
     *
     * @return string|null teks mentah dari LLM, null bila gagal atau tidak dikonfigurasi
     */
    private function callLlmText(string $system, string $text, int $maxTokens, bool $throttle = true, ?int $timeout = null, bool $json = false): ?string
    {
        $key = config('ruangin.ai.key');
        if (!$key) {
            return null;
        }

        // Batas panggilan LLM per pengguna (atau IP) supaya kuota API tidak habis; melewati batas = jalur aturan.
        if ($throttle) {
            $who = auth()->id() ?? request()->ip() ?? 'anon';
            if (!RateLimiter::attempt("llm:{$who}", (int) config('ruangin.ai.per_minute', 20), fn () => true, 60)) {
                return null;
            }
        }

        if ($json) {
            $system .= "\nBalas HANYA dengan satu objek JSON valid, tanpa teks lain, tanpa pagar kode markdown.";
        }

        try {
            // User-Agent kustom: gateway NVIDIA kadang menolak (403) klien dengan UA bawaan SDK.
            $response = Http::withToken((string) $key)
                ->withUserAgent('Ruangin/1.0')
                ->acceptJson()
                ->timeout($timeout ?? (int) config('ruangin.ai.timeout', 8))
                ->post(config('ruangin.ai.base_url', 'https://integrate.api.nvidia.com/v1') . '/chat/completions', [
                    'model' => (string) config('ruangin.ai.model', 'meta/llama-3.3-70b-instruct'),
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $text],
                    ],
                    'max_tokens' => $maxTokens,
                    'temperature' => 0.2,
                    'stream' => false,
                ]);

            if (!$response->successful()) {
                return null;
            }

            // Model "berpikir" bisa menyertakan blok <think>; jawaban kosong atau tanpa konten dianggap gagal.
            $out = $response->json('choices.0.message.content');
            $out = is_string($out) ? trim((string) preg_replace('#<think>.*?</think>#s', '', $out)) : '';

            return $out !== '' ? $out : null;
        } catch (Throwable $e) {
            Log::warning('Panggilan LLM gagal, memakai aturan: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Narasi laporan bulanan dari angka agregat (tanpa data pribadi). Null bila LLM tidak tersedia,
     * pemanggil lalu memakai ReportNarrator.
     *
     * @param array<string, mixed> $stats
     */
    public function narrateReport(array $stats, string $monthLabel): ?string
    {
        $system = 'Kamu menulis laporan bulanan penggunaan ruangan kampus untuk admin sarana prasarana, dalam bahasa Indonesia, '
            . '3 sampai 4 paragraf pendek lalu daftar rekomendasi singkat diawali "- ". Hanya gunakan angka yang ada di data, '
            . 'jangan mengarang angka, nama, atau penyebab. Tanpa judul dan tanpa markdown selain daftar.';
        $out = $this->callLlmText($system, "Periode: {$monthLabel}\nData: " . json_encode($stats, JSON_UNESCAPED_UNICODE), 700, false, (int) config('ruangin.ai.report_timeout', 30));

        return $out !== null && mb_strlen($out) <= 4000 ? trim($out) : null;
    }

    /**
     * Keluaran LLM tidak dipercaya begitu saja: setiap kolom divalidasi ulang.
     *
     * @param array<string, mixed> $json
     * @param array<int, string> $codes
     * @param array<int, string> $facilities
     * @return array{capacity: ?int, date: ?string, slot_codes: array<int, string>, facilities: array<int, string>}
     */
    private function sanitize(array $json, array $codes, array $facilities): array
    {
        $capacity = isset($json['capacity']) && is_numeric($json['capacity']) && (int) $json['capacity'] > 0
            ? (int) $json['capacity'] : null;

        $date = null;
        if (isset($json['date']) && is_string($json['date'])) {
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $json['date']);
            $date = ($d !== false && $d->format('Y-m-d') === $json['date']) ? $json['date'] : null;
        }

        $known = array_map('mb_strtolower', $facilities);

        return [
            'capacity' => $capacity,
            'date' => $date,
            'slot_codes' => array_values(array_intersect($codes, (array) ($json['slot_codes'] ?? []))),
            'facilities' => array_values(array_intersect($known, array_map('mb_strtolower', (array) ($json['facilities'] ?? [])))),
        ];
    }
}
