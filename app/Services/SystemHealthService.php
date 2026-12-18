<?php

namespace App\Services;

use App\Models\Backup;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SystemHealthService
{
    /**
     * Gather safe diagnostic information without exposing any credentials or secrets.
     */
    public static function getDiagnostics(): array
    {
        $dbStatus = 'Connected';
        $dbVersion = 'Unknown';
        try {
            $pdo = DB::connection()->getPdo();
            $dbVersion = $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION) ?: 'MySQL / SQLite';
        } catch (\Throwable $e) {
            $dbStatus = 'Disconnected: ' . $e->getMessage();
        }

        $storageWritable = is_writable(storage_path()) && is_writable(storage_path('logs'));
        $appVersion = config('app.version', '1.0.0');
        $laravelVersion = app()->version();
        $phpVersion = PHP_VERSION;
        $environment = config('app.env', 'production');
        $cacheDriver = config('cache.default', 'file');
        $queueDriver = config('queue.default', 'sync');

        $latestBackup = Backup::latest('id')->first();
        $lastBackupInfo = $latestBackup ? "{$latestBackup->created_at->diffForHumans()} ({$latestBackup->formatted_size})" : 'No backups recorded';

        // Disk space
        $diskFree = 'N/A';
        $diskTotal = 'N/A';
        if (function_exists('disk_free_space') && function_exists('disk_total_space')) {
            try {
                $freeBytes = @disk_free_space(base_path());
                $totalBytes = @disk_total_space(base_path());
                if ($freeBytes !== false && $totalBytes !== false) {
                    $diskFree = number_format($freeBytes / 1073741824, 2) . ' GB';
                    $diskTotal = number_format($totalBytes / 1073741824, 2) . ' GB';
                }
            } catch (\Throwable $e) {
                // Ignore if restricted
            }
        }

        return [
            'app_version' => $appVersion,
            'laravel_version' => $laravelVersion,
            'php_version' => $phpVersion,
            'environment' => $environment,
            'app_env' => $environment,
            'app_debug' => (bool) config('app.debug', false),
            'database_status' => $dbStatus,
            'database_driver' => config('database.default'),
            'database_version' => $dbVersion,
            'storage_writable' => $storageWritable ? 'Writable (OK)' : 'Read-Only / Error',
            'cache_driver' => $cacheDriver,
            'queue_driver' => $queueDriver,
            'last_backup' => $lastBackupInfo,
            'disk_free' => $diskFree,
            'disk_total' => $diskTotal,
        ];
    }

    /**
     * Trigger safe maintenance cache flushing.
     */
    public static function flushCache(string $type): array
    {
        $validTypes = ['cache', 'config', 'view', 'route'];
        if (!in_array($type, $validTypes, true)) {
            throw new \InvalidArgumentException("Invalid cache flush type: {$type}");
        }

        try {
            if ($type === 'cache') {
                Artisan::call('cache:clear');
                $message = 'Application data cache cleared successfully.';
            } elseif ($type === 'config') {
                Artisan::call('config:clear');
                $message = 'Configuration cache cleared successfully.';
            } elseif ($type === 'view') {
                Artisan::call('view:clear');
                $message = 'Compiled Blade templates cache cleared successfully.';
            } elseif ($type === 'route') {
                Artisan::call('route:clear');
                $message = 'Route registration cache cleared successfully.';
            }

            AuditService::log('maintenance', 'system', null, null, [
                'action' => "clear_{$type}_cache",
                'status' => 'success',
            ]);

            return [
                'success' => true,
                'message' => $message,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Failed to clear cache: ' . $e->getMessage(),
            ];
        }
    }
}
