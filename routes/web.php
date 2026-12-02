<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BookingMonitorController;
use App\Http\Controllers\Admin\AutoScheduleController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\MonthlyReportController;
use App\Http\Controllers\Admin\RoomController as AdminRoomController;
use App\Http\Controllers\Admin\ScheduleImportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RoomMonitorController;
use App\Http\Controllers\RoomSearchController;
use App\Http\Controllers\ScheduleCancellationController;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Support\Facades\Route;

Route::middleware(SecurityHeaders::class)->group(function () {

Route::redirect('/', '/beranda');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:6,1');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profil', [\App\Http\Controllers\ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/profil', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/sandi', [\App\Http\Controllers\ProfileController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');
    Route::get('/beranda', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/kalender', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('/ruangan', [RoomSearchController::class, 'index'])->name('rooms.index');

    Route::get('/pemesanan', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/pemesanan/baru', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/pemesanan', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('bookings.store');
    Route::get('/pemesanan/{booking}/ubah', [BookingController::class, 'edit'])->name('bookings.edit');
    Route::put('/pemesanan/{booking}', [BookingController::class, 'update'])->name('bookings.update');
    Route::patch('/pemesanan/{booking}/batal', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/pemesanan/{booking}/dokumen', [BookingMonitorController::class, 'permit'])->name('bookings.permit');

    Route::middleware(EnsureRole::class . ':admin,dosen')->group(function () {
        Route::get('/pantauan', [RoomMonitorController::class, 'index'])->name('monitor.index');
        Route::get('/pantauan/data', [RoomMonitorController::class, 'data'])->name('monitor.data');
        Route::get('/jadwal-mengajar', [ScheduleCancellationController::class, 'index'])->name('schedules.index');
        Route::post('/jadwal-mengajar/batal', [ScheduleCancellationController::class, 'store'])->name('schedules.cancel');
        Route::delete('/jadwal-mengajar/batal/{exception}', [ScheduleCancellationController::class, 'destroy'])->name('schedules.restore');
    });

    Route::prefix('admin')->name('admin.')->middleware(EnsureRole::class . ':admin')->group(function () {
        Route::get('/pemantauan-pemesanan', [BookingMonitorController::class, 'index'])->name('bookings.index');
        Route::patch('/pemantauan-pemesanan/{booking}/setujui', [BookingMonitorController::class, 'approve'])->name('bookings.approve');
        Route::delete('/pemantauan-pemesanan/{booking}', [BookingMonitorController::class, 'destroy'])->name('bookings.destroy');
        Route::patch('/pemantauan-pemesanan/{booking}/tolak', [BookingMonitorController::class, 'reject'])->name('bookings.reject');
        Route::get('/log-audit', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/penjadwalan', [AutoScheduleController::class, 'create'])->name('autoschedule.index');
        Route::post('/penjadwalan', [AutoScheduleController::class, 'preview'])->name('autoschedule.preview');
        Route::post('/penjadwalan/simpan', [AutoScheduleController::class, 'store'])->name('autoschedule.store');
        Route::get('/jadwal/impor', [ScheduleImportController::class, 'create'])->name('schedules.import');
        Route::post('/jadwal/impor', [ScheduleImportController::class, 'store'])->name('schedules.import.store');
        Route::get('/jadwal/impor/templat', [ScheduleImportController::class, 'template'])->name('schedules.import.template');
        Route::get('/laporan', [MonthlyReportController::class, 'index'])->name('reports.index');
        Route::post('/laporan', [MonthlyReportController::class, 'store'])->name('reports.store');
        Route::get('/laporan/{report:period}', [MonthlyReportController::class, 'show'])->name('reports.show');
        Route::resource('pengguna', AdminUserController::class)->parameters(['pengguna' => 'user'])->names('users')->except('show');
        Route::resource('fasilitas', FacilityController::class)->parameters(['fasilitas' => 'facility'])->names('facilities')->except('show');
        Route::resource('ruangan', AdminRoomController::class)->parameters(['ruangan' => 'room'])->names('rooms')->except('show');
        Route::resource('gedung', \App\Http\Controllers\Admin\BuildingController::class)->parameters(['gedung' => 'building'])->names('buildings')->except('show');
        Route::resource('sesi', \App\Http\Controllers\Admin\TimeSlotController::class)->parameters(['sesi' => 'slot'])->names('slots')->except('show');
        Route::resource('jadwal', \App\Http\Controllers\Admin\ScheduleController::class)->parameters(['jadwal' => 'schedule'])->names('schedules')->except('show')->where(['schedule' => '[0-9]+']);
    });
});

});
