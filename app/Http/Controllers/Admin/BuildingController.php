<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Support\Audit;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** CRUD gedung. Ruangan menginduk ke gedung, jadi gedung yang masih punya ruangan tidak bisa dihapus. */
class BuildingController extends Controller
{
    public function index(): View
    {
        return view('admin.buildings.index', ['buildings' => Building::withCount('rooms')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.buildings.form', ['building' => new Building()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $building = Building::create($this->validated($request, null));
        Audit::log('building.created', "Gedung {$building->name} ditambahkan.", $building);

        return redirect()->route('admin.buildings.index')->with('status', 'Gedung ditambahkan.');
    }

    public function edit(Building $building): View
    {
        return view('admin.buildings.form', ['building' => $building->loadCount('rooms')]);
    }

    public function update(Request $request, Building $building): RedirectResponse
    {
        $building->update($this->validated($request, $building));
        Audit::log('building.updated', "Gedung {$building->name} diperbarui.", $building);

        return redirect()->route('admin.buildings.index')->with('status', 'Gedung diperbarui.');
    }

    public function destroy(Building $building): RedirectResponse
    {
        if ($building->rooms()->exists()) {
            return back()->withErrors(['building' => "Gedung {$building->name} masih punya ruangan. Pindahkan atau hapus ruangannya dulu."]);
        }
        Audit::log('building.deleted', "Gedung {$building->name} dihapus.", $building);
        $building->delete();

        return redirect()->route('admin.buildings.index')->with('status', 'Gedung dihapus.');
    }

    /** @return array{name: string, location: ?string} */
    private function validated(Request $request, ?Building $building): array
    {
        $request->merge([
            'name' => trim((string) preg_replace('/\s+/u', ' ', (string) $request->input('name'))),
            'location' => trim((string) preg_replace('/\s+/u', ' ', (string) $request->input('location'))) ?: null,
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:100', function (string $attr, mixed $value, Closure $fail) use ($building) {
                $taken = Building::whereRaw('LOWER(name) = ?', [mb_strtolower((string) $value)])
                    ->when($building, fn ($q) => $q->where('id', '!=', $building->id))->exists();
                if ($taken) {
                    $fail('Gedung dengan nama itu sudah ada.');
                }
            }],
            'location' => ['nullable', 'string', 'max:150'],
        ], ['name.required' => 'Nama gedung wajib diisi.', 'name.max' => 'Nama gedung maksimal 100 karakter.', 'location.max' => 'Lokasi maksimal 150 karakter.']);
    }
}
