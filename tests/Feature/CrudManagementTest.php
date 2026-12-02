<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Building;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\TimeSlot;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** CRUD admin (gedung, sesi, jadwal), ubah pemesanan oleh pemilik, dan hapus riwayat oleh admin. */
class CrudManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-12');
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User { return User::where('role', 'admin')->firstOrFail(); }
    private function student(): User { return User::where('role', 'mahasiswa')->firstOrFail(); }

    public function test_non_admin_cannot_open_crud_pages(): void
    {
        foreach (['/admin/gedung', '/admin/sesi', '/admin/jadwal'] as $url) {
            $this->actingAs($this->student())->get($url)->assertForbidden();
        }
    }

    public function test_admin_pages_render(): void
    {
        $a = $this->admin();
        foreach (['/admin/gedung', '/admin/gedung/create', '/admin/sesi', '/admin/sesi/create', '/admin/jadwal', '/admin/jadwal/create'] as $url) {
            $this->actingAs($a)->get($url)->assertOk();
        }
        $this->actingAs($a)->get('/admin/jadwal?q=%25&day=3&semester=x')->assertOk();
    }

    public function test_building_crud_and_delete_guard(): void
    {
        $a = $this->admin();
        $this->actingAs($a)->post('/admin/gedung', ['name' => 'Gedung Z', 'location' => 'Barat'])->assertRedirect('/admin/gedung');
        $b = Building::where('name', 'Gedung Z')->firstOrFail();

        $this->actingAs($a)->post('/admin/gedung', ['name' => 'gedung z'])->assertSessionHasErrors('name');
        $this->actingAs($a)->put("/admin/gedung/{$b->id}", ['name' => 'Gedung Y'])->assertRedirect();
        $this->assertSame('Gedung Y', $b->fresh()->name);

        $this->actingAs($a)->delete("/admin/gedung/{$b->id}")->assertRedirect();
        $this->assertNull(Building::find($b->id));

        $used = Room::firstOrFail()->building;
        $this->actingAs($a)->delete("/admin/gedung/{$used->id}")->assertSessionHasErrors('building');
        $this->assertNotNull(Building::find($used->id));
        $this->assertTrue(AuditLog::where('action', 'building.created')->exists());
    }

    public function test_slot_crud_and_used_slot_is_protected(): void
    {
        $a = $this->admin();
        $this->actingAs($a)->post('/admin/sesi', ['code' => 'X1', 'label' => 'Ekstra', 'start_time' => '21:00', 'end_time' => '22:00'])->assertRedirect('/admin/sesi');
        $slot = TimeSlot::where('code', 'X1')->firstOrFail();

        $this->actingAs($a)->post('/admin/sesi', ['code' => 'X2', 'label' => 'Salah', 'start_time' => '10:00', 'end_time' => '09:00'])->assertSessionHasErrors('end_time');
        $this->actingAs($a)->post('/admin/sesi', ['code' => 'x1', 'label' => 'Dobel', 'start_time' => '21:00', 'end_time' => '22:00'])->assertSessionHasErrors('code');

        $this->actingAs($a)->delete("/admin/sesi/{$slot->id}")->assertRedirect();
        $this->assertNull(TimeSlot::find($slot->id));

        $this->booking(); // pastikan S2 dipakai pemesanan
        $used = TimeSlot::where('code', 'S2')->firstOrFail();
        $this->actingAs($a)->put("/admin/sesi/{$used->id}", ['label' => 'Baru', 'code' => 'ZZ', 'start_time' => '01:00', 'end_time' => '02:00'])->assertRedirect();
        $used->refresh();
        $this->assertSame('Baru', $used->label);
        $this->assertSame('S2', $used->code);
        $this->assertStringStartsWith('10:00', $used->start_time);

        $this->actingAs($a)->delete("/admin/sesi/{$used->id}")->assertSessionHasErrors('slot');
        $this->assertNotNull(TimeSlot::find($used->id));
    }

    public function test_schedule_crud_and_conflict(): void
    {
        $a = $this->admin();
        $room = Room::firstOrFail();
        $s1 = TimeSlot::where('code', 'S1')->value('id');
        $s2 = TimeSlot::where('code', 'S2')->value('id');
        $data = ['room_id' => $room->id, 'day_of_week' => 6, 'start_slot_id' => $s1, 'end_slot_id' => $s1,
            'course_name' => 'Kuliah Uji', 'class_name' => 'TI-9Z', 'lecturer' => 'Dosen Uji', 'semester' => 'Uji 1'];

        $this->actingAs($a)->post('/admin/jadwal', $data)->assertRedirect('/admin/jadwal');
        $sch = Schedule::where('course_name', 'Kuliah Uji')->firstOrFail();

        $this->actingAs($a)->post('/admin/jadwal', $data)->assertSessionHasErrors('room_id');
        $this->actingAs($a)->post('/admin/jadwal', array_merge($data, ['start_slot_id' => $s2, 'end_slot_id' => $s1, 'class_name' => 'TI-9Y']))->assertSessionHasErrors('end_slot_id');

        $this->actingAs($a)->put("/admin/jadwal/{$sch->id}", array_merge($data, ['lecturer' => 'Dosen Baru']))->assertRedirect('/admin/jadwal');
        $this->assertSame('Dosen Baru', $sch->fresh()->lecturer);

        $this->actingAs($a)->get('/admin/jadwal?q=Kuliah+Uji')->assertOk()->assertSee('Kuliah Uji');
        $this->actingAs($a)->delete("/admin/jadwal/{$sch->id}")->assertRedirect();
        $this->assertNull(Schedule::find($sch->id));
    }

    private function booking(array $o = []): Booking
    {
        $slot = TimeSlot::where('code', 'S2')->value('id');

        return Booking::factory()->create(array_merge([
            'user_id' => $this->student()->id, 'room_id' => Room::where('name', 'F-208')->value('id'),
            'start_slot_id' => $slot, 'end_slot_id' => $slot, 'date' => '2026-10-15',
            'status' => Booking::STATUS_APPROVED, 'participants' => 20, 'ai_summary' => 'lama',
        ], $o));
    }

    public function test_owner_can_edit_title_purpose_participants_only(): void
    {
        $b = $this->booking();
        $u = $this->student();
        $this->actingAs($u)->get("/pemesanan/{$b->id}/ubah")->assertOk();

        $this->actingAs($u)->put("/pemesanan/{$b->id}", [
            'title' => 'Judul baru', 'purpose' => 'Diskusi tugas akhir kelompok', 'participants' => 15,
            'room_id' => 999, 'date' => '2027-01-01',
        ])->assertRedirect('/pemesanan');
        $b->refresh();
        $this->assertSame('Judul baru', $b->title);
        $this->assertSame(15, $b->participants);
        $this->assertSame('2026-10-15', $b->date->toDateString());
        $this->assertTrue(AuditLog::where('action', 'booking.updated')->exists());
    }

    public function test_edit_rejects_over_capacity_and_gibberish(): void
    {
        $b = $this->booking();
        $u = $this->student();
        $cap = $b->room->capacity;
        $this->actingAs($u)->put("/pemesanan/{$b->id}", ['title' => 'Judul', 'purpose' => 'Diskusi tugas kelompok', 'participants' => $cap + 1])->assertSessionHasErrors('participants');
        $this->actingAs($u)->put("/pemesanan/{$b->id}", ['title' => 'Judul', 'purpose' => 'aaaaaaaaaa', 'participants' => 5])->assertSessionHasErrors('purpose');
    }

    public function test_others_and_closed_bookings_cannot_be_edited(): void
    {
        $b = $this->booking();
        $other = User::factory()->create(['role' => 'mahasiswa']);
        $this->actingAs($other)->get("/pemesanan/{$b->id}/ubah")->assertForbidden();
        $this->actingAs($other)->put("/pemesanan/{$b->id}", ['title' => 'x y z', 'purpose' => 'Diskusi tugas', 'participants' => 5])->assertForbidden();

        $rej = $this->booking(['status' => Booking::STATUS_REJECTED]);
        $this->actingAs($this->student())->get("/pemesanan/{$rej->id}/ubah")->assertForbidden();
    }

    public function test_admin_deletes_only_rejected_or_cancelled(): void
    {
        $a = $this->admin();
        $active = $this->booking();
        $this->actingAs($a)->delete("/admin/pemantauan-pemesanan/{$active->id}")->assertSessionHasErrors('booking');
        $this->assertNotNull(Booking::find($active->id));

        $old = $this->booking(['status' => Booking::STATUS_CANCELLED]);
        $this->actingAs($a)->delete("/admin/pemantauan-pemesanan/{$old->id}")->assertSessionHasNoErrors();
        $this->assertNull(Booking::find($old->id));
        $this->assertTrue(AuditLog::where('action', 'booking.deleted')->exists());

        $this->actingAs($this->student())->delete("/admin/pemantauan-pemesanan/{$active->id}")->assertForbidden();
    }
}
