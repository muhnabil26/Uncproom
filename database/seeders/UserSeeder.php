<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Demo credentials (READ THIS FIRST):
     *   Admin login (email):        adminuncp@gmail.com  / password
     *   Dosen login (email):        dosenuncp@gmail.com  / password
     *
     * Mahasiswa accounts are not seeded. Students must register themselves
     * through /auth/register.
     */
    public function run(): void
    {
        $adminRole = Role::where('slug', 'admin')->first()?->id ?? 1;
        $dosenRole = Role::where('slug', 'dosen')->first()?->id ?? 2;

        $users = [
            ['name' => 'Admin UNCP', 'email' => 'adminuncp@gmail.com', 'password' => Hash::make('password'), 'role_id' => $adminRole, 'phone' => '081234567890', 'is_active' => true],
            ['name' => 'Admin Kampus', 'email' => 'adminkampus@uncok.ac.id', 'password' => Hash::make('password'), 'role_id' => $adminRole, 'phone' => '081234567891', 'is_active' => true],
            ['name' => 'Petugas Lab', 'email' => 'petugaslab@uncok.ac.id', 'password' => Hash::make('password'), 'role_id' => $adminRole, 'phone' => '081234567892', 'is_active' => true],
            ['name' => 'Dosen UNCP', 'email' => 'dosenuncp@gmail.com', 'password' => Hash::make('password'), 'role_id' => $dosenRole, 'identity_number' => 'NIDN001', 'phone' => '081234567893', 'is_active' => true],
        ];

        foreach ($users as $user) {
            $findKey = $user['email'] !== null ? ['email' => $user['email']] : ['nim' => $user['nim']];

            // Never overwrite existing accounts, especially their passwords, when
            // the seeder is run again against an already populated database.
            User::firstOrCreate($findKey, $user);
        }
    }
}
