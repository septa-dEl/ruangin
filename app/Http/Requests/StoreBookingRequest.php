<?php

namespace App\Http\Requests;

use App\Support\Clock;
use App\Models\Booking;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Support\BookingRules;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) preg_replace('/\s+/u', ' ', (string) $this->input('title'))),
            'purpose' => trim((string) $this->input('purpose')),
        ]);
    }

    public function rules(): array
    {
        $horizon = (int) config('ruangin.booking_horizon_days', 180);

        return [
            // Ruangan nonaktif tidak boleh dipesan walau ID-nya dikirim langsung.
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')->where('is_active', true)],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . Clock::today($this),
                'before_or_equal:' . Clock::now($this)->addDays($horizon)->toDateString()],
            'start_slot_id' => ['required', 'exists:time_slots,id'],
            'end_slot_id' => ['required', 'exists:time_slots,id'],
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'purpose' => ['required', 'string', 'min:5', 'max:1000'],
            'purpose_type' => ['required', Rule::in(array_keys(Booking::PURPOSE_TYPES))],
            'participants' => ['required', 'integer', 'min:1', 'max:1000'],
            'permit_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.after_or_equal' => 'Tanggal pemesanan tidak boleh sebelum hari ini.',
            'date.before_or_equal' => 'Pemesanan hanya bisa dibuat maksimal ' . (int) config('ruangin.booking_horizon_days', 180) . ' hari ke depan.',
            'room_id.exists' => 'Ruangan tidak ditemukan atau sedang nonaktif.',
            'title.min' => 'Judul kegiatan minimal 3 karakter.',
            'purpose.min' => 'Keperluan minimal 5 karakter.',
            'permit_document.mimes' => 'Dokumen izin harus berformat PDF, JPG, atau PNG.',
            'permit_document.max' => 'Ukuran dokumen izin maksimal 2 MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            // F-13: dokumen izin wajib di luar hari kuliah atau untuk kegiatan non-perkuliahan.
            if (BookingRules::requiresPermit($this->input('date'), $this->input('purpose_type'))
                && ! $this->hasFile('permit_document')) {
                $v->errors()->add(
                    'permit_document',
                    'Dokumen izin wajib dilampirkan untuk pemesanan di luar hari kuliah atau untuk kegiatan di luar perkuliahan.'
                );
            }

            // Sesi yang sudah dimulai hari ini tidak bisa dipesan (zona waktu kampus, bukan zona server).
            $now = Clock::now($this);
            if ($this->input('date') === $now->toDateString()) {
                $first = TimeSlot::find($this->input('start_slot_id'));
                if ($first && substr((string) $first->start_time, 0, 5) <= $now->format('H:i')) {
                    $v->errors()->add('start_slot_id', "Sesi {$first->label} hari ini sudah dimulai. Pilih sesi berikutnya atau tanggal lain.");
                    return;
                }
            }

            $room = Room::find($this->input('room_id'));
            if ($room && (int) $this->input('participants') > $room->capacity) {
                $v->errors()->add('participants', "Jumlah peserta melebihi kapasitas ruangan ({$room->capacity} orang).");
            }

            try {
                $start = TimeSlot::findOrFail($this->input('start_slot_id'));
                $end = TimeSlot::findOrFail($this->input('end_slot_id'));
                BookingRules::rangeFromSlots(
                    ['start_time' => $start->start_time, 'end_time' => $start->end_time],
                    ['start_time' => $end->start_time, 'end_time' => $end->end_time],
                );
            } catch (InvalidArgumentException $e) {
                $v->errors()->add('end_slot_id', $e->getMessage());
            }
        });
    }
}
