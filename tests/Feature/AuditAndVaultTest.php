<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Jejak audit (hanya admin), dokumen izin terenkripsi, dan validasi input pemesanan. */
class AuditAndVaultTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-12');
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    private function payload(array $o = []): array
    {
        $slot = TimeSlot::where('code', 'S2')->value('id');

        return array_merge([
            'room_id' => Room::where('name', 'F-208')->value('id'), 'date' => '2026-10-15',
            'start_slot_id' => $slot, 'end_slot_id' => $slot, 'title' => 'Kuliah pengganti',
            'purpose' => 'Mengganti pertemuan yang libur', 'purpose_type' => 'kuliah_pengganti', 'participants' => 25,
        ], $o);
    }

    private function admin(): User { return User::where('role', 'admin')->firstOrFail(); }

    // --- audit log ---

    public function test_log_audit_hanya_bisa_dibuka_admin(): void
    {
        $this->get(route('admin.audit.index'))->assertRedirect(route('login'));
        foreach (['mahasiswa', 'dosen'] as $role) {
            // auth.session membandingkan hash sandi di sesi; ganti pengguna = sesi baru.
            $this->flushSession();
            $this->actingAs(User::where('role', $role)->firstOrFail())->get(route('admin.audit.index'))->assertForbidden();
        }
        $this->flushSession();
        $this->actingAs($this->admin())->get(route('admin.audit.index'))->assertOk()->assertSee('Log Audit');
    }

    public function test_menu_log_audit_hanya_tampil_untuk_admin(): void
    {
        $this->actingAs($this->admin())->get(route('dashboard'))->assertSee('Log Audit');
        $this->actingAs(User::where('role', 'dosen')->firstOrFail())->get(route('dashboard'))->assertDontSee('Log Audit');
    }

    public function test_aksi_penting_tercatat_tanpa_kata_sandi(): void
    {
        $this->post(route('login'), ['email' => 'mahasiswa@ruangin.test', 'password' => 'salah-sekali']);
        $this->post(route('login'), ['email' => 'mahasiswa@ruangin.test', 'password' => 'password']);
        $user = User::where('email', 'mahasiswa@ruangin.test')->firstOrFail();
        $this->actingAs($user)->post(route('bookings.store'), $this->payload())->assertSessionDoesntHaveErrors();

        $actions = AuditLog::pluck('action')->all();
        $this->assertContains('auth.login_failed', $actions);
        $this->assertContains('auth.login', $actions);
        $this->assertContains('booking.created', $actions);
        $this->assertSame(0, AuditLog::where('description', 'like', '%salah-sekali%')->count());
        $this->assertSame(0, AuditLog::where('description', 'like', '%password%')->count());
    }

    public function test_keputusan_admin_dan_pembukaan_dokumen_tercatat_dengan_pelaku(): void
    {
        $dosen = User::where('role', 'dosen')->firstOrFail();
        $this->actingAs($dosen)->post(route('bookings.store'), $this->payload([
            'date' => '2026-10-17',
            'permit_document' => UploadedFile::fake()->createWithContent('izin.pdf', '%PDF-1.4 surat rahasia'),
        ]))->assertSessionDoesntHaveErrors();
        $b = Booking::firstOrFail();

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('bookings.permit', $b))->assertOk();
        $this->actingAs($admin)->patch(route('admin.bookings.approve', $b));

        $permit = AuditLog::where('action', 'permit.viewed')->firstOrFail();
        $this->assertSame($admin->id, $permit->user_id);
        $this->assertSame('admin', $permit->actor_role);
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking.approved', 'subject_id' => $b->id, 'user_id' => $admin->id]);
    }

    public function test_jejak_audit_tidak_bisa_diubah_atau_dihapus(): void
    {
        $this->actingAs($this->admin())->get(route('dashboard')); // memastikan tabel siap
        $log = AuditLog::create(['action' => 'auth.login', 'description' => 'uji']);

        $this->expectException(\LogicException::class);
        $log->delete();
    }

    public function test_jejak_audit_tidak_punya_rute_ubah_atau_hapus(): void
    {
        $admin = $this->admin();
        $log = AuditLog::create(['action' => 'auth.login', 'description' => 'uji']);

        $this->actingAs($admin)->delete('/admin/log-audit/' . $log->id)->assertNotFound();
        $this->actingAs($admin)->put('/admin/log-audit/' . $log->id)->assertNotFound();
        $this->assertSame(1, AuditLog::count());
    }

    public function test_penyaring_dan_pencarian_log_aman_dari_input_aneh(): void
    {
        $admin = $this->admin();
        AuditLog::create(['action' => 'room.created', 'description' => 'Ruangan F-300', 'actor_name' => 'Admin Sarpras']);

        $this->actingAs($admin)->get(route('admin.audit.index', ['kelompok' => 'room', 'cari' => 'F-300']))->assertOk()->assertSee('Ruangan F-300');
        $this->actingAs($admin)->get(route('admin.audit.index', ['cari' => '%']))->assertOk()->assertDontSee('Ruangan F-300');
        $this->actingAs($admin)->get(route('admin.audit.index', ['kelompok' => 'ngawur']))->assertSessionHasErrors('kelompok');
        $this->actingAs($admin)->get(route('admin.audit.index', ['dari' => 'bukan-tanggal']))->assertSessionHasErrors('dari');
    }

    // --- enkripsi dokumen izin ---

    public function test_dokumen_izin_tersimpan_terenkripsi_dan_terbuka_utuh_untuk_yang_berhak(): void
    {
        $dosen = User::where('role', 'dosen')->firstOrFail();
        $isi = '%PDF-1.4 SURAT-RAHASIA-12345';
        $this->actingAs($dosen)->post(route('bookings.store'), $this->payload([
            'purpose_type' => 'seminar',
            'permit_document' => UploadedFile::fake()->createWithContent('izin.pdf', $isi),
        ]))->assertSessionDoesntHaveErrors();
        $b = Booking::firstOrFail();

        $this->assertStringEndsWith('.pdf.enc', $b->permit_document);
        $disk = Storage::disk('local')->get($b->permit_document);
        $this->assertStringNotContainsString('SURAT-RAHASIA', $disk);

        $res = $this->actingAs($dosen)->get(route('bookings.permit', $b));
        $res->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($isi, $res->streamedContent());

        $this->actingAs(User::where('role', 'mahasiswa')->firstOrFail())->get(route('bookings.permit', $b))->assertForbidden();
    }

    // --- validasi input ---

    public function test_ruangan_nonaktif_tidak_bisa_dipesan_walau_id_dikirim_langsung(): void
    {
        $room = Room::where('name', 'F-208')->firstOrFail();
        $room->update(['is_active' => false]);

        $this->actingAs(User::where('role', 'mahasiswa')->firstOrFail())->post(route('bookings.store'), $this->payload(['room_id' => $room->id]))
            ->assertSessionHasErrors('room_id');
        $this->assertSame(0, Booking::count());
    }

    public function test_batas_tanggal_judul_dan_jumlah_peserta_divalidasi(): void
    {
        $u = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($u)->post(route('bookings.store'), $this->payload(['date' => '2030-01-01']))->assertSessionHasErrors('date');
        $this->actingAs($u)->post(route('bookings.store'), $this->payload(['title' => ' x ']))->assertSessionHasErrors('title');
        $this->actingAs($u)->post(route('bookings.store'), $this->payload(['participants' => 100000]))->assertSessionHasErrors('participants');
        $this->actingAs($u)->post(route('bookings.store'), $this->payload(['room_id' => ['x']]))->assertSessionHasErrors('room_id');
        $this->assertSame(0, Booking::count());
    }

    public function test_pencarian_ruangan_dengan_tanggal_atau_sesi_rusak_tidak_error(): void
    {
        $u = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($u)->get(route('rooms.index', ['date' => 'bukan-tanggal', 'slot' => 'S1']))->assertOk();
        $this->actingAs($u)->get(route('rooms.index', ['date' => '2026-02-31', 'slot' => '<script>']))->assertOk();
        $this->actingAs($u)->get(route('rooms.index', ['capacity' => '-5', 'date' => ['x']]))->assertOk();
    }

    public function test_akun_baru_wajib_nim_unik_dan_kata_sandi_kuat(): void
    {
        $admin = $this->admin();
        $dosen = User::where('role', 'dosen')->firstOrFail();
        $base = ['name' => 'Akun Uji', 'role' => 'dosen', 'password' => 'Kuat12345'];

        $this->actingAs($admin)->post(route('admin.users.store'), $base + ['email' => 'uji1@kampus.test', 'nim_nidn' => $dosen->nim_nidn])->assertSessionHasErrors('nim_nidn');
        $this->actingAs($admin)->post(route('admin.users.store'), $base + ['email' => 'uji2@kampus.test', 'nim_nidn' => '<b>1</b>'])->assertSessionHasErrors('nim_nidn');
        $this->actingAs($admin)->post(route('admin.users.store'), ['password' => 'hurufsaja'] + $base + ['email' => 'uji3@kampus.test', 'nim_nidn' => '0999000001'])->assertSessionHasErrors('password');
        $this->actingAs($admin)->post(route('admin.users.store'), $base + ['email' => 'UJI4@Kampus.Test', 'nim_nidn' => '0999000004'])->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('users', ['email' => 'uji4@kampus.test']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created']);
    }
}
