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
            $table->string('program_studi', 100)->nullable()->after('fakultas');
        });

        // Migrate existing Informatika + konsentrasi records into program_studi
        $students = DB::table('users')
            ->whereNotNull('konsentrasi')
            ->get();

        foreach ($students as $user) {
            $prog = trim($user->fakultas ?? '') . ' - ' . trim($user->konsentrasi ?? '');
            if (!empty(trim($prog))) {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['program_studi' => $prog]);
            }
        }

        // Explicitly set known student programs (seed data)
        DB::table('users')
            ->where('nim', '2024000001')
            ->update(['program_studi' => 'Informatika - Web']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('program_studi');
        });
    }
};
