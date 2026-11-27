<?php

namespace Database\Seeders;

use App\Models\Facility;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $facilities = [
            ['name' => 'AC Split 2 PK', 'category' => 'Klimatisasi', 'description' => 'Pendingin ruangan'],
            ['name' => 'Whiteboard', 'category' => 'Furnitur', 'description' => 'Papan tulis putih'],
            ['name' => 'Komputer Desktop', 'category' => 'IT', 'description' => 'PC untuk praktikum'],
            ['name' => 'Printer', 'category' => 'IT', 'description' => 'Printer multifungsi'],
            ['name' => 'Lab Mikroskop', 'category' => 'Laboratorium', 'description' => 'Mikroskop binokuler'],
            ['name' => 'Meja Praktikum', 'category' => 'Furnitur', 'description' => 'Meja laboratorium'],
            ['name' => 'Kursi Ergonomis', 'category' => 'Furnitur', 'description' => 'Kursi kantor ergonomis'],
        ];

        foreach ($facilities as $f) {
            Facility::firstOrCreate(['name' => $f['name']], $f);
        }
    }
}
