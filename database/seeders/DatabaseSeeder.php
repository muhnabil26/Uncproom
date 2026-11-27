<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(UserSeeder::class);
        $this->call(FacilitySeeder::class);
        $this->call(HolidaySeeder::class);
        // RoomSeeder is safe in testing — skips when APP_ENV=testing.
        $this->call(RoomSeeder::class);
    }
}
