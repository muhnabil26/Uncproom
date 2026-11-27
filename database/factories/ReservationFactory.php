<?php

namespace Database\Factories;

use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReservationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'room_id' => Room::factory(),
            'reservation_date' => fake()->dateTimeBetween('next monday', '+3 months')->format('Y-m-d'),
            'start_time' => fake()->time('H:i'),
            'end_time' => fake()->time('H:i'),
            'purpose' => fake()->sentence(),
            'participant_count' => fake()->numberBetween(5, 50),
            'status' => fake()->randomElement(['pending', 'approved']),
            'rejection_reason' => null,
            'expire_at' => null,
        ];
    }
}
