<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Facility;
use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * Kapasitas seragam 45 orang untuk seluruh ruangan.
     */
    public const CAPACITY = 45;

    public function run(): void
    {
        // Skip seeding rooms in test environment — tests use factories instead.
        if (app()->environment('testing')) {
            return;
        }

        $building = Building::firstOrCreate(
            ['code' => 'GED-01'],
            [
                'name' => 'Gedung Perkuliahan',
                'location' => null,
                'description' => 'Gedung utama perkuliahan dan laboratorium.',
                'is_active' => true,
            ]
        );

        // Daftar 28 ruangan: kode unik per kategori
        $rooms = [
            // Kelas A — 2 ruangan
            ['code' => 'A-01', 'name' => 'Kelas A-01',         'type' => 'ruangan'],
            ['code' => 'A-02', 'name' => 'Kelas A-02',         'type' => 'ruangan'],

            // Kelas B — 12 ruangan
            ['code' => 'B-01', 'name' => 'Kelas B-01',         'type' => 'ruangan'],
            ['code' => 'B-02', 'name' => 'Kelas B-02',         'type' => 'ruangan'],
            ['code' => 'B-03', 'name' => 'Kelas B-03',         'type' => 'ruangan'],
            ['code' => 'B-04', 'name' => 'Kelas B-04',         'type' => 'ruangan'],
            ['code' => 'B-05', 'name' => 'Kelas B-05',         'type' => 'ruangan'],
            ['code' => 'B-06', 'name' => 'Kelas B-06',         'type' => 'ruangan'],
            ['code' => 'B-07', 'name' => 'Kelas B-07',         'type' => 'ruangan'],
            ['code' => 'B-08', 'name' => 'Kelas B-08',         'type' => 'ruangan'],
            ['code' => 'B-09', 'name' => 'Kelas B-09',         'type' => 'ruangan'],
            ['code' => 'B-10', 'name' => 'Kelas B-10',         'type' => 'ruangan'],
            ['code' => 'B-11', 'name' => 'Kelas B-11',         'type' => 'ruangan'],
            ['code' => 'B-12', 'name' => 'Kelas B-12',         'type' => 'ruangan'],

            // Kelas E — 7 ruangan
            ['code' => 'E-01', 'name' => 'Kelas E-01',         'type' => 'ruangan'],
            ['code' => 'E-02', 'name' => 'Kelas E-02',         'type' => 'ruangan'],
            ['code' => 'E-03', 'name' => 'Kelas E-03',         'type' => 'ruangan'],
            ['code' => 'E-04', 'name' => 'Kelas E-04',         'type' => 'ruangan'],
            ['code' => 'E-05', 'name' => 'Kelas E-05',         'type' => 'ruangan'],
            ['code' => 'E-06', 'name' => 'Kelas E-06',         'type' => 'ruangan'],
            ['code' => 'E-07', 'name' => 'Kelas E-07',         'type' => 'ruangan'],

            // Laboratorium — 7 ruangan
            ['code' => 'LAB-01', 'name' => 'Laboratorium 01',  'type' => 'laboratorium'],
            ['code' => 'LAB-02', 'name' => 'Laboratorium 02',  'type' => 'laboratorium'],
            ['code' => 'LAB-03', 'name' => 'Laboratorium 03',  'type' => 'laboratorium'],
            ['code' => 'LAB-04', 'name' => 'Laboratorium 04',  'type' => 'laboratorium'],
            ['code' => 'LAB-05', 'name' => 'Laboratorium 05',  'type' => 'laboratorium'],
            ['code' => 'LAB-06', 'name' => 'Laboratorium 06',  'type' => 'laboratorium'],
            ['code' => 'LAB-07', 'name' => 'Laboratorium 07',  'type' => 'laboratorium'],
        ];

        foreach ($rooms as $room) {
            Room::updateOrCreate(
                ['code' => $room['code']],
                [
                    'building_id' => $building->id,
                    'name' => $room['name'],
                    'type' => $room['type'],
                    'capacity' => self::CAPACITY,
                    'floor' => 1,
                    'is_active' => true,
                ]
            );
        }

        // Pasang fasilitas default ke setiap ruangan
        $defaultFacilities = Facility::whereIn('name', [
            'AC Split 2 PK',
            'Whiteboard',
            'Komputer Desktop',
        ])->pluck('id')->toArray();

        if (! empty($defaultFacilities)) {
            Room::all()->each(function (Room $room) use ($defaultFacilities) {
                $room->facilities()->syncWithoutDetaching($defaultFacilities);
            });
        }
    }
}
