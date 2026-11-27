<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class MaintenanceDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            MaintenanceCategorySeeder::class,
        ]);
    }
}
