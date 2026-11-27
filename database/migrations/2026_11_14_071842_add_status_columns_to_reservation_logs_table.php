<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reservation_logs', function (Blueprint $table) {
            $table->string('status_before')->nullable()->after('action');
            $table->string('status_after')->nullable()->after('status_before');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservation_logs', function (Blueprint $table) {
            $table->dropColumn(['status_before', 'status_after']);
        });
    }
};
