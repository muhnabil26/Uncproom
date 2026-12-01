<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;

abstract class TestCase extends BaseTestCase
{
    /**
     * Create a verified mahasiswa account ready to log in.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function createApprovedStudent(array $overrides = []): User
    {
        return User::factory()->mahasiswa(array_merge([
            'password' => Hash::make('studentpass123'),
            'must_change_password' => false,
        ], $overrides))->create();
    }
}
