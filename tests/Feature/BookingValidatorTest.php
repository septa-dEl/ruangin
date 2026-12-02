<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Models\User;
use App\Support\PurposeCheck;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Validator AI memutuskan pemesanan; admin hanya memantau. */
class BookingValidatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-12'); // Senin
        $this->seed(DatabaseSeeder::class);
    }

    private function payload(array $override = []): array
    {
        $slot = TimeSlot::where('code', 'S2')->value('id');

        return array_merge([
            'room_id' => Room::where('name', 'F-208')->value('id'),
            'date' => '2026-10-15', 'start_slot_id' => $slot, 'end_slot_id' => $slot,
            'title' => 'Kuliah pengganti', 'purpose' => 'Mengganti pertemuan yang libur',
            'purpose_type' => 'kuliah_pengganti', 'participants' => 25,
        ], $override);
    }

    private function mhs(): User
    {
        return User::where('role', 'mahasiswa')->firstOrFail();
    }

    private function llm(array $verdict): void
    {
        config(['ruangin.ai.key' => 'test-key']);
        Http::fake(['integrate.api.nvidia.com/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode($verdict)]]],
        ])]);
    }

    public function test_purpose_check_mengenali_teks_asal_ketik(): void
    {
        foreach (['', 'ab', 'aaaaaaaa', '!!!!!!!!!!', 'qwrtpsdfghjk'] as $bad) {
            $this->assertTrue(PurposeCheck::looksMeaningless($bad), $bad);
        }
        foreach (['Rapat', 'UTS Pemrograman Framework', 'Latihan tim lomba', 'Bimbingan skripsi'] as $ok) {
            $this->assertFalse(PurposeCheck::looksMeaningless($ok), $ok);
        }
    }

    public function test_keperluan_asal_ketik_ditolak_otomatis_dan_tersimpan_sebagai_riwayat(): void
    {
        $user = $this->mhs();

        $this->actingAs($user)->post(route('bookings.store'), $this->payload(['purpose' => 'qwrtpsdfghjk']))
            ->assertRedirect(route('bookings.index'))->assertSessionHasErrors('booking');

        $b = Booking::firstOrFail();
        $this->assertSame(Booking::STATUS_REJECTED, $b->status);
        $this->assertStringContainsString('Keperluan tidak jelas', $b->reject_reason);
        $this->assertSame('rules', $b->decision_source);
        $this->actingAs($user)->get(route('bookings.index'))->assertSee('Pesan ulang');
    }

    public function test_kuota_pemesanan_aktif_per_minggu_ditolak_setelah_batas(): void
    {
        $user = $this->mhs();
        $room = Room::where('name', 'F-209')->firstOrFail();
        Booking::factory()->count(5)->approved()->create(['user_id' => $user->id, 'room_id' => $room->id, 'date' => '2026-10-14']);

        $this->actingAs($user)->post(route('bookings.store'), $this->payload())->assertSessionHasErrors('booking');
        $this->assertStringContainsString('Batas 5 pemesanan aktif', Booking::latest('id')->firstOrFail()->reject_reason);

        // Minggu berikutnya masih bebas.
        $this->actingAs($user)->post(route('bookings.store'), $this->payload(['date' => '2026-10-22']))->assertSessionDoesntHaveErrors();
        $this->assertSame(Booking::STATUS_APPROVED, Booking::latest('id')->firstOrFail()->status);
    }

    public function test_ruangan_jauh_lebih_besar_dari_kebutuhan_disetujui_tetapi_ditandai(): void
    {
        Room::where('name', 'F-208')->update(['capacity' => 60]);

        $this->actingAs($this->mhs())->post(route('bookings.store'), $this->payload(['participants' => 5]))->assertSessionDoesntHaveErrors();

        $b = Booking::firstOrFail();
        $this->assertSame(Booking::STATUS_APPROVED, $b->status);
        $this->assertTrue($b->needs_attention);
        $this->assertStringContainsString('jauh lebih besar', $b->decision_note);
    }

    public function test_llm_menolak_hanya_bila_yakin_dan_selebihnya_menandai(): void
    {
        $this->llm(['verdict' => 'reject', 'confidence' => 0.95, 'reason' => 'Jualan <b>pribadi</b>, bukan kegiatan kampus']);
        $this->actingAs($this->mhs())->post(route('bookings.store'), $this->payload(['title' => 'Bazar', 'purpose' => 'Jualan baju untuk bisnis pribadi']))
            ->assertSessionHasErrors('booking');
        $rejected = Booking::firstOrFail();
        $this->assertSame(Booking::STATUS_REJECTED, $rejected->status);
        $this->assertSame('llm', $rejected->decision_source);
        $this->assertStringContainsString('Jualan pribadi', $rejected->reject_reason);
        $this->assertStringNotContainsString('<b>', $rejected->reject_reason);

        Booking::query()->delete();
        Http::swap(new \Illuminate\Http\Client\Factory());
        $this->llm(['verdict' => 'reject', 'confidence' => 0.5, 'reason' => 'Kurang yakin']);
        $this->actingAs($this->mhs())->post(route('bookings.store'), $this->payload())->assertSessionDoesntHaveErrors();
        $b = Booking::firstOrFail();
        $this->assertSame(Booking::STATUS_APPROVED, $b->status);
        $this->assertTrue($b->needs_attention);
        $this->assertSame('llm', $b->decision_source);
    }

    public function test_keluaran_llm_tidak_valid_atau_gagal_jatuh_ke_aturan(): void
    {
        $this->llm(['verdict' => 'setujui-semua', 'confidence' => 5, 'reason' => 'x']);
        $this->actingAs($this->mhs())->post(route('bookings.store'), $this->payload())->assertSessionDoesntHaveErrors();
        $b = Booking::firstOrFail();
        $this->assertSame(Booking::STATUS_APPROVED, $b->status);
        $this->assertSame('rules', $b->decision_source);
        $this->assertFalse($b->needs_attention);

        Booking::query()->delete();
        Http::swap(new \Illuminate\Http\Client\Factory());
        config(['ruangin.ai.key' => 'test-key']);
        Http::fake(['integrate.api.nvidia.com/*' => Http::response('galat', 500)]);
        $this->actingAs($this->mhs())->post(route('bookings.store'), $this->payload())->assertSessionDoesntHaveErrors();
        $this->assertSame('rules', Booking::firstOrFail()->decision_source);
    }

    public function test_pemesanan_admin_tidak_dinilai_llm(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->llm(['verdict' => 'reject', 'confidence' => 1, 'reason' => 'Tolak']);

        $this->actingAs($admin)->post(route('bookings.store'), $this->payload())->assertSessionDoesntHaveErrors();

        $this->assertSame(Booking::STATUS_APPROVED, Booking::firstOrFail()->status);
        Http::assertNothingSent();
    }

    public function test_admin_memantau_keputusan_ai_dan_pengguna_lain_ditolak(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($this->mhs())->post(route('bookings.store'), $this->payload(['purpose' => 'qwrtpsdfghjk']));
        // Yang ditolak tidak memblokir ruangan, jadi pengajuan kedua di slot yang sama bisa disetujui.
        Room::where('name', 'F-208')->update(['capacity' => 60]);
        $this->actingAs($this->mhs())->post(route('bookings.store'), $this->payload(['participants' => 5]));

        $this->actingAs($this->mhs())->get(route('admin.bookings.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.bookings.index'))->assertOk()
            ->assertSee('Pemantauan Pemesanan')->assertSee('Keperluan tidak jelas')->assertSee('Perlu perhatian')
            ->assertDontSee('Setujui')->assertDontSee('Tolak');
        $this->actingAs($admin)->get(route('admin.bookings.index', ['status' => 'perhatian']))->assertOk()
            ->assertSee('jauh lebih besar')->assertDontSee('Keperluan tidak jelas');
        $this->actingAs($admin)->get(route('admin.bookings.index', ['status' => 'rejected']))->assertOk()->assertSee('Keperluan tidak jelas');
    }

    public function test_permintaan_ke_nvidia_memakai_bearer_model_dan_format_openai(): void
    {
        config(['ruangin.ai.key' => 'nvapi-uji', 'ruangin.ai.model' => 'meta/llama-3.3-70b-instruct']);
        Http::fake(['integrate.api.nvidia.com/*' => Http::response(['choices' => [['message' => ['content' => "Berikut hasilnya:\n```json\n{\"capacity\":12,\"date\":null,\"slot_codes\":[],\"facilities\":[]}\n```"]]]])]);

        $parsed = app(\App\Services\AiSchedulerService::class)->parseRequest('ruang untuk 12 orang');

        $this->assertSame(12, $parsed['capacity']);
        $this->assertSame('llm', $parsed['source']);
        Http::assertSent(fn ($r) => $r->url() === 'https://integrate.api.nvidia.com/v1/chat/completions'
            && $r->hasHeader('Authorization', 'Bearer nvapi-uji')
            && str_contains($r->header('User-Agent')[0] ?? '', 'Ruangin')
            && $r['model'] === 'meta/llama-3.3-70b-instruct'
            && $r['messages'][0]['role'] === 'system'
            && $r['messages'][1]['content'] === 'ruang untuk 12 orang');
    }

    public function test_blok_berpikir_model_dibuang(): void
    {
        config(['ruangin.ai.key' => 'nvapi-uji']);
        Http::fake(['integrate.api.nvidia.com/*' => Http::response(['choices' => [['message' => ['content' => '<think>mikir {x}</think>{"capacity":8,"date":null,"slot_codes":[],"facilities":[]}']]]])]);

        $this->assertSame(8, app(\App\Services\AiSchedulerService::class)->parseRequest('ruang 8 orang')['capacity']);
    }

    public function test_jawaban_tanpa_konten_jatuh_ke_aturan(): void
    {
        config(['ruangin.ai.key' => 'nvapi-uji']);
        Http::fake(['integrate.api.nvidia.com/*' => Http::response(['choices' => [['message' => ['content' => null]]]])]);

        $this->assertSame('rules', app(\App\Services\AiSchedulerService::class)->parseRequest('ruang 8 orang')['source']);
    }

    /** Pengajuan Sabtu (di luar hari kuliah) dengan dokumen izin: menunggu admin. */
    private function pengajuanAkhirPekan(array $override = []): Booking
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->actingAs($this->mhs())->post(route('bookings.store'), $this->payload($override + [
            'date' => '2026-10-17', 'purpose_type' => 'seminar', 'title' => 'Seminar proposal', 'purpose' => 'Seminar proposal skripsi angkatan 2022',
            'permit_document' => \Illuminate\Http\UploadedFile::fake()->create('izin.pdf', 100, 'application/pdf'),
        ]))->assertSessionDoesntHaveErrors();

        return Booking::firstOrFail();
    }

    public function test_ringkasan_llm_untuk_admin_disimpan_bersih_dan_tampil_di_kartu(): void
    {
        $this->llm(['verdict' => 'ok', 'confidence' => 0.9, 'reason' => 'Wajar',
            'summary' => 'Seminar <b>proposal</b> skripsi. Peserta 25 orang wajar dan izin terlampir.']);
        $b = $this->pengajuanAkhirPekan();

        $this->assertSame(Booking::STATUS_PENDING, $b->status);
        $this->assertSame('Seminar proposal skripsi. Peserta 25 orang wajar dan izin terlampir.', $b->ai_summary);

        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.bookings.index', ['status' => 'pending']))->assertOk()
            ->assertSee('Ringkasan AI')->assertSee('Peserta 25 orang wajar dan izin terlampir.')
            ->assertSee('Dokumen izin terlampir')->assertSee('Kapasitas wajar');
    }

    public function test_tanpa_llm_kartu_admin_memakai_ringkasan_aturan_dan_penanda_risiko(): void
    {
        Room::where('name', 'F-208')->update(['capacity' => 26]); // 25 dari 26 kursi = mendekati batas
        $b = $this->pengajuanAkhirPekan();
        $this->assertNull($b->ai_summary);

        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.bookings.index', ['status' => 'pending']))->assertOk()
            ->assertSee('Ringkasan otomatis')->assertSee('Seminar proposal')
            ->assertSee('Peserta mendekati batas kapasitas (25 dari 26)');
    }

    public function test_ringkasan_tidak_muncul_untuk_pengajuan_yang_sudah_diputuskan(): void
    {
        $this->actingAs($this->mhs())->post(route('bookings.store'), $this->payload())->assertSessionDoesntHaveErrors();
        $this->assertSame(Booking::STATUS_APPROVED, Booking::firstOrFail()->status);

        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.bookings.index'))->assertOk()->assertDontSee('Ringkasan otomatis')->assertDontSee('Ringkasan AI');
    }
}
