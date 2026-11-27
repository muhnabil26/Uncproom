<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Reduce 5 roles → 3 roles.
     * - Rename Super Admin (id=1) → Admin (slug: admin)
     * - Move users from Admin Kampus (id=2) and Petugas Lab (id=3) to Admin (id=1)
     * - Delete roles id=2 and id=3
     * - Update existing staff emails to demo addresses
     */
    public function up(): void
    {
        // 1. Update role name and slug for id=1 (Super Admin → Admin)
        DB::table('roles')->where('id', 1)->update([
            'name' => 'Admin',
            'slug' => 'admin',
            'description' => 'Pengelola sistem, gedung, ruangan, lab, dan persetujuan reservasi',
        ]);

        // 2. Reassign users from deleted roles to Admin (id=1)
        // Users with role_id=2 (Admin Kampus) and role_id=3 (Petugas Lab)
        DB::table('users')->whereIn('role_id', [2, 3])->update(['role_id' => 1]);

        // 3. Update demo emails on existing admin accounts
        // ID 1 → primary admin email
        DB::table('users')->where('id', 1)->update([
            'email' => 'adminuncp@gmail.com',
            'name' => 'Admin UNCP',
        ]);

        // ID 4 → primary dosen email
        DB::table('users')->where('id', 4)->update([
            'email' => 'dosenuncp@gmail.com',
            'name' => 'Dosen UNCP',
        ]);

        // 4. Delete obsolete roles (id=2 Admin Kampus, id=3 Petugas Lab)
        DB::table('roles')->whereIn('id', [2, 3])->delete();

        // 5. Clean up stale pivot records referencing deleted roles
        // (lab_assignments doesn't reference role_id, so safe)
    }

    public function down(): void
    {
        // Restore old roles
        DB::table('roles')->insert([...[
            ['id' => 2, 'name' => 'Admin Kampus', 'slug' => 'admin-kampus',
             'description' => 'Mengelola operasional kampus dan persetujuan reservasi',
             'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'Petugas Laboratorium', 'slug' => 'petugas-lab',
             'description' => 'Mengelola laboratorium dan persetujuan reservasi lab',
             'created_at' => now(), 'updated_at' => now()],
        ]]);

        // Restore user emails and names
        DB::table('users')->where('id', 1)->update([
            'email' => 'admin@uncok.ac.id',
            'name' => 'Super Admin',
        ]);
        DB::table('users')->where('id', 4)->update([
            'email' => 'ahmad.fauzi@uncok.ac.id',
            'name' => 'Dr. Ahmad Fauzi',
        ]);
    }
};
