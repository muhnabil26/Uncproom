<?php

namespace Database\Factories;

use App\Models\Building;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'building_id' => Building::factory(),
            'code' => fake()->unique()->bothify('R###'),
            'name' => fake()->word().' Room',
            'type' => fake()->randomElement(['ruangan', 'laboratorium']),
            'capacity' => fake()->numberBetween(20, 100),
            'floor' => fake()->numberBetween(1, 5),
            'description' => fake()->optional()->sentence(),
            'photo' => null,
            'is_active' => true,
        ];
    }
}
