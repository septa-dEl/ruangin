<?php

namespace App\Http\Controllers\Admin;

use App\Support\Audit;
use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Services\ScheduleImportService;
use App\Support\ScheduleCsvParser;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** F-09: admin mengunggah CSV jadwal kuliah tetap. */
class ScheduleImportController extends Controller
{
    public function create(): View
    {
        return view('admin.schedules.import', [
            'semesters' => Schedule::selectRaw('semester, count(*) as total')->groupBy('semester')->orderByDesc('semester')->pluck('total', 'semester'),
            'defaultSemester' => Schedule::latest('id')->value('semester') ?? '2026/2027 Gasal',
            'columns' => ScheduleCsvParser::COLUMNS,
        ]);
    }

    public function store(Request $request, ScheduleImportService $importer)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:1024'],
            'semester' => ['required', 'string', 'max:50'],
            'replace' => ['nullable', 'boolean'],
        ], [
            'file.required' => 'Pilih file CSV jadwal.',
            'file.mimes' => 'File harus berformat CSV.',
            'file.max' => 'Ukuran file maksimal 1 MB.',
        ]);

        $result = $importer->import((string) file_get_contents($request->file('file')->getRealPath()), trim($data['semester']), $request->boolean('replace'));

        if ($result['errors'] !== []) {
            return back()->withInput()->with('import_errors', array_slice($result['errors'], 0, 30))
                ->with('import_error_total', count($result['errors']));
        }

        Audit::log('schedule.imported', "Impor jadwal {$data['semester']}: {$result['created']} baru, {$result['updated']} diperbarui, {$result['deleted']} diganti.");

        return redirect()->route('admin.schedules.import')->with('status',
            "Impor selesai: {$result['created']} jadwal baru, {$result['updated']} diperbarui" . ($result['deleted'] ? ", {$result['deleted']} jadwal lama diganti" : '') . '.');
    }

    public function template(): Response
    {
        return response(ScheduleCsvParser::template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="templat-jadwal-kuliah.csv"',
        ]);
    }
}
