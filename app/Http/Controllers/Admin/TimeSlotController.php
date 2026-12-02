<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\TimeSlot;
use App\Support\Audit;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CRUD sesi (jam kuliah). Sesi yang sudah dipakai jadwal atau pemesanan hanya boleh diubah labelnya:
 * kode dan jamnya mengikat data lama, dan mengubah jam bisa membuat rentang jadwal terbalik.
 */
class TimeSlotController extends Controller
{
    public function index(): View
    {
        $slots = TimeSlot::orderBy('start_time')->orderBy('code')->get();

        return view('admin.slots.index', ['slots' => $slots, 'usedIds' => $this->usedIds()]);
    }

    public function create(): View
    {
        return view('admin.slots.form', ['slot' => new TimeSlot(), 'used' => false]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->validated($request, null, false);
        $slot = TimeSlot::create($d);
        Audit::log('slot.created', "Sesi {$slot->code} ({$slot->label}) ditambahkan.", $slot);

        return redirect()->route('admin.slots.index')->with('status', 'Sesi ditambahkan.');
    }

    public function edit(TimeSlot $slot): View
    {
        return view('admin.slots.form', ['slot' => $slot, 'used' => $this->isUsed($slot)]);
    }

    public function update(Request $request, TimeSlot $slot): RedirectResponse
    {
        $used = $this->isUsed($slot);
        $slot->update($this->validated($request, $slot, $used));
        Audit::log('slot.updated', "Sesi {$slot->code} diperbarui" . ($used ? ' (hanya label, sesi sudah dipakai)' : '') . '.', $slot);

        return redirect()->route('admin.slots.index')->with('status', 'Sesi diperbarui.');
    }

    public function destroy(TimeSlot $slot): RedirectResponse
    {
        if ($this->isUsed($slot)) {
            return back()->withErrors(['slot' => "Sesi {$slot->code} sudah dipakai jadwal atau pemesanan, jadi tidak bisa dihapus."]);
        }
        Audit::log('slot.deleted', "Sesi {$slot->code} dihapus.", $slot);
        $slot->delete();

        return redirect()->route('admin.slots.index')->with('status', 'Sesi dihapus.');
    }

    private function isUsed(TimeSlot $slot): bool
    {
        return Schedule::where('start_slot_id', $slot->id)->orWhere('end_slot_id', $slot->id)->exists()
            || Booking::where('start_slot_id', $slot->id)->orWhere('end_slot_id', $slot->id)->exists();
    }

    /** @return array<int, true> id sesi yang dipakai, untuk daftar. */
    private function usedIds(): array
    {
        $ids = collect([
            Schedule::pluck('start_slot_id'), Schedule::pluck('end_slot_id'),
            Booking::pluck('start_slot_id'), Booking::pluck('end_slot_id'),
        ])->flatten()->unique();

        return $ids->mapWithKeys(fn ($id) => [(int) $id => true])->all();
    }

    /** @return array<string, string> */
    private function validated(Request $request, ?TimeSlot $slot, bool $labelOnly): array
    {
        $request->merge([
            'code' => trim((string) $request->input('code')),
            'label' => trim((string) preg_replace('/\s+/u', ' ', (string) $request->input('label'))),
        ]);
        $messages = [
            'label.required' => 'Label sesi wajib diisi.', 'code.required' => 'Kode sesi wajib diisi.',
            'code.regex' => 'Kode sesi hanya huruf dan angka, maksimal 5 karakter.',
            'start_time.date_format' => 'Jam mulai harus berformat JJ:MM.', 'end_time.date_format' => 'Jam selesai harus berformat JJ:MM.',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ];

        if ($labelOnly) {
            return $request->validate(['label' => ['required', 'string', 'max:50']], $messages);
        }

        $d = $request->validate([
            'code' => ['required', 'regex:/^[A-Za-z0-9]{1,5}$/', function (string $attr, mixed $value, Closure $fail) use ($slot) {
                $taken = TimeSlot::whereRaw('LOWER(code) = ?', [mb_strtolower((string) $value)])
                    ->when($slot, fn ($q) => $q->where('id', '!=', $slot->id))->exists();
                if ($taken) {
                    $fail('Kode sesi itu sudah dipakai.');
                }
            }],
            'label' => ['required', 'string', 'max:50'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ], $messages);

        return ['code' => $d['code'], 'label' => $d['label'], 'start_time' => $d['start_time'] . ':00', 'end_time' => $d['end_time'] . ':00'];
    }
}
