<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Clock;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Profil pengguna: identitas, statistik, dan kewenangan sesuai peran. */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $now = Clock::now();
        $mine = fn () => Booking::where('user_id', $user->id);

        $stats = [
            ['Total pemesanan', $mine()->count()],
            ['Disetujui', $mine()->where('status', Booking::STATUS_APPROVED)->count()],
            ['Ditolak AI', $mine()->where('status', Booking::STATUS_REJECTED)->count()],
        ];

        if ($user->isAdmin()) {
            $stats = [
                ['Perlu perhatian', Booking::where('status', Booking::STATUS_APPROVED)->where('needs_attention', true)->count()],
                ['Ruangan aktif', Room::where('is_active', true)->count()],
                ['Disetujui bulan ini', Booking::where('status', Booking::STATUS_APPROVED)
                    ->whereBetween('date', [$now->startOfMonth()->toDateString(), $now->endOfMonth()->toDateString()])->count()],
            ];
        } elseif ($user->role === 'dosen') {
            $stats[] = ['Jadwal mengajar', Schedule::ownedBy($user)->count()];
        }

        $abilities = match ($user->role) {
            'admin' => ['Memantau keputusan validator AI atas semua pemesanan', 'Kelola ruangan, fasilitas, dan foto ruangan', 'Pantauan ruangan real-time', 'Melihat dokumen izin semua pemesanan'],
            'dosen' => ['Pemesanan divalidasi dan disetujui otomatis oleh AI', 'Pantauan ruangan', 'Membatalkan jadwal mengajar sendiri', 'Seminar dan acara wajib melampirkan surat izin'],
            default => ['Mencari ruangan dan melihat kalender', 'Mengajukan pemesanan (divalidasi otomatis oleh AI)', 'Membatalkan pemesanan sendiri', 'Acara besar wajib melampirkan surat izin'],
        };

        return view('profile.show', compact('user', 'stats', 'abilities'));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return redirect()->route('profile.show')->with('status', 'Data diri diperbarui.');
    }

    public function password(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->validated('password')]); // di-hash oleh cast model
        // Tanpa kata sandi lama, sesi di perangkat lain ikut diputus supaya sesi yang tertinggal tidak bisa dipakai.
        Audit::log('user.password_changed', 'Kata sandi diganti oleh pemilik akun.', $request->user());
        Auth::logoutOtherDevices($request->validated('password'));
        $request->session()->regenerate();

        return redirect()->route('profile.show')->with('status', 'Kata sandi diperbarui. Perangkat lain dikeluarkan dari akun ini.');
    }
}
