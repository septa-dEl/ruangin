<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/** "Sekarang" mengikuti jam peramban (cookie ruangin_clock), bukan jam peladen. */
class ClockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-10-12 09:00:00', 'Asia/Jakarta')); // jam peladen WIB (Senin); zona app bisa UTC
        $this->seed(DatabaseSeeder::class);
        config(['ruangin.clock_max_drift_minutes' => 0]); // tes di bawah mensimulasikan selisih berhari-hari
    }

    private function cookie(string $campusTime): string
    {
        return 'ruangin_clock=' . CarbonImmutable::parse($campusTime, 'Asia/Jakarta')->getTimestampMs();
    }

    private function request(string $cookieHeader): Request
    {
        return Request::create('/', 'GET', [], [], [], ['HTTP_COOKIE' => $cookieHeader]);
    }

    public function test_jam_peramban_dipakai_dan_diubah_ke_zona_waktu_kampus(): void
    {
        $now = Clock::now($this->request('foo=bar; ' . $this->cookie('2026-10-14 10:30:00')));

        $this->assertSame('2026-10-14 10:30', $now->format('Y-m-d H:i'));
        $this->assertSame('Asia/Jakarta', $now->getTimezone()->getName());
        $this->assertSame('2026-10-14', Clock::today($this->request($this->cookie('2026-10-14 23:59:00'))));
    }

    public function test_cookie_tidak_sah_jatuh_ke_jam_peladen(): void
    {
        $server = Clock::now($this->request(''))->format('Y-m-d');
        $this->assertSame('2026-10-12', $server);

        foreach (['ruangin_clock=abc', 'ruangin_clock=123', 'ruangin_clock=99999999999999', 'ruangin_clock=1000000000000', 'xruangin_clock=1790000000000'] as $bad) {
            $this->assertSame($server, Clock::now($this->request($bad))->format('Y-m-d'), $bad);
        }
    }

    public function test_jam_peramban_bisa_dimatikan_lewat_konfigurasi(): void
    {
        config(['ruangin.trust_browser_clock' => false]);

        $this->assertSame('2026-10-12', Clock::today($this->request($this->cookie('2026-10-14 10:30:00'))));
    }

    public function test_kalender_dan_validasi_pemesanan_memakai_jam_peramban(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();
        $browser = ['Cookie' => $this->cookie('2026-10-14 10:30:00')];

        $this->actingAs($user)->get(route('calendar.index'))->assertOk()->assertSee('Senin, 12 Okt 2026');
        $this->actingAs($user)->withHeaders($browser)->get(route('calendar.index'))->assertOk()->assertSee('Rabu, 14 Okt 2026');

        // Tanggal 13 Okt masih "masa depan" menurut jam peladen, tetapi sudah lewat menurut jam peramban.
        $payload = ['room_id' => 1, 'date' => '2026-10-13', 'start_slot_id' => 1, 'end_slot_id' => 1, 'title' => 'X', 'purpose' => 'Y', 'purpose_type' => 'kuliah_pengganti', 'participants' => 5];
        $this->actingAs($user)->withHeaders($browser)->post(route('bookings.store'), $payload)->assertSessionHasErrors('date');
    }

    public function test_jam_peramban_yang_menyimpang_jauh_dari_jam_peladen_diabaikan(): void
    {
        config(['ruangin.clock_max_drift_minutes' => 60]);

        // Dipalsukan dua hari ke depan: dipakai jam peladen.
        $this->assertSame('2026-10-12', Clock::today($this->request($this->cookie('2026-10-14 10:30:00'))));
        // Selisih wajar (15 menit) masih dipercaya.
        $this->assertSame('2026-10-12 09:15', Clock::now($this->request($this->cookie('2026-10-12 09:15:00')))->format('Y-m-d H:i'));
    }

    public function test_pemalsuan_cookie_tidak_membuka_pemesanan_tanggal_lewat(): void
    {
        config(['ruangin.clock_max_drift_minutes' => 60]);
        $user = User::where('role', 'mahasiswa')->firstOrFail();
        // Peladen: Senin 12 Okt. Cookie dipalsukan mundur ke 1 Okt supaya 5 Okt tampak "masa depan".
        $forged = ['Cookie' => $this->cookie('2026-10-01 10:00:00')];
        $payload = ['room_id' => 1, 'date' => '2026-10-05', 'start_slot_id' => 1, 'end_slot_id' => 1, 'title' => 'X', 'purpose' => 'Y', 'purpose_type' => 'kuliah_pengganti', 'participants' => 5];

        $this->actingAs($user)->withHeaders($forged)->post(route('bookings.store'), $payload)->assertSessionHasErrors('date');
    }
}
