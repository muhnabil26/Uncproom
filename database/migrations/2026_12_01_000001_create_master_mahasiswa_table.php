<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('master_mahasiswa')) {
            return;
        }

        Schema::create('master_mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->string('nim', 20)->unique();
            $table->string('nama')->nullable();
            $table->string('program_studi')->nullable();
            $table->string('status_mahasiswa', 32)->default('belum_diverifikasi')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_mahasiswa');
    }
};
