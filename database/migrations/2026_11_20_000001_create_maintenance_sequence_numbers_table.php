<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates a dedicated sequence table that acts as the single source of truth
     * for generating unique maintenance report numbers. This prevents race
     * conditions that occurred when multiple requests computed the same number
     * via a SELECT COUNT + INSERT pattern.
     */
    public function up(): void
    {
        Schema::create('maintenance_sequence_numbers', function (Blueprint $table) {
            $table->id();
            $table->date('sequence_date')->unique()
                ->comment('Satu baris per tanggal kalender.');
            $table->unsignedInteger('last_number')->default(0)
                ->comment('Nomor urut terakhir yang dialokasikan untuk tanggal ini.');
            $table->timestamps();
        });

        // Backfill: seed sequence rows from existing report data.
        // Uses suffix extraction from existing MNT-YYYYMMDD-NNNN numbers so that
        // the next generated number continues from the highest existing value
        // rather than starting at 0.
        $this->backfillFromExistingData();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('maintenance_sequence_numbers');
    }

    private function backfillFromExistingData(): void
    {
        // Extract date + max suffix from each existing report_number.
        // Pattern: MNT-{YYYYMMDD}-{NNNN} — anything else is ignored safely.
        try {
            $rows = DB::select("
                SELECT
                    SUBSTRING(report_number, 5, 8) AS seq_date,
                    MAX(CAST(SUBSTRING(report_number, 14) AS UNSIGNED)) AS max_suffix
                FROM maintenance_reports
                WHERE report_number REGEXP '^MNT-[0-9]{8}-[0-9]{4}$'
                GROUP BY SUBSTRING(report_number, 5, 8)
            ");
        } catch (Throwable $e) {
            // Fallback for SQLite / engines without REGEXP.
            // Regex extraction runs in PHP instead.
            $reports = DB::table('maintenance_reports')
                ->where('report_number', 'like', 'MNT-%-%')
                ->get();

            $grouped = [];
            foreach ($reports as $r) {
                $parts = explode('-', $r->report_number);
                if (count($parts) !== 3) {
                    continue;
                }
                [$prefix, $dateStr, $suffix] = $parts;
                if (! preg_match('/^\d{8}$/', $dateStr)) {
                    continue;
                }
                $intSuffix = filter_var($suffix, FILTER_VALIDATE_INT);
                if ($intSuffix === false) {
                    continue;
                }
                if (! isset($grouped[$dateStr]) || $intSuffix > $grouped[$dateStr]) {
                    $grouped[$dateStr] = $intSuffix;
                }
            }

            $rows = array_map(fn ($date, $max) => (object) ['seq_date' => $date, 'max_suffix' => $max],
                array_keys($grouped), array_values($grouped));
        }

        foreach ($rows as $row) {
            DB::table('maintenance_sequence_numbers')
                ->insertOrIgnore([
                    'sequence_date' => $row->seq_date,
                    'last_number' => (int) $row->max_suffix,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
        }
    }
};
