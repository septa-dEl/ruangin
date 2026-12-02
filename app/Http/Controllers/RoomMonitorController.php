<?php

namespace App\Http\Controllers;

use App\Support\Clock;
use App\Services\RoomMonitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/** Pantauan ruangan untuk admin dan dosen. Halaman memperbarui diri lewat polling JSON. */
class RoomMonitorController extends Controller
{
    public function __construct(private readonly RoomMonitorService $monitor)
    {
    }

    public function index(): View
    {
        return view('monitor.index', ['snapshot' => $this->monitor->snapshot($this->now())]);
    }

    public function data(): JsonResponse
    {
        return response()->json($this->monitor->snapshot($this->now()));
    }

    private function now()
    {
        return Clock::now();
    }
}
