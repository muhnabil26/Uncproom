<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hapus primary key lama (email).
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->dropPrimary();
        });

        // Hapus baris duplikat dengan nim/email kosong.
        DB::statement("DELETE FROM password_reset_tokens WHERE nim IS NULL OR nim = ''");

        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->string('nim', 20)->nullable()->change();
            // PK composite (email, token).
            $table->primary(['email', 'token']);
        });
    }

    public function down(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->dropPrimary(['email', 'token']);
            $table->primary('email');
        });
    }
};
