<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            // Hapus primary key lama (email, token).
            $table->dropPrimary();
        });

        // Bersihkan baris duplikat kosong sebelum menambah constraint baru.
        DB::statement("DELETE FROM password_reset_tokens WHERE nim IS NULL OR nim = ''");

        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->string('nim', 20)->nullable()->change();
            $table->primary(['email', 'token']);
            $table->index('nim');
        });
    }

    public function down(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->dropPrimary(['email', 'token']);
            $table->dropIndex(['nim']);
            $table->primary('email');
        });
    }
};
