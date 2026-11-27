<?php

namespace App\Console\Commands;

use App\Models\MaintenanceReport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TestConcurrentCreateAtomic extends Command
{
    protected $signature = 'test:concurrent-create-atomic
        {--run-id= : Run ID unik untuk isolasi}
        {--worker-id=0 : ID worker (0-based)}
        {--titles-file= : Path file JSON titles list}
        {--ready-file= : Path file ready barrier}
        {--start-file= : Path file start trigger}
        {--result-file= : Path file output hasil}
        {--done-file= : Path file done marker}
        {--db=mysql_test : Nama koneksi database}
        {--user-id=1 : Foreign key user_id}
        {--building-id=1 : Foreign key building_id}
        {--room-id=1 : Foreign key room_id}
        {--category-id=1 : Foreign key category_id}';

    protected $description = 'Worker command untuk pengujian konkurensi MaintenanceReport::createAtomic()';

    private const START_TIMEOUT = 30;
    private const DONE_TIMEOUT = 60;

    public function handle(): int
    {
        $runId      = $this->option('run-id');
        $workerId   = (int) $this->option('worker-id');
        $titlesFile = $this->option('titles-file');
        $readyFile  = $this->option('ready-file');
        $startFile  = $this->option('start-file');
        $resultFile = $this->option('result-file');
        $doneFile   = $this->option('done-file');
        $db         = $this->option('db') ?: 'mysql_test';
        $userId     = (int) $this->option('user-id');
        $buildingId = (int) $this->option('building-id');
        $roomId     = (int) $this->option('room-id');
        $categoryId = (int) $this->option('category-id');

        // ── Bootstrap connection verification ────────────────────────────
        try {
            DB::connection($db)->getPdo();
        } catch (\Throwable $e) {
            $this->_writeResult($resultFile, [
                'error'   => 'db_unavailable',
                'message' => $e->getMessage(),
            ]);
            return Command::FAILURE;
        }

        // Switch the application-wide default connection so that Eloquent
        // models (MaintenanceReport::createAtomic) and query builders all
        // target the same MySQL database instead of the default SQLite.
        config(['database.default' => $db]);
        DB::setDefaultConnection($db);

        // ── Signal READY (contains PID as proof of independent process) ──
        file_put_contents($readyFile, (string) getmypid());

        // ── Wait for START signal ────────────────────────────────────────
        $startTime = time();
        while (! file_exists($startFile)
            && (time() - $startTime) < self::START_TIMEOUT) {
            usleep(10_000); // 10 ms poll
        }

        if (! file_exists($startFile)) {
            $this->_writeResult($resultFile, ['error' => 'start_timeout']);
            return Command::FAILURE;
        }

        // ── Read titles from file ────────────────────────────────────────
        if (! file_exists($titlesFile)) {
            $this->_writeResult($resultFile, ['error' => 'titles_file_not_found']);
            return Command::FAILURE;
        }

        $titlesRaw = file_get_contents($titlesFile);
        $titles    = json_decode($titlesRaw, true);

        if (! is_array($titles)) {
            $this->_writeResult($resultFile, ['error' => 'invalid_titles_json']);
            return Command::FAILURE;
        }

        // ── Execute createAtomic for each title ──────────────────────────
        $reports = [];
        $errors  = [];

        foreach ($titles as $index => $title) {
            try {
                $report = MaintenanceReport::createAtomic([
                    'title'         => $title,
                    'description'   => "Concurrent test {$runId}",
                    'user_id'       => $userId,
                    'building_id'   => $buildingId,
                    'room_id'       => $roomId,
                    'category_id'   => $categoryId,
                    'priority'      => 'medium',
                    'status'        => 'pending_verification',
                ]);

                $reports[] = [
                    'title'         => $title,
                    'report_number' => $report->report_number,
                    'status'        => 'ok',
                ];
            } catch (\Throwable $e) {
                $errors[] = [
                    'title'   => $title,
                    'error'   => class_basename($e),
                    'message' => $e->getMessage(),
                ];
            }
        }

        $exitCode = empty($errors) ? Command::SUCCESS : Command::FAILURE;

        $this->_writeResult($resultFile, [
            'run_id'    => $runId,
            'worker_id' => $workerId,
            'pid'       => getmypid(),
            'status'    => empty($errors) ? 'success' : 'partial',
            'reports'   => $reports,
            'errors'    => $errors,
        ]);

        // Signal done
        file_put_contents($doneFile, (string) getmypid());

        return $exitCode;
    }

    /**
     * Write result JSON to file safely.
     */
    private function _writeResult(string $file, array $data): void
    {
        $dir = dirname($file);
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
}
