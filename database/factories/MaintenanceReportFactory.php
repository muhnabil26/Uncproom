<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\MaintenanceCategory;
use App\Models\MaintenanceReport;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MaintenanceReportFactory extends Factory
{
    protected $model = MaintenanceReport::class;

    public function definition(): array
    {
        return [
            'report_number' => $this->generateReportNumber(),
            'user_id' => User::factory(),
            'building_id' => Building::factory(),
            'room_id' => Room::factory(),
            'category_id' => MaintenanceCategory::factory(),
            'facility_name' => $this->faker->words(3, true),
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'priority' => $this->faker->randomElement(['low', 'medium', 'high']),
            'status' => $this->faker->randomElement([
                'pending_verification',
                'verified',
                'being_inspected',
                'awaiting_repair',
                'being_repaired',
                'completed',
                'rejected',
            ]),
            'rejection_reason' => null,
            'resolution_notes' => null,
            'resolved_at' => null,
        ];
    }

    public function pendingVerification(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending_verification',
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'resolved_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'resolution_notes' => $this->faker->paragraph(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'rejected',
            'rejection_reason' => $this->faker->sentence(),
        ]);
    }

    public function highPriority(): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => 'high',
        ]);
    }

    /** Counter that tracks position within the current factory batch invocation. */
    private static int $position = 0;

    private function generateReportNumber(): string
    {
        // This method runs synchronously inside a single PHP process. Within a
        // batch (e.g. ->count(N)->create()) each definition() call happens one
        // after another, so $position monotonically increments. A new call to
        // create() outside a batch resets via self::beginBatch().
        self::$position++;
        $date = now()->format('Ymd');

        // Read the highest existing suffix from today's reports.
        $existingMax = (int) MaintenanceReport::whereDate('created_at', $date)
            ->selectRaw('MAX(CAST(SUBSTR(report_number, 14) AS UNSIGNED)) as mx')
            ->value('mx');

        return sprintf('MNT-%s-%04d', $date, $existingMax + self::$position);
    }

    /**
     * Call at the start of a new create() batch to reset the internal position
     * counter. Invoke this from TestCase setUp when mixing factory and
     * createAtomic calls in the same test environment.
     */
    public static function beginBatch(): void
    {
        self::$position = 0;
    }
}
