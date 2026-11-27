<?php

namespace Database\Seeders;

use App\Models\MaintenanceCategory;
use Illuminate\Database\Seeder;

class MaintenanceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Pendingin Ruangan (AC)', 'slug' => 'pendingin-ruangan-ac', 'description' => 'Kerusakan pada unit AC, remote, atau sistem pendingin ruangan lainnya.'],
            ['name' => 'Proyektor', 'slug' => 'proyektor', 'description' => 'Kerusakan proyektor, lampu proyektor, atau aksesori terkait.'],
            ['name' => 'Lampu dan Listrik', 'slug' => 'lampu-dan-listrik', 'description' => 'Lampu mati, stop kontak rusak, atau masalah kelistrikan ruangan.'],
            ['name' => 'Meja dan Kursi', 'slug' => 'meja-dan-kursi', 'description' => 'Kerusakan meja, kursi, atau furnitur lainnya di dalam ruangan.'],
            ['name' => 'Pintu dan Jendela', 'slug' => 'pintu-dan-jendela', 'description' => 'Masalah pada pintu, jendela, kunci, atau kaca.'],
            ['name' => 'Komputer dan Perangkat Lab', 'slug' => 'komputer-dan-perangkat-lab', 'description' => 'Rusak atau bermasalahnya komputer, printer, atau perangkat lab lainnya.'],
            ['name' => 'Jaringan Internet', 'slug' => 'jaringan-internet', 'description' => 'Masalah koneksi internet, WiFi, atau port jaringan.'],
            ['name' => 'Kebersihan Ruangan', 'slug' => 'kebersihan-ruangan', 'description' => 'Permasalahan kebersihan dan kerapian ruangan.'],
            ['name' => 'Fasilitas Lainnya', 'slug' => 'fasilitas-lainnya', 'description' => 'Kerusakan fasilitas lain yang tidak termasuk kategori di atas.'],
        ];

        foreach ($categories as $category) {
            MaintenanceCategory::firstOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
