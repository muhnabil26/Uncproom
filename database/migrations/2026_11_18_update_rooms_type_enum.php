<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rooms')) {
            return;
        }

        $driver = config('database.default');

        // Ambil semua data rooms sebelum mengubah struktur
        $rows = DB::table('rooms')->get()->toArray();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            // MySQL: disable FK checks temporarily
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        // Drop rooms (SQLite auto-enables this when foreign_keys pragma is on by default in newer versions)
        Schema::dropIfExists('rooms');

        // Create rooms with updated enum type ('kelas' -> 'ruangan')
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained()->restrictOnDelete();
            $table->string('code');
            $table->string('name');
            $table->enum('type', ['ruangan', 'laboratorium'])->default('ruangan');
            $table->unsignedInteger('capacity')->default(30);
            $table->integer('floor')->default(1);
            $table->text('description')->nullable();
            $table->string('photo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['building_id', 'code']);
        });

        // Re-insert room data with type mapping
        foreach ($rows as $row) {
            $data = (array) $row;
            unset($data['id']); // id will be auto-generated
            if (isset($data['type']) && $data['type'] === 'kelas') {
                $data['type'] = 'ruangan';
            }
            if (!isset($data['building_id']) || empty($data['building_id'])) {
                $data['building_id'] = 1;
            }
            DB::table('rooms')->insert($data);
        }

        if ($driver === 'mysql' || $driver === 'mariadb') {
            // Restore FK checks
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('rooms')) {
            return;
        }

        $driver = config('database.default');

        // Backup current data
        $rows = DB::table('rooms')->get()->toArray();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        Schema::dropIfExists('rooms');

        // Recreate with OLD enum
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained()->restrictOnDelete();
            $table->string('code');
            $table->string('name');
            $table->enum('type', ['kelas', 'laboratorium'])->default('kelas');
            $table->unsignedInteger('capacity')->default(30);
            $table->integer('floor')->default(1);
            $table->text('description')->nullable();
            $table->string('photo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['building_id', 'code']);
        });

        // Restore data with old type mapping
        foreach ($rows as $row) {
            $data = (array) $row;
            unset($data['id']);
            if (isset($data['type']) && $data['type'] === 'ruangan') {
                $data['type'] = 'kelas';
            }
            if (!isset($data['building_id']) || empty($data['building_id'])) {
                $data['building_id'] = 1;
            }
            DB::table('rooms')->insert($data);
        }

        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
};
