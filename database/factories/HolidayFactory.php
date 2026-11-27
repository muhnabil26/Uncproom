<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class HolidayFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => fake()->dateTimeBetween('2025-01-01', '2025-12-31')->format('Y-m-d'),
            'name' => fake()->randomElement([
                'Hari Raya Idul Fitri',
                'Hari Raya Idul Adha',
                'Tahun Baru',
                'Natal',
                'Isra Mikraj',
                'Wafat Yesus Kristus',
            ]),
            'description' => fake()->optional()->sentence(),
        ];
    }
}
