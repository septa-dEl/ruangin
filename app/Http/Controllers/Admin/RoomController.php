<?php

namespace App\Http\Controllers\Admin;

use App\Support\Audit;
use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** F-02 dan F-03: CRUD ruangan beserta fasilitasnya. */
class RoomController extends Controller
{
    public function index(): View
    {
        return view('admin.rooms.index', [
            'rooms' => Room::with(['building', 'facilities'])->orderBy('name')->get(),
            'buildings' => Building::orderBy('name')->get(),
            'facilities' => Facility::orderBy('name')->get(),
            'types' => Room::TYPES,
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('admin.rooms.index', ['tambah' => 1]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = Room::create($this->withPhoto($request, $this->validated($request)));
        $room->facilities()->sync($request->input('facilities', []));
        Audit::log('room.created', "Ruangan {$room->name} ditambahkan.", $room);

        return redirect()->route('admin.rooms.index')->with('status', 'Ruangan ditambahkan.');
    }

    public function edit(Room $room): RedirectResponse
    {
        return redirect()->route('admin.rooms.index', ['ubah' => $room->id]);
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $room->update($this->withPhoto($request, $this->validated($request, $room), $room));
        $room->facilities()->sync($request->input('facilities', []));
        Audit::log('room.updated', "Ruangan {$room->name} diperbarui" . ($room->is_active ? '' : ' (nonaktif)') . '.', $room);

        return redirect()->route('admin.rooms.index')->with('status', 'Ruangan diperbarui.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        if ($room->bookings()->exists() || $room->schedules()->exists()) {
            return back()->withErrors(['room' => 'Ruangan sudah dipakai di jadwal atau pemesanan; nonaktifkan saja.']);
        }

        if ($room->photo_path) {
            Storage::disk('public')->delete($room->photo_path);
        }
        Audit::log('room.deleted', "Ruangan {$room->name} dihapus.", $room);
        $room->delete();

        return redirect()->route('admin.rooms.index')->with('status', 'Ruangan dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Room $room = null): array
    {
        $request->merge(['name' => trim((string) preg_replace('/\s+/u', ' ', (string) $request->input('name')))]);

        return $request->validate([
            'building_id' => ['required', 'exists:buildings,id'],
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('rooms')->where('building_id', $request->input('building_id'))->ignore($room?->id),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'type' => ['required', Rule::in(Room::TYPES)],
            'is_active' => ['boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'facilities' => ['array'],
            'facilities.*' => ['exists:facilities,id'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }

    /**
     * Foto bersifat opsional: tanpa foto, kartu ruangan memakai tekstur.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withPhoto(Request $request, array $data, ?Room $room = null): array
    {
        unset($data['photo'], $data['remove_photo']);

        if ($request->hasFile('photo')) {
            if ($room?->photo_path) {
                Storage::disk('public')->delete($room->photo_path);
            }
            $data['photo_path'] = $request->file('photo')->store('rooms', 'public');
        } elseif ($room && $request->boolean('remove_photo')) {
            if ($room->photo_path) {
                Storage::disk('public')->delete($room->photo_path);
            }
            $data['photo_path'] = null;
        }

        return $data;
    }
}
