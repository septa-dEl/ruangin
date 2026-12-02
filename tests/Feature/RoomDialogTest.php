<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Form tambah/ubah ruangan tampil sebagai pop up di halaman Kelola Ruangan. */
class RoomDialogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('role', 'admin')->firstOrFail();
    }

    public function test_index_memuat_dialog_dan_tombolnya(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.rooms.index'))->assertOk()->getContent();

        $this->assertStringContainsString('id="room-dialog"', $html);
        $this->assertStringContainsString('data-room-open=""', $html);
        $this->assertStringContainsString('data-confirm-title="Hapus ruangan ini?"', $html);
    }

    public function test_url_lama_tambah_dan_ubah_mengarah_ke_halaman_dengan_pop_up(): void
    {
        $room = Room::firstOrFail();

        $this->actingAs($this->admin)->get(route('admin.rooms.create'))
            ->assertRedirect(route('admin.rooms.index', ['tambah' => 1]));
        $this->actingAs($this->admin)->get(route('admin.rooms.edit', $room))
            ->assertRedirect(route('admin.rooms.index', ['ubah' => $room->id]));
    }

    public function test_validasi_gagal_kembali_ke_index_dan_membuka_ulang_dialog(): void
    {
        // Flash sesi tidak terbawa antar-request di tes, jadi redirect diikuti dalam satu rangkaian.
        $this->actingAs($this->admin)
            ->from(route('admin.rooms.index'))
            ->post(route('admin.rooms.store'), ['_form' => 'room', 'name' => '', 'capacity' => 0])
            ->assertSessionHasErrors(['name', 'capacity']);

        $page = $this->actingAs($this->admin)
            ->followingRedirects()
            ->from(route('admin.rooms.index'))
            ->post(route('admin.rooms.store'), ['_form' => 'room', 'name' => '', 'capacity' => 0])
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-reopen="1"', $page);
    }
}
