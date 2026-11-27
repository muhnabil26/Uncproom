<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role_id' => Role::inRandomOrder()->first()?->id ?? 3,
            'phone' => fake()->phoneNumber(),
            'is_active' => true,
            'remember_token' => Str::random(10),
            // Student authentication defaults — factory produces ready-to-use accounts
            'is_verified' => true,
            'has_password' => true,
            'must_change_password' => false,
        ];
    }

    /** Mahasiswa factory — auto-approved, ready to log in */
    public function mahasiswa(array $extra = []): static
    {
        return $this->state(fn (array $attributes) => array_merge([
            'role_id'       => Role::where('slug', 'mahasiswa')->first()?->id ?? 3,
            'nim'           => fake()->unique()->numerify('##########'),
            'fakultas'      => ['Matematika', 'Bahasa Indonesia', 'Informatika'][fake()->numberBetween(0, 2)],
            'program_studi' => null,
            'email'         => null,
        ], $extra));
    }

    /** Mahasiswa factory — Informatika with chosen program of study */
    public function informatika(string $program = 'Sistem Informasi Geografis'): static
    {
        return $this->state(fn (array $attributes) => array_merge([
            'role_id'       => Role::where('slug', 'mahasiswa')->first()?->id ?? 3,
            'nim'           => fake()->unique()->numerify('##########'),
            'fakultas'      => 'Informatika',
            'program_studi' => $program,
            'email'         => null,
        ], $attributes));
    }

    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role_id' => Role::where('slug', 'admin')->first()?->id ?? 1,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_verified' => null,
            'has_password' => false,
            'must_change_password' => false,
        ]);
    }
}
