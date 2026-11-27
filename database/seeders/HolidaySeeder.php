<?php

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;

class HolidaySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Sumber: SKB 3 Menteri tentang Libur Nasional dan Cuti Bersama Tahun 2025.
     * — Liburnasional.kemnaker.go.id / dkikemenag.go.id
     * — Kalender Keagamaan Kementerian Agama RI 2025
     */
    public function run(): void
    {
        $holidays = [
            // Januari
            ['date' => '2025-01-01', 'name' => 'Tahun Baru Masehi'],
            ['date' => '2025-01-29', 'name' => 'Imlek 2576 Kerisak'],

            // Maret – April (Eid al-Fitr & hari Kristiani & Hindu)
            ['date' => '2025-03-28', 'name' => 'Cuti Bersama Hari Raya Nyepi'],
            ['date' => '2025-03-29', 'name' => 'Hari Suci Nyepi Tahun Baru Saka 1947'],
            ['date' => '2025-03-30', 'name' => 'Hari Raya Idul Fitri 1446 H'],
            ['date' => '2025-03-31', 'name' => 'Hari Raya Idul Fitri 1446 H (Libur Pengganti)'],
            ['date' => '2025-04-18', 'name' => 'Wafat Yesus Kristus'],
            ['date' => '2025-04-20', 'name' => 'Paskah / Kebangkitan Yesus Kristus'],

            // Mei
            ['date' => '2025-05-01', 'name' => 'Hari Buruh Internasional'],
            ['date' => '2025-05-12', 'name' => 'Hari Raya Waisak 2569'],
            ['date' => '2025-05-29', 'name' => 'Kenaikan Isa Almasih'],

            // Juni
            ['date' => '2025-06-03', 'name' => 'Hari Raya Idul Adha 1446 H'],

            // Juli
            ['date' => '2025-07-01', 'name' => 'Tahun Baru Islam 1447 H'],
            ['date' => '2025-07-06', 'name' => 'Isra Miraj Nabi Muhammad SAW'],
            ['date' => '2025-07-07', 'name' => 'Maulid Nabi Muhammad SAW'],

            // Agustus
            ['date' => '2025-08-17', 'name' => 'Hari Raya Idul Adha 1446 H (Libur Pengganti)'],
            ['date' => '2025-08-29', 'name' => 'Cuti Bersama Hari Raya Idul Adha 1446 H'],

            // Desember
            ['date' => '2025-12-25', 'name' => 'Hari Raya Natal'],
        ];

        foreach ($holidays as $holiday) {
            Holiday::updateOrCreate(
                ['date' => $holiday['date']],
                ['name' => $holiday['name']]
            );
        }
    }
}
