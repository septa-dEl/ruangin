<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Sumber tunggal "sekarang" untuk seluruh aplikasi.
 *
 * Jam peladen (komputer yang menjalankan Laravel) bisa meleset atau salah zona waktu. Karena itu jam peramban
 * pengguna, yang dikirim skrip kecil lewat cookie `ruangin_clock` (epoch milidetik), dipakai lebih dulu dan
 * diubah ke zona waktu kampus. Tanpa cookie yang sah, atau bila RUANGIN_TRUST_BROWSER_CLOCK=false, dipakai
 * jam peladen. Jam peramban bisa dipalsukan pengguna, jadi selisihnya dengan jam peladen dibatasi
 * (ruangin.clock_max_drift_minutes); di produksi dengan jam peladen yang benar (NTP) sebaiknya dimatikan.
 */
final class Clock
{
    public const COOKIE = 'ruangin_clock';

    /** Batas kewajaran: 2020-01-01 sampai 2100-01-01 (milidetik). */
    private const MIN_MS = 1_577_836_800_000;
    private const MAX_MS = 4_102_444_800_000;

    public static function now(?Request $request = null): CarbonImmutable
    {
        $tz = (string) config('ruangin.timezone', 'Asia/Jakarta');
        $server = CarbonImmutable::now($tz);
        $ms = config('ruangin.trust_browser_clock', true) ? self::browserMillis($request ?? request()) : null;

        // Cookie bisa dipalsukan: jam peramban yang menyimpang jauh dari jam peladen diabaikan (0 = tanpa batas).
        $cap = (int) config('ruangin.clock_max_drift_minutes', 60) * 60_000;
        if ($ms !== null && $cap > 0 && abs($ms - $server->getTimestampMs()) > $cap) {
            $ms = null;
        }

        return $ms !== null ? CarbonImmutable::createFromTimestampMs($ms, $tz) : $server;
    }

    public static function today(?Request $request = null): string
    {
        return self::now($request)->toDateString();
    }

    /**
     * Dibaca dari header Cookie mentah: cookie buatan JavaScript tidak terenkripsi sehingga
     * dibuang oleh middleware EncryptCookies bawaan Laravel.
     */
    private static function browserMillis(?Request $request): ?int
    {
        if ($request === null || !preg_match('/(?:^|;\s*)' . self::COOKIE . '=(\d{13})(?:;|$)/', (string) $request->header('Cookie', ''), $m)) {
            return null;
        }
        $ms = (int) $m[1];

        return $ms >= self::MIN_MS && $ms <= self::MAX_MS ? $ms : null;
    }
}
