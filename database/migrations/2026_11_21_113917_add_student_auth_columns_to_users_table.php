<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_verified')->nullable()->after('is_active');
            $table->boolean('has_password')->default(false)->after('is_verified');
            $table->boolean('must_change_password')->default(false)->after('has_password');
            $table->unsignedTinyInteger('failed_login_attempts')->default(0)->after('must_change_password');
            $table->text('rejection_reason')->nullable()->after('failed_login_attempts');
            $table->timestamp('verified_at')->nullable()->after('rejection_reason');
            $table->unsignedInteger('approved_by')->nullable()->after('verified_at');
        });

        // Reset auth columns to defaults for existing mahasiswa accounts (soft reset after column add)
        // Uses dynamic lookup so it remains safe if role IDs ever change again.
        $mahasiswaRoleId = DB::table('roles')
            ->where('slug', 'mahasiswa')
            ->value('id');

        if ($mahasiswaRoleId !== null) {
            DB::table('users')
                ->where('role_id', $mahasiswaRoleId)
                ->update([
                    'is_verified' => null,
                    'has_password' => false,
                    'must_change_password' => false,
                    'failed_login_attempts' => 0,
                    'rejection_reason' => null,
                    'verified_at' => null,
                    'approved_by' => null,
                ]);

            // Auto-verify mahasiswa lama yang sudah punya email (sudah pernah akses sistem sebelumnya)
            DB::table('users')
                ->where('role_id', $mahasiswaRoleId)
                ->whereNotNull('email')
                ->update([
                    'is_verified' => true,
                    'has_password' => true,
                    'must_change_password' => true,
                    'verified_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'is_verified',
                'has_password',
                'must_change_password',
                'failed_login_attempts',
                'rejection_reason',
                'verified_at',
                'approved_by',
            ]);
        });
    }
};
