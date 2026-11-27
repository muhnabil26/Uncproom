<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class BuildingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('GED###'),
            'name' => fake()->word().' Building',
            'location' => fake()->optional()->city(),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
