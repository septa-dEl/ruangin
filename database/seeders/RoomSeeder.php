<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Facility;
use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /** Nama ruangan mengikuti jadwal kuliah; kapasitas dan fasilitas mengikuti mockup (data contoh, perlu dicek ke sarpras). */
    private const ROOMS = [
        ['F-207', 'kelas', 40, ['Smart TV', 'AC']],
        ['F-208', 'kelas', 50, ['Smart TV', 'AC']],
        ['F-209', 'kelas', 20, ['Smart TV', 'AC']],
        ['F-210', 'kelas', 40, ['AC', 'Whiteboard']],
        ['F-211', 'kelas', 40, ['AC', 'Whiteboard']],
        ['Lab. RPL', 'lab', 30, ['Smart TV', 'AC', 'PC']],
        ['Lab. Pusat', 'lab', 30, ['Smart TV', 'AC', 'PC']],
        ['Lab. Jaringan', 'lab', 30, ['PC', 'AC', 'Smart TV']],
        ['Lab. Multimedia', 'lab', 30, ['AC', 'PC', 'Smart TV']],
    ];

    public function run(): void
    {
        $building = Building::firstOrCreate(
            ['name' => 'Gedung F'],
            ['location' => 'Fakultas Teknik dan Ilmu Komputer'],
        );

        foreach (['Smart TV', 'AC', 'PC', 'Whiteboard'] as $name) {
            Facility::firstOrCreate(['name' => $name]);
        }

        foreach (self::ROOMS as [$name, $type, $capacity, $facilities]) {
            $room = Room::updateOrCreate(
                ['building_id' => $building->id, 'name' => $name],
                ['type' => $type, 'capacity' => $capacity, 'is_active' => true],
            );
            $room->facilities()->sync(Facility::whereIn('name', $facilities)->pluck('id'));
        }
    }
}
