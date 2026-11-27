<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('from_status', [
                'pending_verification',
                'verified',
                'being_inspected',
                'awaiting_repair',
                'being_repaired',
                'completed',
                'rejected',
            ]);
            $table->enum('to_status', [
                'pending_verification',
                'verified',
                'being_inspected',
                'awaiting_repair',
                'being_repaired',
                'completed',
                'rejected',
            ]);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index('maintenance_report_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_status_histories');
    }
};
