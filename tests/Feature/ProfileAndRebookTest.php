<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Profil (data diri, kata sandi) dan tombol "Pesan ulang". */
class ProfileAndRebookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-12');
        $this->seed(DatabaseSeeder::class);
    }

    private function mahasiswa(): User
    {
        return User::where('role', 'mahasiswa')->firstOrFail();
    }

    public function test_tamu_tidak_bisa_mengubah_profil(): void
    {
        $this->patch(route('profile.update'), ['name' => 'X', 'email' => 'x@x.test'])->assertRedirect(route('login'));
        $this->put(route('profile.password'), [])->assertRedirect(route('login'));
    }

    public function test_pengguna_mengubah_data_diri_tanpa_bisa_mengubah_peran_atau_id(): void
    {
        $user = $this->mahasiswa();
        $nim = $user->nim_nidn;

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => '  Rani   Putri ', 'email' => 'RANI@Ruangin.Test', 'phone' => '0812-0000-0000',
            'role' => 'admin', 'nim_nidn' => '999',
        ])->assertRedirect(route('profile.show'))->assertSessionHas('status');

        $user->refresh();
        $this->assertSame('Rani Putri', $user->name);
        $this->assertSame('rani@ruangin.test', $user->email);
        $this->assertSame('0812-0000-0000', $user->phone);
        $this->assertSame('mahasiswa', $user->role);
        $this->assertSame($nim, $user->nim_nidn);
        $this->actingAs($user)->get(route('profile.show'))->assertOk()->assertSee('0812-0000-0000');
    }

    public function test_data_diri_ditolak_bila_email_dipakai_orang_lain_atau_hp_tidak_valid(): void
    {
        $user = $this->mahasiswa();
        $other = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Rani', 'email' => $other->email])->assertSessionHasErrors('email');
        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Rani', 'email' => $user->email, 'phone' => 'abc'])->assertSessionHasErrors('phone');
        $this->actingAs($user)->patch(route('profile.update'), ['name' => '', 'email' => $user->email])->assertSessionHasErrors('name');
        // email sendiri tetap boleh disimpan ulang, nomor HP boleh dikosongkan
        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Rani', 'email' => $user->email, 'phone' => ''])->assertSessionDoesntHaveErrors();
        $this->assertNull($user->fresh()->phone);
    }

    public function test_pengguna_mengganti_kata_sandi(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)->put(route('profile.password'), [
            'password' => 'Baru12345', 'password_confirmation' => 'Baru12345',
        ])->assertRedirect(route('profile.show'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('Baru12345', $user->fresh()->password));
    }

    public function test_ganti_kata_sandi_ditolak_untuk_input_yang_salah(): void
    {
        $user = $this->mahasiswa();
        $hash = $user->password;
        $put = fn (array $d) => $this->actingAs($user)->put(route('profile.password'), $d);

        $put(['password' => 'Baru12345', 'password_confirmation' => 'Beda12345'])->assertSessionHasErrorsIn('password', 'password');
        $put(['password' => 'pendek1', 'password_confirmation' => 'pendek1'])->assertSessionHasErrorsIn('password', 'password');
        $put(['password' => 'hurufsaja', 'password_confirmation' => 'hurufsaja'])->assertSessionHasErrorsIn('password', 'password');
        $put(['password' => 'password', 'password_confirmation' => 'password'])->assertSessionHasErrorsIn('password', 'password');

        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_pesan_ulang_hanya_muncul_untuk_pemesanan_ditolak_atau_dibatalkan(): void
    {
        $user = $this->mahasiswa();
        $room = Room::where('name', 'F-208')->firstOrFail();
        $mk = fn (string $status, string $title) => Booking::factory()->create([
            'user_id' => $user->id, 'room_id' => $room->id, 'status' => $status, 'title' => $title, 'date' => '2026-10-20',
        ]);
        $mk(Booking::STATUS_REJECTED, 'Rapat ditolak');
        $mk(Booking::STATUS_APPROVED, 'Rapat disetujui');

        $html = $this->actingAs($user)->get(route('bookings.index'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'Pesan ulang'));
        $this->assertStringContainsString('room_id=' . $room->id, $html);
        $this->assertStringContainsString('title=Rapat%20ditolak', $html);

        $this->actingAs($user)->get(route('bookings.create', ['room_id' => $room->id, 'title' => 'Rapat ditolak']))
            ->assertOk()->assertSee('Rapat ditolak');
    }
}
