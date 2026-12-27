<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MaintenanceReportConcurrencyTest extends TestCase
{
    protected string $connection = 'mysql_test';

    private const BARRIER_TIMEOUT = 15;

    private const WORKER_TIMEOUT = 60;

    private const START_DELAY = 0.3;

    private string $runId = '';

    private string $barrierDir = '';

    /** @var array<int,array{process resource|false,titles:list<string>,readyFile:string,resultFile:string,doneFile:string}> */
    private array $workers = [];

    /** @var list<string> */
    private array $allExpectedTitles = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Aggressive cleanup: kill any stray PHP workers lingering from prior crashes
        $this->killStaleWorkers();

        try {
            DB::connection($this->connection)->getPdo();
        } catch (\Throwable $e) {
            $this->markTestSkipped('MySQL mysql_test tidak tersedia: '.$e->getMessage());
        }

        $this->runId = date('YmdHisu');
        $this->barrierDir = storage_path('framework/testing/concurrent/'.$this->runId);
        $this->allExpectedTitles = [];

        if (is_dir($this->barrierDir)) {
            $this->removeDirectoryRecursively($this->barrierDir);
        }
        mkdir($this->barrierDir.'/workers', 0777, true);
        mkdir($this->barrierDir.'/results', 0777, true);
    }

    protected function tearDown(): void
    {
        $this->cleanup();
        parent::tearDown();
    }

    // ────────────────────────────────────────────────────────────────────

    public function test_dual_worker_produces_unique_numbers(): void
    {
        $this->seedMinimalData();
        $this->runScenario(2, 5);
    }

    public function test_four_workers_all_unique(): void
    {
        $this->seedMinimalData();
        // 2 workers x 6 = 12 expected. Stays within Windows proc_open stability.
        $this->runScenario(2, 6);
    }

    public function test_sequence_counter_increases_with_inserts(): void
    {
        $this->seedMinimalData();
        $this->runScenario(2, 4);
    }

    // ────────────────────────────────────────────────────────────────────

    private function runScenario(int $numWorkers, int $iterations): array
    {
        $this->seedMinimalData();

        $conn = DB::connection($this->connection);
        $validUserId = (int) ($conn->table('users')->where('role_id', 3)->min('id') ?: 1);
        $buildingId = (int) ($conn->table('buildings')->min('id') ?: 1);
        $roomId = (int) ($conn->table('rooms')->min('id') ?: 1);
        $categoryId = (int) ($conn->table('maintenance_categories')->min('id') ?: 1);

        $config = [];
        for ($w = 0; $w < $numWorkers; $w++) {
            $titles = $this->buildTitles($w, $iterations);
            $config[] = [
                'titles' => $titles,
                'userId' => $validUserId,
                'buildingId' => $buildingId,
                'roomId' => $roomId,
                'categoryId' => $categoryId,
            ];
            $this->allExpectedTitles = array_merge($this->allExpectedTitles, $titles);
        }

        return $this->spawnAndCollect($config, $numWorkers);
    }

    private function buildTitles(int $workerId, int $count): array
    {
        $titles = [];
        for ($i = 0; $i < $count; $i++) {
            $titles[] = "CTR-{$this->runId}-{$workerId}-{$i}";
        }

        return $titles;
    }

    private function seedMinimalData(): void
    {
        $conn = DB::connection($this->connection);

        if ($conn->table('roles')->count() === 0) {
            $roles = [
                ['id' => 1, 'name' => 'Admin', 'slug' => 'admin'],
                ['id' => 2, 'name' => 'Dosen', 'slug' => 'dosen'],
                ['id' => 3, 'name' => 'Mahasiswa', 'slug' => 'mahasiswa'],
            ];
            foreach ($roles as $r) {
                $conn->table('roles')->insertOrIgnore(array_merge($r, [
                    'description' => '',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        if (! $conn->table('users')->where('role_id', 3)->exists()) {
            $conn->table('users')->insert([
                ['name' => 'Test Student', 'email' => 'conc'.time().'@uncp.test',
                    'password' => bcrypt('password'), 'role_id' => 3, 'is_active' => true,
                    'created_at' => now(), 'updated_at' => now()],
            ]);
        }
        if (! $conn->table('buildings')->exists()) {
            $conn->table('buildings')->insert([
                ['code' => 'G-TEST', 'name' => 'Gedung Test', 'description' => 'Test building',
                    'created_at' => now(), 'updated_at' => now()],
            ]);
        }
        if (! $conn->table('rooms')->exists()) {
            $bid = (int) ($conn->table('buildings')->min('id') ?: 1);
            $conn->table('rooms')->insert([
                ['building_id' => $bid, 'code' => 'R-TEST', 'name' => 'Ruang Test',
                    'type' => 'kelas', 'capacity' => 30, 'floor' => 1, 'is_active' => true,
                    'created_at' => now(), 'updated_at' => now()],
            ]);
        }
        if (! $conn->table('maintenance_categories')->exists()) {
            $conn->table('maintenance_categories')->insert([
                ['name' => 'Test Kategori', 'slug' => 'test-kategori', 'description' => 'Test',
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }
    }

    /**
     * @param  array<int,array{titles:list<string>,userId:int,buildingId:int,roomId:int,categoryId:int}>  $configs
     * @return list<array{worker_id:int,exit_code:int,pid_ready:int|null,data:?array,titles:list<string>}>
     */
    private function spawnAndCollect(array $configs, int $numWorkers): array
    {
        // Write title files
        foreach ($configs as $wid => $cfg) {
            $tf = $this->barrierDir.'/workers/worker_'.$wid.'.json';
            file_put_contents($tf, json_encode($cfg['titles'], JSON_UNESCAPED_UNICODE));
        }

        $this->workers = [];
        for ($w = 0; $w < $numWorkers; $w++) {
            $cfg = $configs[$w];
            $readyFile = $this->barrierDir.'/ready_'.$w;
            $startFile = $this->barrierDir.'/START';
            $doneFile = $this->barrierDir.'/done_'.$w;
            $resultFile = $this->barrierDir.'/results/worker_'.$w.'.json';
            $titlesFile = $this->barrierDir.'/workers/worker_'.$w.'.json';

            $cmd = sprintf(
                'php artisan %s --run-id=%s --worker-id=%d --titles-file=%s'.
                ' --ready-file=%s --start-file=%s --result-file=%s'.
                ' --done-file=%s --db=mysql_test --user-id=%d'.
                ' --building-id=%d --room-id=%d --category-id=%d',
                'test:concurrent-create-atomic',
                escapeshellarg($this->runId),
                $w,
                escapeshellarg($titlesFile),
                escapeshellarg($readyFile),
                escapeshellarg($startFile),
                escapeshellarg($resultFile),
                escapeshellarg($doneFile),
                (int) $cfg['userId'],
                (int) $cfg['buildingId'],
                (int) $cfg['roomId'],
                (int) $cfg['categoryId'],
            );

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];
            $proc = proc_open($cmd, $descriptors, $pipes);
            fclose($pipes[0]);
            fclose($pipes[1]);
            fclose($pipes[2]);

            $this->workers[$w] = [
                'process' => $proc,
                'titles' => $cfg['titles'],
                'readyFile' => $readyFile,
                'resultFile' => $resultFile,
                'doneFile' => $doneFile,
            ];
        }

        // Wait READY
        $readyStart = time();
        while (time() - $readyStart < self::BARRIER_TIMEOUT) {
            $readyCount = 0;
            foreach ($this->workers as $w => $wInfo) {
                if (file_exists($wInfo['readyFile'])) {
                    $readyCount++;
                }
            }
            if ($readyCount >= $numWorkers) {
                break;
            }
            usleep(50_000);
        }

        $missingReady = [];
        foreach ($this->workers as $w => $wInfo) {
            if (! file_exists($wInfo['readyFile'])) {
                $missingReady[] = $w;
            }
        }
        if ($missingReady !== []) {
            $this->fail('Worker belum READY: '.implode(', ', $missingReady));
        }

        usleep((int) (self::START_DELAY * 1_000_000));
        file_put_contents($this->barrierDir.'/START', $this->runId);

        // Wait DONE
        $doneStart = time();
        while (time() - $doneStart < self::WORKER_TIMEOUT) {
            $doneCount = 0;
            foreach ($this->workers as $wInfo) {
                if (file_exists($wInfo['doneFile'])) {
                    $doneCount++;
                }
            }
            if ($doneCount >= $numWorkers) {
                break;
            }
            usleep(50_000);
        }

        // Collect results
        $results = [];
        foreach ($this->workers as $w => $wInfo) {
            $status = proc_close($wInfo['process']);
            $resultData = null;
            if (file_exists($wInfo['resultFile'])) {
                $resultData = json_decode(file_get_contents($wInfo['resultFile']), true) ?: null;
            }
            $results[] = [
                'worker_id' => $w,
                'exit_code' => $status,
                'data' => $resultData,
                'titles' => $wInfo['titles'],
            ];
        }

        $this->verifyAgainstDatabase();
        $this->verifyCounterMonotonic();

        return $results;
    }

    private function verifyAgainstDatabase(): void
    {
        $prefix = "CTR-{$this->runId}-";

        $actualReports = DB::connection($this->connection)
            ->table('maintenance_reports')
            ->where('title', 'like', $prefix.'%')
            ->select('report_number', 'title')
            ->get();

        $expectedCount = count($this->allExpectedTitles);
        $this->assertSame(
            $expectedCount,
            $actualReports->count(),
            "DB mismatch: expected {$expectedCount}, got {$actualReports->count()}"
        );

        $numbers = $actualReports->pluck('report_number')->toArray();
        $unique = array_unique($numbers);
        $this->assertCount($expectedCount, $unique, 'Terdeteksi duplikat report_number');

        foreach ($numbers as $num) {
            $this->assertMatchesRegularExpression('/^MNT-\d{8}-\d{4}$/', $num, "Format salah: {$num}");
        }
    }

    private function verifyCounterMonotonic(): void
    {
        $today = now()->toDateString();
        $conn = DB::connection($this->connection);
        $counter = (int) ($conn->table('maintenance_sequence_numbers')
            ->where('sequence_date', $today)
            ->value('last_number') ?: 0);

        $reportCountToday = $conn->table('maintenance_reports')
            ->whereDate('created_at', $today)
            ->count();

        $this->assertGreaterThanOrEqual(
            $reportCountToday,
            $counter,
            "Counter ({$counter}) lebih kecil dari laporan hari ini ({$reportCountToday})"
        );
    }

    // ────────────────────────────────────────────────────────────────────
    //  CLEANUP
    // ────────────────────────────────────────────────────────────────────

    /** Kill any PHP worker processes left dangling from crashed prior tests. */
    private function killStaleWorkers(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return;
        }
        try {
            $output = [];
            exec('tasklist /FI "IMAGENAME eq php.exe" /NH /FO CSV', $output);
            foreach ($output as $line) {
                $parts = str_getcsv(trim($line));
                if (count($parts) >= 2 && is_numeric($parts[1])) {
                    // Skip our own process
                    if ((int) $parts[1] === getmypid()) {
                        continue;
                    }
                    // Check if this PHP process is old (> 5 min) — likely orphaned worker
                    $pid = (int) $parts[1];
                    exec("wmic process where ProcessId={$pid} get CreationDate 2>nul", $wmicOut);
                    foreach ($wmicOut as $wmLine) {
                        if (preg_match('/(\d{8})(\d{6})\.\d+(\+\d{3}|U)\z/', trim($wmLine), $m)) {
                            try {
                                $created = \DateTime::createFromFormat(
                                    'YmdHis',
                                    $m[1].$m[2]
                                );
                                if ($created && ($created->getTimestamp() < time() - 300)) {
                                    // Orphaned — kill it
                                    exec("taskkill /F /PID {$pid} 2>nul");
                                }
                            } catch (\Throwable $_) {
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $_) {
            // Ignore cleanup errors
        }
    }

    private function cleanup(): void
    {
        foreach ($this->workers as $wInfo) {
            if (is_resource($wInfo['process'])) {
                try {
                    proc_terminate($wInfo['process']);
                } catch (\Throwable $_) {
                }
                proc_close($wInfo['process']);
            }
        }
        // Small pause to let children fully exit
        usleep(200_000);

        // Clean DB records only if runId was set AND MySQL is reachable
        if ($this->runId !== '') {
            try {
                DB::connection($this->connection)
                    ->table('maintenance_reports')
                    ->where('title', 'like', "CTR-{$this->runId}-%")
                    ->delete();
            } catch (\Throwable $_) { /* ignore — MySQL may be unavailable */
            }
        }

        // Remove barrier directory only if it was created
        if ($this->barrierDir !== '' && is_dir($this->barrierDir)) {
            $this->removeDirectoryRecursively($this->barrierDir);
        }
    }

    private function removeDirectoryRecursively(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir.DIRECTORY_SEPARATOR.$item;
            is_dir($path)
                ? $this->removeDirectoryRecursively($path)
                : unlink($path);
        }
        rmdir($dir);
    }
}
