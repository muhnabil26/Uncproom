<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

class ScheduleFactory extends Factory
{
    public function definition(): array
    {
        $days = ['senin', 'selasa', 'rabu', 'kamis', 'jumat'];
        $semesters = ['ganjil 2024/2025', 'genap 2024/2025', 'ganjil 2025/2026'];
        $years = ['2024/2025', '2025/2026'];

        return [
            'room_id' => Room::factory(),
            'subject_name' => fake()->words(3, true),
            'lecturer_name' => fake()->name(),
            'day' => fake()->randomElement($days),
            'start_time' => fake()->time('H:i'),
            'end_time' => fake()->time('H:i'),
            'effective_start_date' => fake()->dateTimeBetween('-1 month', '+6 months')->format('Y-m-d'),
            'effective_end_date' => fake()->dateTimeBetween('+6 months', '+12 months')->format('Y-m-d'),
            'semester' => fake()->randomElement($semesters),
            'academic_year' => fake()->randomElement($years),
            'is_active' => true,
        ];
    }
}
