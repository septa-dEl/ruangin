<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Catatan: butuh tabel time_slots terisi (jalankan TimeSlotSeeder lebih dulu di tes).
 *
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $slotId = TimeSlot::query()->orderBy('start_time')->value('id');

        return [
            'user_id' => User::factory(),
            'room_id' => Room::factory(),
            'start_slot_id' => $slotId,
            'end_slot_id' => $slotId,
            'title' => fake()->sentence(3),
            'purpose' => fake()->sentence(),
            'purpose_type' => 'kuliah_pengganti',
            'permit_document' => null,
            'date' => now()->addDays(7)->toDateString(),
            'participants' => 20,
            'status' => Booking::STATUS_PENDING,
            'reject_reason' => null,
            'ai_suggestion' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => Booking::STATUS_APPROVED]);
    }
}
