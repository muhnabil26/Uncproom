<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class FacilityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->word().' Facility',
            'category' => fake()->optional()->randomElement(['IT', 'Audio Visual', 'Furnitur', 'Laboratorium']),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
