<?php

namespace App\Console\Commands;

use App\Services\SystemHealthService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class HealthCheckCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pharmacy:health';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run a safe production health check on database, storage, and cache';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Smart Pharmacy System Health Check');
        $this->info('-----------------------------------');

        $isHealthy = true;

        // 1. Database Connectivity
        try {
            DB::connection()->getPdo();
            $this->info(' [PASS] Database: Connected successfully');
        } catch (\Throwable $e) {
            $this->error(' [FAIL] Database: Connection failed (' . $e->getMessage() . ')');
            $isHealthy = false;
        }

        // 2. Storage Directory Permissions
        $storagePath = storage_path();
        $logsPath = storage_path('logs');
        if (is_writable($storagePath) && is_writable($logsPath)) {
            $this->info(' [PASS] Storage: Writable (' . $storagePath . ')');
        } else {
            $this->error(' [FAIL] Storage: Storage directory is not writable');
            $isHealthy = false;
        }

        // 3. Cache Availability
        try {
            cache()->put('health_check_ping', 'pong', 10);
            $cached = cache()->get('health_check_ping');
            if ($cached === 'pong') {
                $this->info(' [PASS] Cache: Operational (Driver: ' . config('cache.default') . ')');
            } else {
                $this->warn(' [WARN] Cache: Read check returned unexpected value');
            }
        } catch (\Throwable $e) {
            $this->error(' [FAIL] Cache: Operational error (' . $e->getMessage() . ')');
            $isHealthy = false;
        }

        $this->info('-----------------------------------');
        if ($isHealthy) {
            $this->info('OVERALL STATUS: OK');
            return self::SUCCESS;
        }

        $this->error('OVERALL STATUS: CRITICAL ISSUES DETECTED');
        return self::FAILURE;
    }
}
