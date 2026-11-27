<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Admin', 'slug' => 'admin', 'description' => 'Pengelola sistem, gedung, ruangan, lab, dan persetujuan reservasi'],
            ['name' => 'Dosen', 'slug' => 'dosen', 'description' => 'Akademik pemberi kuliah, dapat mengajukan reservasi'],
            ['name' => 'Mahasiswa', 'slug' => 'mahasiswa', 'description' => 'Peserta didik, dapat mengajukan reservasi'],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
