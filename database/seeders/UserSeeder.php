<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('slug', 'admin')->first()?->id ?? 1;
        $dosenRole = Role::where('slug', 'dosen')->first()?->id ?? 2;
        $mahasiswaRole = Role::where('slug', 'mahasiswa')->first()?->id ?? 3;

        $users = [
            ['name' => 'Admin UNCP', 'email' => 'adminuncp@gmail.com', 'password' => Hash::make('password'), 'role_id' => $adminRole, 'phone' => '081234567890', 'is_active' => true],
            ['name' => 'Admin Kampus', 'email' => 'adminkampus@uncok.ac.id', 'password' => Hash::make('password'), 'role_id' => $adminRole, 'phone' => '081234567891', 'is_active' => true],
            ['name' => 'Petugas Lab', 'email' => 'petugaslab@uncok.ac.id', 'password' => Hash::make('password'), 'role_id' => $adminRole, 'phone' => '081234567892', 'is_active' => true],
            ['name' => 'Dosen UNCP', 'email' => 'dosenuncp@gmail.com', 'password' => Hash::make('password'), 'role_id' => $dosenRole, 'identity_number' => 'NIDN001', 'phone' => '081234567893', 'is_active' => true],
            // Approved student — can log in with known temp password "temp1234abcd"
            [
                'name' => 'Siti Nurhaliza',
                'email' => 'siti.nur@uncok.ac.id',
                'password' => Hash::make('temp1234abcd'),
                'role_id' => $mahasiswaRole,
                'nim' => '2024000001',
                'fakultas' => 'Informatika',
                'konsentrasi' => 'Web',
                'phone' => '081234567894',
                'is_active' => true,
                'is_verified' => true,
                'has_password' => true,
                'must_change_password' => true,
                'failed_login_attempts' => 0,
                'verified_at' => now(),
                'approved_by' => $adminRole,
            ],
            // Demo mahasiswa PENDING — requires admin approval + no password yet
            [
                'name' => 'Ahmad Rizky Pratama',
                'email' => null,
                'password' => '',
                'role_id' => $mahasiswaRole,
                'nim' => '2404411270',
                'fakultas' => 'Informatika',
                'konsentrasi' => '',
                'phone' => null,
                'is_active' => true,
                'is_verified' => null,
                'has_password' => false,
                'must_change_password' => false,
                'failed_login_attempts' => 0,
            ],
            [
                'name' => 'Putri Amelia Sari',
                'email' => null,
                'password' => '',
                'role_id' => $mahasiswaRole,
                'nim' => '2404411271',
                'fakultas' => 'Matematika',
                'konsentrasi' => null,
                'phone' => null,
                'is_active' => true,
                'is_verified' => null,
                'has_password' => false,
                'must_change_password' => false,
                'failed_login_attempts' => 0,
            ],
            [
                'name' => 'Budi Santoso',
                'email' => null,
                'password' => '',
                'role_id' => $mahasiswaRole,
                'nim' => '2404411272',
                'fakultas' => 'Bahasa Indonesia',
                'konsentrasi' => null,
                'phone' => null,
                'is_active' => true,
                'is_verified' => null,
                'has_password' => false,
                'must_change_password' => false,
                'failed_login_attempts' => 0,
            ],
        ];

        foreach ($users as $user) {
            $findKey = $user['email'] !== null ? ['email' => $user['email']] : ['nim' => $user['nim']];
            User::updateOrCreate($findKey, $user);
        }
    }
}
