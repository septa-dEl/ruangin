<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Catatan: ditulis untuk dijalankan dengan `php artisan test`.
 * Belum pernah dijalankan karena Composer/Packagist tidak bisa diakses di lingkungan penyusunan.
 */
class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        $room = Room::where('name', 'F-208')->firstOrFail();
        $slot = fn (string $code) => TimeSlot::where('code', $code)->value('id');

        return array_merge([
            'room_id' => $room->id,
            'date' => '2026-10-15', // Kamis
            'start_slot_id' => $slot('S2'),
            'end_slot_id' => $slot('S2'),
            'title' => 'Kuliah pengganti',
            'purpose' => 'Mengganti pertemuan yang libur',
            'purpose_type' => 'kuliah_pengganti',
            'participants' => 25,
        ], $override);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-12'); // Senin, supaya tanggal uji tidak kedaluwarsa
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_mahasiswa_dapat_memesan_ruang_kosong_tanpa_dokumen_untuk_kuliah_pengganti(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($user)->post(route('bookings.store'), $this->payload())
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', ['user_id' => $user->id, 'status' => Booking::STATUS_APPROVED, 'decision_source' => 'rules']);
    }

    public function test_pemesanan_ditolak_bila_bentrok_dengan_jadwal_kuliah(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        // Kamis Sesi 4, F-208 dipakai Interaksi Manusia dan Komputer kelas 5C.
        $this->actingAs($user)->post(route('bookings.store'), $this->payload([
            'start_slot_id' => TimeSlot::where('code', 'S4')->value('id'),
            'end_slot_id' => TimeSlot::where('code', 'S4')->value('id'),
        ]))->assertSessionHasErrors('room_id')->assertSessionHas('conflicts');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_sore_1_bentrok_dengan_sesi_4_karena_irisan_10_menit(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($user)->post(route('bookings.store'), $this->payload([
            'start_slot_id' => TimeSlot::where('code', 'SR1')->value('id'),
            'end_slot_id' => TimeSlot::where('code', 'SR1')->value('id'),
        ]))->assertSessionHas('conflicts');
    }

    public function test_dua_pemesanan_pada_ruang_dan_sesi_sama_tidak_boleh_tersimpan(): void
    {
        $a = User::where('role', 'mahasiswa')->firstOrFail();
        $b = User::where('role', 'dosen')->firstOrFail();

        $this->actingAs($a)->post(route('bookings.store'), $this->payload())->assertSessionDoesntHaveErrors();
        $this->actingAs($b)->post(route('bookings.store'), $this->payload())->assertSessionHas('conflicts');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_seminar_wajib_melampirkan_dokumen_izin(): void
    {
        $user = User::where('role', 'dosen')->firstOrFail();

        $this->actingAs($user)->post(route('bookings.store'), $this->payload(['purpose_type' => 'seminar']))
            ->assertSessionHasErrors('permit_document');

        $this->actingAs($user)->post(route('bookings.store'), $this->payload([
            'purpose_type' => 'seminar',
            'permit_document' => UploadedFile::fake()->create('izin.pdf', 100, 'application/pdf'),
        ]))->assertSessionDoesntHaveErrors();

        $booking = Booking::firstOrFail();
        Storage::disk('local')->assertExists($booking->permit_document);
    }

    public function test_pemesanan_akhir_pekan_wajib_dokumen_izin_walau_kuliah_pengganti(): void
    {
        $user = User::where('role', 'dosen')->firstOrFail();

        $this->actingAs($user)->post(route('bookings.store'), $this->payload(['date' => '2026-10-17'])) // Sabtu
            ->assertSessionHasErrors('permit_document');
    }

    public function test_dokumen_izin_di_atas_2_mb_atau_format_salah_ditolak(): void
    {
        $user = User::where('role', 'dosen')->firstOrFail();

        $this->actingAs($user)->post(route('bookings.store'), $this->payload([
            'purpose_type' => 'seminar',
            'permit_document' => UploadedFile::fake()->create('besar.pdf', 3000, 'application/pdf'),
        ]))->assertSessionHasErrors('permit_document');

        $this->actingAs($user)->post(route('bookings.store'), $this->payload([
            'purpose_type' => 'seminar',
            'permit_document' => UploadedFile::fake()->create('izin.exe', 10),
        ]))->assertSessionHasErrors('permit_document');
    }

    public function test_pemesanan_dosen_dan_mahasiswa_divalidasi_ai_dan_langsung_disetujui(): void
    {
        $dosen = User::where('role', 'dosen')->firstOrFail();
        $this->actingAs($dosen)->post(route('bookings.store'), $this->payload())->assertSessionDoesntHaveErrors();
        $this->assertSame(Booking::STATUS_APPROVED, Booking::firstOrFail()->status);

        Booking::query()->delete();
        $mhs = User::where('role', 'mahasiswa')->firstOrFail();
        $this->actingAs($mhs)->post(route('bookings.store'), $this->payload())->assertSessionDoesntHaveErrors();
        $this->assertSame(Booking::STATUS_APPROVED, Booking::firstOrFail()->status);
    }

    public function test_seminar_dengan_dokumen_izin_disetujui_otomatis_dan_dokumen_tersimpan(): void
    {
        $dosen = User::where('role', 'dosen')->firstOrFail();
        $this->actingAs($dosen)->post(route('bookings.store'), $this->payload([
            'purpose_type' => 'seminar',
            'permit_document' => UploadedFile::fake()->create('izin.pdf', 100, 'application/pdf'),
        ]))->assertSessionDoesntHaveErrors();
        $b = Booking::firstOrFail();
        $this->assertSame(Booking::STATUS_APPROVED, $b->status);
        Storage::disk('local')->assertExists($b->permit_document);
    }

    public function test_peserta_melebihi_kapasitas_ditolak(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($user)->post(route('bookings.store'), $this->payload(['participants' => 500]))
            ->assertSessionHasErrors('participants');
    }

    public function test_hanya_admin_yang_boleh_membuka_halaman_persetujuan(): void
    {
        $this->actingAs(User::where('role', 'mahasiswa')->firstOrFail())
            ->get(route('admin.bookings.index'))->assertForbidden();

        $this->actingAs(User::where('role', 'admin')->firstOrFail())
            ->get(route('admin.bookings.index'))->assertOk();
    }

    public function test_akhir_pekan_dengan_izin_lolos_ai_lalu_menunggu_admin_yang_memutuskan(): void
    {
        $dosen = User::where('role', 'dosen')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($dosen)->post(route('bookings.store'), $this->payload([
            'date' => '2026-10-17', // Sabtu
            'permit_document' => UploadedFile::fake()->create('izin.pdf', 100, 'application/pdf'),
        ]))->assertSessionDoesntHaveErrors()->assertSessionHas('status');

        $b = Booking::firstOrFail();
        $this->assertSame(Booking::STATUS_PENDING, $b->status);
        Storage::disk('local')->assertExists($b->permit_document);

        $this->actingAs($dosen)->patch(route('admin.bookings.approve', $b))->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.bookings.approve', $b))->assertSessionHas('status');
        $this->assertSame(Booking::STATUS_APPROVED, $b->fresh()->status);
        $this->assertSame('admin', $b->fresh()->decision_source);
    }

    public function test_admin_menolak_pengajuan_menunggu_dengan_alasan_wajib(): void
    {
        $dosen = User::where('role', 'dosen')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($dosen)->post(route('bookings.store'), $this->payload([
            'date' => '2026-10-18', // Minggu
            'permit_document' => UploadedFile::fake()->create('izin.pdf', 100, 'application/pdf'),
        ]));
        $b = Booking::firstOrFail();

        $this->actingAs($admin)->patch(route('admin.bookings.reject', $b), [])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->patch(route('admin.bookings.reject', $b), ['reason' => 'Gedung dikunci akhir pekan']);

        $this->assertSame(Booking::STATUS_REJECTED, $b->fresh()->status);
        $this->assertSame('Gedung dikunci akhir pekan', $b->fresh()->reject_reason);

        // Yang sudah diputuskan tidak bisa diputuskan ulang.
        $this->actingAs($admin)->patch(route('admin.bookings.approve', $b))->assertSessionHasErrors('booking');
        $this->assertSame(Booking::STATUS_REJECTED, $b->fresh()->status);
    }

    public function test_pemesanan_hari_kuliah_tidak_bisa_disetujui_manual_oleh_admin(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();
        $this->actingAs($user)->post(route('bookings.store'), $this->payload());
        $b = Booking::firstOrFail();
        $this->assertSame(Booking::STATUS_APPROVED, $b->status);

        $this->actingAs(User::where('role', 'admin')->firstOrFail())
            ->patch(route('admin.bookings.reject', $b), ['reason' => 'x'])->assertSessionHasErrors('booking');
        $this->assertSame(Booking::STATUS_APPROVED, $b->fresh()->status);
    }

    public function test_pemesan_hanya_boleh_membatalkan_pemesanannya_sendiri(): void
    {
        $owner = User::where('role', 'mahasiswa')->firstOrFail();
        $stranger = User::where('role', 'dosen')->firstOrFail();
        $booking = Booking::factory()->create(['user_id' => $owner->id, 'room_id' => Room::where('name', 'F-209')->value('id')]);

        $this->actingAs($stranger)->patch(route('bookings.cancel', $booking))->assertForbidden();
        $this->actingAs($owner)->patch(route('bookings.cancel', $booking))->assertSessionHasNoErrors();
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
    }

    public function test_bentrok_menghasilkan_saran_ai_bebas_bentrok(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();
        $s4 = TimeSlot::where('code', 'S4')->value('id');

        $response = $this->actingAs($user)->post(route('bookings.store'), $this->payload([
            'start_slot_id' => $s4, 'end_slot_id' => $s4, 'participants' => 30,
        ]));

        $response->assertSessionHas('suggestions');
        $suggestions = session('suggestions');
        $this->assertNotEmpty($suggestions);
        $this->assertLessThanOrEqual(3, count($suggestions));

        // Setiap saran harus benar-benar bebas bentrok bila dicek ulang oleh BookingService.
        $service = app(\App\Services\BookingService::class);
        foreach ($suggestions as $s) {
            $this->assertSame([], $service->findConflicts(
                $s['room_id'], '2026-10-15', TimeSlot::find($s['start_slot_id']), TimeSlot::find($s['end_slot_id'])
            ));
        }
    }

    public function test_cari_dengan_ai_memakai_pengurai_aturan_tanpa_api_key(): void
    {
        config(['ruangin.ai.key' => null]);
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($user)
            ->get(route('rooms.index', ['q' => 'Ruang untuk 30 orang hari Kamis sore dengan Smart TV']))
            ->assertOk()
            ->assertViewHas('parsed', fn ($p) => $p['capacity'] === 30
                && $p['date'] === '2026-10-15'
                && $p['slot_codes'] === ['S3', 'S4']
                && $p['source'] === 'rules');
    }

    public function test_pantauan_ruangan_hanya_untuk_admin_dan_dosen(): void
    {
        $this->actingAs(User::where('role', 'mahasiswa')->firstOrFail())->get(route('monitor.index'))->assertForbidden();
        $this->actingAs(User::where('role', 'mahasiswa')->firstOrFail())->getJson(route('monitor.data'))->assertForbidden();
        $this->actingAs(User::where('role', 'dosen')->firstOrFail())->get(route('monitor.index'))->assertOk();
        $this->actingAs(User::where('role', 'admin')->firstOrFail())->get(route('monitor.index'))->assertOk();
    }

    public function test_pantauan_menampilkan_ruangan_yang_sedang_dipakai_kuliah(): void
    {
        // Kamis 15.30 WIB: F-208 dipakai Interaksi Manusia dan Komputer 5C (Sesi 4).
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-15 15:30', 'Asia/Jakarta'));

        $json = $this->actingAs(User::where('role', 'admin')->firstOrFail())
            ->getJson(route('monitor.data'))->assertOk()->json();

        $f208 = collect($json['rooms'])->firstWhere('name', 'F-208');
        $this->assertSame('in_use', $f208['state']);
        $this->assertSame('16:40', $f208['until']);
        $this->assertSame('kuliah', $f208['current']['source']);

        $f209 = collect($json['rooms'])->firstWhere('name', 'F-209');
        $this->assertSame('free', $f209['state']);
    }

    public function test_halaman_login_tampil_dan_registrasi_mandiri_ditutup(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Masuk ke Ruangin')->assertSee('Cari dan pesan ruangan kampus tanpa bentrok.');
        $this->get('/daftar')->assertNotFound();
        $this->post('/daftar', ['name' => 'X', 'email' => 'x@x.id', 'role' => 'dosen', 'nim_nidn' => '1', 'password' => 'password123'])->assertStatus(404);
    }

    public function test_login_dengan_ingat_saya_menyimpan_cookie_dan_tanpa_centang_tidak(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Ingat saya')->assertSee('autocomplete="off"', false);

        $user = User::where('role', 'mahasiswa')->firstOrFail();
        $recaller = \Illuminate\Support\Facades\Auth::guard()->getRecallerName();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password', 'remember' => '1'])
            ->assertRedirect()->assertCookie($recaller);

        \Illuminate\Support\Facades\Auth::logout();
        $this->flushSession();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect()->assertCookieMissing($recaller);
    }

    public function test_cari_ruangan_menandai_tersedia_dan_terpakai_untuk_tanggal_dan_sesi(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        // Kamis Sesi 4: F-208 dipakai kuliah IMK 5C, F-207 kosong.
        $this->actingAs($user)
            ->get(route('rooms.index', ['date' => '2026-10-15', 'slot' => 'S4']))
            ->assertOk()
            ->assertViewHas('availability', fn ($a) => $a[Room::where('name', 'F-208')->value('id')] === false
                && $a[Room::where('name', 'F-207')->value('id')] === true)
            ->assertSee('Terpakai')
            ->assertSee('Tersedia');
    }

    public function test_dosen_membatalkan_satu_pertemuan_dan_ruangan_kosong_hanya_pada_tanggal_itu(): void
    {
        $dosen = User::where('email', 'gunawan@ruangin.test')->firstOrFail();
        $schedule = \App\Models\Schedule::ownedBy($dosen)->firstOrFail(); // Kamis S3, Lab. Pusat
        $room = $schedule->room;

        $this->actingAs($dosen)->get(route('schedules.index'))->assertOk()->assertSee('Pemrograman Framework');

        $this->actingAs($dosen)->post(route('schedules.cancel'), [
            'schedule_id' => $schedule->id, 'date' => '2026-10-15', 'reason' => 'Sakit',
        ])->assertSessionHasNoErrors();

        $mhs = User::where('role', 'mahasiswa')->firstOrFail();
        $slot = TimeSlot::where('code', 'S3')->value('id');
        $book = fn (string $date) => $this->actingAs($mhs)->post(route('bookings.store'), $this->payload([
            'room_id' => $room->id, 'date' => $date, 'start_slot_id' => $slot, 'end_slot_id' => $slot,
        ]));

        $book('2026-10-15')->assertRedirect(route('bookings.index'));          // dibatalkan: bisa dipesan
        $book('2026-10-22')->assertSessionHas('conflicts');                    // minggu depan tetap kuliah
    }

    public function test_dosen_tidak_boleh_membatalkan_jadwal_dosen_lain_dan_mahasiswa_ditolak(): void
    {
        $dosen = User::where('email', 'gunawan@ruangin.test')->firstOrFail();
        $other = \App\Models\Schedule::where('lecturer', 'like', 'Hasbi%')->firstOrFail();

        $this->actingAs($dosen)->post(route('schedules.cancel'), ['schedule_id' => $other->id, 'date' => '2026-10-13'])->assertForbidden();
        $this->actingAs(User::where('role', 'mahasiswa')->firstOrFail())->get(route('schedules.index'))->assertForbidden();
    }

    public function test_beranda_menampilkan_ringkasan_pemesanan_sendiri(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();
        $this->actingAs($user)->post(route('bookings.store'), $this->payload());

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('Halo,')->assertSee('Kuliah pengganti')->assertSee('Disetujui')
            ->assertViewHas('stats', fn ($s) => $s['approved'] === 1 && $s['active_week'] === 1);
        $this->get('/')->assertRedirect('/beranda');
    }

    public function test_kalender_menampilkan_kuliah_tetap_dan_menandai_bentrok(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        // Kamis Sesi 4: F-208 dipakai kuliah IMK 5C, jadi blok kuliah muncul.
        $this->actingAs($user)->get(route('calendar.index', ['date' => '2026-10-15']))
            ->assertOk()->assertSee('Kalender Ketersediaan')->assertSee('Interaksi Manusia dan Komputer')->assertSee('Sem. 5C');

        // Pemesanan menunggu yang menimpa kuliah (dimasukkan langsung, melewati validasi) tampil sebagai bentrok.
        $room = Room::where('name', 'F-208')->firstOrFail();
        $s4 = TimeSlot::where('code', 'S4')->value('id');
        Booking::create([
            'user_id' => $user->id, 'room_id' => $room->id, 'start_slot_id' => $s4, 'end_slot_id' => $s4,
            'title' => 'Rapat organisasi', 'purpose' => 'x', 'purpose_type' => 'acara',
            'date' => '2026-10-15', 'participants' => 30, 'status' => Booking::STATUS_PENDING,
        ]);
        $this->actingAs($user)->get(route('calendar.index', ['date' => '2026-10-15']))
            ->assertSee('Rapat organisasi (bentrok)', false);
    }

    public function test_admin_bisa_mengunggah_foto_ruangan_opsional_dan_menolak_file_non_gambar(): void
    {
        Storage::fake('public');
        $admin = User::where('role', 'admin')->firstOrFail();
        $room = Room::where('name', 'F-208')->firstOrFail();
        $data = ['building_id' => $room->building_id, 'name' => $room->name, 'capacity' => $room->capacity, 'type' => $room->type, 'is_active' => 1];

        $this->actingAs($admin)->put(route('admin.rooms.update', $room), $data + ['photo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('photo');

        $this->actingAs($admin)->put(route('admin.rooms.update', $room), $data + ['photo' => UploadedFile::fake()->createWithContent('ruang.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='))])
            ->assertSessionDoesntHaveErrors();
        $room->refresh();
        $this->assertNotNull($room->photo_path);
        Storage::disk('public')->assertExists($room->photo_path);

        $this->actingAs($admin)->put(route('admin.rooms.update', $room), $data + ['remove_photo' => 1]);
        $this->assertNull($room->fresh()->photo_path);
    }

    public function test_halaman_profil_tampil_untuk_setiap_peran(): void
    {
        foreach (['mahasiswa', 'dosen', 'admin'] as $role) {
            $this->actingAs(User::where('role', $role)->firstOrFail())->get(route('profile.show'))->assertOk();
        }
    }

    public function test_admin_mengelola_akun_dan_nonadmin_ditolak(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();
        $mhs = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($mhs)->get(route('admin.users.index'))->assertForbidden();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Dosen Baru', 'email' => 'dosenbaru@kampus.test', 'role' => 'dosen', 'nim_nidn' => '0411099001', 'password' => 'rahasia123',
        ])->assertRedirect(route('admin.users.index'));
        $baru = User::where('email', 'dosenbaru@kampus.test')->firstOrFail();
        $this->assertSame('dosen', $baru->role);

        $this->actingAs($admin)->put(route('admin.users.update', $baru), [
            'name' => 'Dosen Baru', 'email' => 'dosenbaru@kampus.test', 'role' => 'dosen', 'nim_nidn' => '0411099001', 'password' => '',
        ])->assertSessionDoesntHaveErrors();

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'mahasiswa', 'nim_nidn' => $admin->nim_nidn ?: '1',
        ]);
        $this->assertSame('admin', $admin->fresh()->role);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHasErrors('user');
        $this->actingAs($admin)->delete(route('admin.users.destroy', $baru))->assertRedirect();
        $this->assertNull(User::where('email', 'dosenbaru@kampus.test')->first());
    }

    public function test_beranda_menampilkan_prediksi_keramaian_dari_jadwal_kuliah(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()->assertSee('PREDIKSI KERAMAIAN')->assertSee('Biasanya paling penuh')->assertSee('Paling lengang');
    }

    public function test_asisten_menjawab_pemesanan_sendiri_dan_ruangan_kosong_tanpa_api_key(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($user)->get(route('dashboard', ['tanya' => 'pemesananku yang menunggu']))
            ->assertOk()->assertSee('Belum ada pemesanan dengan status menunggu')->assertSee('dipahami oleh aturan');

        $this->actingAs($user)->get(route('dashboard', ['tanya' => 'ruang untuk 10 orang Kamis sore']))
            ->assertOk()->assertSee('ruangan kosong');

        $this->actingAs($user)->get(route('dashboard', ['tanya' => 'halo']))
            ->assertOk()->assertSee('Aku bisa mencari ruangan kosong');
    }

    public function test_cari_ruangan_menampilkan_skor_kecocokan_dan_membawa_jumlah_peserta_ke_form_pemesanan(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($user)->get(route('rooms.index', ['capacity' => 20]))
            ->assertOk()->assertSee('Skor kecocokan');

        $this->actingAs($user)->get(route('rooms.index', ['q' => 'ruang untuk 20 orang Kamis sore']))
            ->assertOk()->assertSee('participants=20', false);
    }

    public function test_admin_membuat_laporan_bulanan_dan_nonadmin_ditolak(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $mhs = User::where('role', 'mahasiswa')->firstOrFail();
        $room = Room::where('name', 'F-208')->firstOrFail();
        $slot = TimeSlot::where('code', 'S2')->value('id');

        foreach (['approved', 'approved', 'rejected', 'cancelled'] as $status) {
            Booking::create([
                'user_id' => $mhs->id, 'room_id' => $room->id, 'start_slot_id' => $slot, 'end_slot_id' => $slot,
                'title' => 'Rapat', 'purpose' => 'Rapat', 'purpose_type' => 'rapat', 'date' => '2026-09-10',
                'participants' => 20, 'status' => $status,
            ]);
        }

        $this->actingAs($mhs)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($mhs)->post(route('admin.reports.store'), ['bulan' => '2026-09'])->assertForbidden();

        $this->actingAs($admin)->post(route('admin.reports.store'), ['bulan' => '2026-11'])->assertSessionHasErrors('bulan');

        $this->actingAs($admin)->post(route('admin.reports.store'), ['bulan' => '2026-09'])
            ->assertRedirect(route('admin.reports.show', '2026-09'));
        $this->assertDatabaseHas('monthly_reports', ['period' => '2026-09', 'source' => 'rules']);

        $this->actingAs($admin)->get(route('admin.reports.show', '2026-09'))
            ->assertOk()->assertSee('Laporan September 2026')->assertSee('4 pemesanan')->assertSee('F-208');
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()->assertSee('September 2026');

        // Dibuat ulang untuk bulan yang sama memperbarui, bukan menggandakan.
        $this->actingAs($admin)->post(route('admin.reports.store'), ['bulan' => '2026-09']);
        $this->assertDatabaseCount('monthly_reports', 1);
    }

    public function test_perintah_laporan_bulanan_membuat_laporan_bulan_lalu_dan_menolak_format_salah(): void
    {
        $this->artisan('ruangin:laporan-bulanan')->assertSuccessful();
        $this->assertDatabaseHas('monthly_reports', ['period' => '2026-09']);

        $this->artisan('ruangin:laporan-bulanan', ['--bulan' => '09-2026'])->assertFailed();
    }

    public function test_login_dibatasi_setelah_enam_percobaan_gagal_per_menit(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/masuk', ['email' => 'admin@ruangin.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        }

        $this->post('/masuk', ['email' => 'admin@ruangin.test', 'password' => 'password'])->assertStatus(429);
    }

    public function test_cari_dengan_ai_memakai_llm_bila_kunci_ada_dan_menolak_keluaran_tidak_valid(): void
    {
        config(['ruangin.ai.key' => 'kunci-uji']);
        Http::fake(['integrate.api.nvidia.com/*' => Http::response(['choices' => [['message' => ['content' => json_encode([
            'capacity' => 20, 'date' => '2026-10-15', 'slot_codes' => ['S3', 'XX'], 'facilities' => ['smart tv', 'hologram'],
        ])]]]])]);
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($user)->get(route('rooms.index', ['q' => 'ruang buat 20 orang']))
            ->assertOk()->assertSee('LLM')->assertSee('Kapasitas 20 orang')->assertDontSee('XX')->assertDontSee('hologram');

        // Http::fake kedua tidak menimpa yang pertama (stub pertama yang cocok menang), jadi mulai dari pabrik baru.
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['integrate.api.nvidia.com/*' => Http::response('error', 500)]);
        $this->actingAs($user)->get(route('rooms.index', ['q' => 'ruang buat 20 orang']))
            ->assertOk()->assertSee('(aturan)');
    }

    public function test_panggilan_llm_dibatasi_per_pengguna_lalu_kembali_ke_aturan(): void
    {
        config(['ruangin.ai.key' => 'kunci-uji', 'ruangin.ai.per_minute' => 3]);
        Http::fake(['integrate.api.nvidia.com/*' => Http::response(['choices' => [['message' => ['content' => '{"capacity":10,"date":null,"slot_codes":[],"facilities":[]}']]]])]);
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        for ($i = 0; $i < 6; $i++) {
            $this->actingAs($user)->get(route('rooms.index', ['q' => 'ruang 10 orang']))->assertOk();
        }

        Http::assertSentCount(3);
    }

    public function test_akun_admin_boleh_tanpa_nim_nidn_tetapi_dosen_wajib(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Admin Dua', 'email' => 'admin2@kampus.test', 'role' => 'admin', 'nim_nidn' => '', 'password' => 'rahasia123',
        ])->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('users', ['email' => 'admin2@kampus.test', 'role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Dosen Tanpa NIDN', 'email' => 'dosen2@kampus.test', 'role' => 'dosen', 'nim_nidn' => '', 'password' => 'rahasia123',
        ])->assertSessionHasErrors('nim_nidn');
    }

    private function csv(string $body): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('jadwal.csv', "hari,sesi_awal,sesi_akhir,kelas,mata_kuliah,dosen,ruangan\n" . $body);
    }

    public function test_admin_mengimpor_jadwal_csv_dan_ruangan_langsung_terblokir_untuk_pemesanan(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $before = \App\Models\Schedule::count();

        $this->actingAs($admin)->post(route('admin.schedules.import.store'), [
            'semester' => '2027/2028 Genap',
            'file' => $this->csv("Kamis,S2,S2,9Z,Mata Kuliah Uji,\"Dosen Uji, M.Kom\",F-208\nJumat,S1,S2,9Z,Mata Kuliah Uji,Dosen Uji,F-207\n"),
        ])->assertRedirect(route('admin.schedules.import'))->assertSessionHas('status');

        $this->assertSame($before + 2, \App\Models\Schedule::count());
        $this->assertDatabaseHas('schedules', ['course_name' => 'Mata Kuliah Uji', 'lecturer' => 'Dosen Uji, M.Kom', 'semester' => '2027/2028 Genap']);

        // F-208 Kamis Sesi 2 kini bentrok dengan kuliah hasil impor.
        $mhs = User::where('role', 'mahasiswa')->firstOrFail();
        $this->actingAs($mhs)->post(route('bookings.store'), $this->payload())->assertSessionHasErrors('room_id');

        // Mengimpor file yang sama lagi memperbarui, bukan menggandakan.
        $this->actingAs($admin)->post(route('admin.schedules.import.store'), [
            'semester' => '2027/2028 Genap',
            'file' => $this->csv("Kamis,S2,S2,9Z,Mata Kuliah Uji,\"Dosen Uji, M.Kom\",F-208\n"),
        ]);
        $this->assertSame($before + 2, \App\Models\Schedule::count());
    }

    public function test_impor_jadwal_dibatalkan_seluruhnya_bila_ada_baris_salah(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $before = \App\Models\Schedule::count();

        $this->actingAs($admin)->post(route('admin.schedules.import.store'), [
            'semester' => '2027/2028 Genap',
            'file' => $this->csv("Kamis,S2,S2,9Z,Valid,Dosen,F-208\nHari Libur,S2,S2,9Z,Salah,Dosen,F-208\nSenin,S1,S1,9Z,Ruang Hantu,Dosen,Tidak Ada\n"),
        ])->assertSessionHas('import_errors')->assertSessionHas('import_error_total', 2);

        $this->assertSame($before, \App\Models\Schedule::count());
    }

    public function test_impor_jadwal_mode_ganti_menghapus_jadwal_lama_semester_yang_sama(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $semester = \App\Models\Schedule::value('semester');

        $this->actingAs($admin)->post(route('admin.schedules.import.store'), [
            'semester' => $semester, 'replace' => 1,
            'file' => $this->csv("Senin,S1,S1,1A,Satu-satunya,Dosen,F-208\n"),
        ])->assertSessionHas('status');

        $this->assertSame(1, \App\Models\Schedule::where('semester', $semester)->count());
    }

    public function test_impor_jadwal_hanya_untuk_admin_dan_templat_bisa_diunduh(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $mhs = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($mhs)->get(route('admin.schedules.import'))->assertForbidden();
        $this->actingAs($mhs)->post(route('admin.schedules.import.store'), ['semester' => 'x', 'file' => $this->csv('')])->assertForbidden();

        $this->actingAs($admin)->get(route('admin.schedules.import'))->assertOk()->assertSee('Impor Jadwal Kuliah');
        $this->actingAs($admin)->get(route('admin.schedules.import.template'))->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="templat-jadwal-kuliah.csv"');
        $this->actingAs($admin)->post(route('admin.schedules.import.store'), ['semester' => 'x'])->assertSessionHasErrors('file');
    }

    public function test_admin_mengelola_fasilitas_dan_nonadmin_ditolak(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $mhs = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($mhs)->get(route('admin.facilities.index'))->assertForbidden();
        $this->actingAs($mhs)->post(route('admin.facilities.store'), ['name' => 'Hologram'])->assertForbidden();

        $this->actingAs($admin)->get(route('admin.facilities.index'))->assertOk()->assertSee('Smart TV');

        $this->actingAs($admin)->post(route('admin.facilities.store'), ['name' => '  Mic   Wireless '])->assertRedirect(route('admin.facilities.index'));
        $baru = \App\Models\Facility::where('name', 'Mic Wireless')->firstOrFail();

        // Nama kembar ditolak walau beda huruf besar.
        $this->actingAs($admin)->post(route('admin.facilities.store'), ['name' => 'mic wireless'])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('admin.facilities.store'), ['name' => ''])->assertSessionHasErrors('name');

        // Mengubah tanpa mengganti nama tidak dianggap kembar dengan dirinya sendiri.
        $this->actingAs($admin)->put(route('admin.facilities.update', $baru), ['name' => 'Mic Wireless'])->assertSessionDoesntHaveErrors();
        $this->actingAs($admin)->put(route('admin.facilities.update', $baru), ['name' => 'Mikrofon'])->assertRedirect();
        $this->assertSame('Mikrofon', $baru->fresh()->name);

        // Menghapus fasilitas yang terpasang melepasnya dari ruangan.
        $room = Room::where('name', 'F-208')->firstOrFail();
        $room->facilities()->attach($baru);
        $this->actingAs($admin)->delete(route('admin.facilities.destroy', $baru))->assertRedirect();
        $this->assertNull(\App\Models\Facility::find($baru->id));
        $this->assertFalse($room->fresh()->facilities->contains('id', $baru->id));
    }

    public function test_admin_menyusun_dan_menyimpan_jadwal_otomatis_tanpa_bentrok(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $mhs = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($mhs)->get(route('admin.autoschedule.index'))->assertForbidden();
        $this->actingAs($mhs)->post(route('admin.autoschedule.preview'), [])->assertForbidden();

        $payload = [
            'activities' => "Seminar A | 40 | 2 | Smart TV\nSeminar B | 40 | 2 | Smart TV\nRapat | 10 | 1",
            'from' => '2026-10-13', 'days' => 3, 'purpose_type' => 'acara',
        ];
        // Baris rusak -> tidak ada rencana tersimpan.
        $this->actingAs($admin)->post(route('admin.autoschedule.preview'), ['activities' => 'rusak'] + $payload)
            ->assertSessionHas('parse_errors');

        $this->actingAs($admin)->post(route('admin.autoschedule.preview'), $payload)->assertRedirect(route('admin.autoschedule.index'));
        $this->get(route('admin.autoschedule.index'))->assertOk()->assertSee('Seminar A')->assertSee('Simpan 3 kegiatan');

        $before = Booking::count();
        $this->post(route('admin.autoschedule.store'))->assertRedirect();
        $this->assertSame($before + 3, Booking::count());
        $new = Booking::latest('id')->take(3)->get();
        $this->assertTrue($new->every(fn ($b) => $b->status === Booking::STATUS_APPROVED));

        // Tidak ada dua pemesanan baru yang bertabrakan pada ruangan dan tanggal yang sama.
        $svc = app(\App\Services\BookingService::class);
        foreach ($new as $b) {
            $this->assertSame([], $svc->findConflicts($b->room_id, $b->date->toDateString(), $b->startSlot, $b->endSlot, $b->id));
        }

        // Simpan kedua kali tanpa rencana baru ditolak (rencana sudah dipakai).
        $this->post(route('admin.autoschedule.store'))->assertSessionHasErrors('plan');
        $this->assertSame($before + 3, Booking::count());
    }

    public function test_kalender_terbuka_tanpa_tanggal_dan_dengan_tanggal_rusak(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();

        $this->actingAs($user)->get(route('calendar.index'))->assertOk()->assertSee('Kalender Ketersediaan');
        $this->actingAs($user)->get(route('calendar.index', ['date' => 'bukan-tanggal']))->assertOk();
        $this->actingAs($user)->get(route('calendar.index', ['date' => '2026-02-31']))->assertOk();
        $this->actingAs($user)->get(route('calendar.index', ['date' => ['x']]))->assertOk();
        $this->actingAs($user)->get(route('calendar.index', ['date' => '2026-10-15']))->assertOk()->assertSee('15 Okt 2026');
        $this->actingAs($user)->get(route('calendar.index'))->assertSee('Proyek UTS Pemrograman Framework');
    }

    public function test_kalender_hari_ini_menampilkan_garis_waktu_sekarang_dan_hari_lain_tidak(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();
        $tz = config('ruangin.timezone', 'Asia/Jakarta');
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-10-14 10:30', $tz));

        $this->actingAs($user)->get(route('calendar.index', ['date' => '2026-10-14']))->assertOk()->assertSee('10:30', false)->assertSee('border-bad', false);
        $this->actingAs($user)->get(route('calendar.index', ['date' => '2026-10-15']))->assertOk()->assertDontSee('border-bad', false);
    }

    public function test_sesi_hari_ini_yang_sudah_dimulai_tidak_bisa_dipesan(): void
    {
        $user = User::where('role', 'mahasiswa')->firstOrFail();
        $tz = config('ruangin.timezone', 'Asia/Jakarta');
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-10-14 11:00', $tz)); // Rabu, Sesi 2 (10.00) sudah mulai

        $this->actingAs($user)->post(route('bookings.store'), $this->payload(['date' => '2026-10-14']))
            ->assertSessionHasErrors('start_slot_id');
        $this->assertSame(0, Booking::count());

        // Sesi 3 (13.00) hari yang sama masih bisa.
        $s3 = TimeSlot::where('code', 'S3')->value('id');
        $this->actingAs($user)->post(route('bookings.store'), $this->payload(['date' => '2026-10-14', 'start_slot_id' => $s3, 'end_slot_id' => $s3]))
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Booking::count());
    }

    public function test_daftar_pemesanan_dan_pengguna_dipaginasi(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $mhs = User::where('role', 'mahasiswa')->firstOrFail();
        Booking::factory()->count(17)->create(['user_id' => $mhs->id]);
        User::factory()->count(25)->create();

        $this->actingAs($mhs)->get(route('bookings.index'))->assertOk()->assertSee('page=2', false);
        $this->actingAs($mhs)->get(route('bookings.index', ['page' => 2]))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('page=2', false);
    }

    public function test_semua_fitur_memakai_aturan_pemakaian_ruangan_yang_sama(): void
    {
        // Pertemuan kuliah yang dibatalkan dosen dan pemesanan ditolak tidak boleh memblokir ruangan di fitur mana pun.
        $usage = app(\App\Services\RoomUsage::class);
        $room = Room::where('name', 'F-208')->firstOrFail();
        $schedule = \App\Models\Schedule::where('room_id', $room->id)->where('day_of_week', 4)->firstOrFail(); // Kamis

        $on = fn () => collect($usage->on('2026-10-15', $room->id))->where('kind', 'schedule')->count();
        $before = $on();
        $this->assertGreaterThan(0, $before);
        $this->assertArrayHasKey($room->id, $usage->busyMap('2026-10-15'));

        \App\Models\ScheduleException::create(['schedule_id' => $schedule->id, 'date' => '2026-10-15', 'reason' => 'Sakit']);
        $this->assertSame($before - 1, $on());

        $user = User::where('role', 'mahasiswa')->firstOrFail();
        Booking::factory()->create(['user_id' => $user->id, 'room_id' => $room->id, 'date' => '2026-10-16', 'status' => Booking::STATUS_REJECTED]);
        Booking::factory()->create(['user_id' => $user->id, 'room_id' => $room->id, 'date' => '2026-10-16', 'status' => Booking::STATUS_APPROVED]);
        $statuses = collect($usage->on('2026-10-16', $room->id))->where('kind', 'booking')->pluck('status')->all();
        $this->assertSame([Booking::STATUS_APPROVED], $statuses);
        $this->assertSame([Booking::STATUS_APPROVED], collect($usage->on('2026-10-16', $room->id, [Booking::STATUS_APPROVED]))->where('kind', 'booking')->pluck('status')->all());
    }
}
