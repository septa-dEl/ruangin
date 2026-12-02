<?php

namespace App\Http\Controllers;

use App\Support\Input;
use App\Support\Clock;
use App\Models\Booking;
use App\Services\AssistantService;
use App\Services\BusyForecastService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Beranda: ringkasan pemesanan milik pengguna. */
class DashboardController extends Controller
{
    public function __construct(
        private readonly AssistantService $assistant,
        private readonly BusyForecastService $forecast,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $now = Clock::now();
        $today = $now->toDateString();
        $mine = fn () => Booking::where('user_id', $user->id);

        $stats = [
            'active_week' => $mine()->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_APPROVED])
                ->whereBetween('date', [$now->startOfWeek()->toDateString(), $now->endOfWeek()->toDateString()])->count(),
            'approved' => $mine()->where('status', Booking::STATUS_APPROVED)->where('date', '>=', $today)->count(),
            'done_month' => $mine()->where('status', Booking::STATUS_APPROVED)
                ->whereBetween('date', [$now->startOfMonth()->toDateString(), $today])
                ->where('date', '<=', $today)->count(),
        ];

        $upcoming = $mine()->with(['room.building', 'startSlot', 'endSlot'])
            ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_APPROVED])
            ->where('date', '>=', $today)
            ->orderBy('date')->orderBy('start_slot_id')->limit(5)->get();

        $question = trim(Input::text($request, 'tanya'));
        $answer = $question !== '' ? $this->assistant->answer($user, mb_substr($question, 0, 300)) : null;

        return view('dashboard', ['stats' => $stats, 'upcoming' => $upcoming, 'now' => $now,
            'question' => $question, 'answer' => $answer, 'forecast' => $this->forecast->forecast()]);
    }
}
