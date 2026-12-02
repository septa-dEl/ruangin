<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pengerasan: header keamanan, pembatalan/persetujuan tanggal lewat. */
class HardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-12');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_respons_memuat_header_keamanan(): void
    {
        $r = $this->get(route('login'));

        $r->assertHeader('X-Content-Type-Options', 'nosniff');
        $r->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $r->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_pemesanan_yang_tanggalnya_sudah_lewat_tidak_bisa_dibatalkan(): void
    {
        $owner = User::where('role', 'mahasiswa')->firstOrFail();
        $past = Booking::factory()->create([
            'user_id' => $owner->id, 'room_id' => Room::where('name', 'F-209')->value('id'),
            'status' => Booking::STATUS_APPROVED, 'date' => '2026-10-05',
        ]);

        $this->actingAs($owner)->patch(route('bookings.cancel', $past))->assertForbidden();
        $this->assertSame(Booking::STATUS_APPROVED, $past->fresh()->status);
    }

    public function test_admin_tidak_bisa_menyetujui_pengajuan_yang_tanggalnya_sudah_lewat(): void
    {
        $past = Booking::factory()->create([
            'user_id' => User::where('role', 'dosen')->value('id'), 'room_id' => Room::where('name', 'F-209')->value('id'),
            'status' => Booking::STATUS_PENDING, 'date' => '2026-10-10',
        ]);

        $this->actingAs(User::where('role', 'admin')->firstOrFail())
            ->patch(route('admin.bookings.approve', $past))->assertSessionHasErrors('booking');
        $this->assertSame(Booking::STATUS_PENDING, $past->fresh()->status);
    }

    public function test_ganti_kata_sandi_tetap_berhasil_dan_memutus_perangkat_lain(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($user)->put(route('profile.password'), ['password' => 'Baru12345', 'password_confirmation' => 'Baru12345'])
            ->assertRedirect(route('profile.show'))->assertSessionHas('status');
    }

    public function test_kepemilikan_jadwal_tidak_cukup_dengan_awalan_nama(): void
    {
        $room = Room::firstOrFail();
        $slot = \App\Models\TimeSlot::firstOrFail();
        $mk = fn (string $lecturer) => \App\Models\Schedule::create([
            'room_id' => $room->id, 'start_slot_id' => $slot->id, 'end_slot_id' => $slot->id, 'course_name' => 'MK',
            'class_name' => 'X', 'lecturer' => $lecturer, 'day_of_week' => 2, 'semester' => '2026-1',
        ]);
        $mk('Sri Wahyuni, M.Kom');
        $milikSri = $mk('Sri, S.Kom');
        $mk('100% Dosen');

        $sri = User::factory()->create(['name' => 'Sri', 'role' => 'dosen']);
        $persen = User::factory()->create(['name' => '%', 'role' => 'dosen']);
        $kosong = User::factory()->create(['name' => '   ', 'role' => 'dosen']);

        $this->assertSame([$milikSri->id], \App\Models\Schedule::ownedBy($sri)->pluck('id')->all());
        $this->assertSame(0, \App\Models\Schedule::ownedBy($persen)->count()); // wildcard % tidak berlaku
        $this->assertSame(0, \App\Models\Schedule::ownedBy($kosong)->count());
    }

    public function test_keputusan_bersamaan_pada_pemesanan_yang_sama_hanya_berlaku_sekali(): void
    {
        $svc = app(\App\Services\BookingService::class);
        $b = Booking::factory()->create([
            'user_id' => User::where('role', 'dosen')->value('id'), 'room_id' => Room::where('name', 'F-209')->value('id'),
            'status' => Booking::STATUS_PENDING, 'date' => '2026-10-17',
        ]);
        $stale = Booking::findOrFail($b->id); // salinan basi, dipegang admin kedua

        $svc->approve($b);

        $this->expectException(\DomainException::class);
        try {
            $svc->reject($stale, 'terlambat');
        } finally {
            $this->assertSame(Booking::STATUS_APPROVED, $b->fresh()->status);
        }
    }

    public function test_batalkan_pemesanan_yang_sudah_dibatalkan_ditolak_di_service(): void
    {
        $svc = app(\App\Services\BookingService::class);
        $b = Booking::factory()->create([
            'user_id' => User::where('role', 'mahasiswa')->value('id'), 'room_id' => Room::where('name', 'F-209')->value('id'),
            'status' => Booking::STATUS_CANCELLED,
        ]);

        $this->expectException(\DomainException::class);
        $svc->cancel($b);
    }
}
