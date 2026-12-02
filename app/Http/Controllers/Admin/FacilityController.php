<?php

namespace App\Http\Controllers\Admin;

use App\Support\Audit;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** F-03: CRUD fasilitas ruangan. Fasilitas dipasang ke ruangan lewat form Kelola Ruangan. */
class FacilityController extends Controller
{
    public function index(): View
    {
        return view('admin.facilities.index', ['facilities' => Facility::withCount('rooms')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.facilities.form', ['facility' => new Facility()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $facility = Facility::create($this->validated($request, null));
        Audit::log('room.facility_created', "Fasilitas {$facility->name} ditambahkan.", $facility);

        return redirect()->route('admin.facilities.index')->with('status', 'Fasilitas ditambahkan.');
    }

    public function edit(Facility $facility): View
    {
        return view('admin.facilities.form', ['facility' => $facility->loadCount('rooms')]);
    }

    public function update(Request $request, Facility $facility): RedirectResponse
    {
        $facility->update($this->validated($request, $facility));
        Audit::log('room.facility_updated', "Fasilitas {$facility->name} diperbarui.", $facility);

        return redirect()->route('admin.facilities.index')->with('status', 'Fasilitas diperbarui.');
    }

    /** Menghapus fasilitas melepasnya dari semua ruangan (tabel pivot ikut terhapus). */
    public function destroy(Facility $facility): RedirectResponse
    {
        Audit::log('room.facility_deleted', "Fasilitas {$facility->name} dihapus.", $facility);
        $facility->delete();

        return redirect()->route('admin.facilities.index')->with('status', 'Fasilitas dihapus.');
    }

    /** @return array{name: string} */
    private function validated(Request $request, ?Facility $facility): array
    {
        $request->merge(['name' => trim(preg_replace('/\s+/u', ' ', (string) $request->input('name')) ?? '')]);

        return $request->validate([
            'name' => ['required', 'string', 'max:50', function (string $attr, mixed $value, Closure $fail) use ($facility) {
                $taken = Facility::whereRaw('LOWER(name) = ?', [mb_strtolower((string) $value)])
                    ->when($facility, fn ($q) => $q->where('id', '!=', $facility->id))->exists();
                if ($taken) {
                    $fail('Fasilitas dengan nama itu sudah ada.');
                }
            }],
        ], ['name.required' => 'Nama fasilitas wajib diisi.', 'name.max' => 'Nama fasilitas maksimal 50 karakter.']);
    }
}
