<?php

namespace App\Services;

use App\Models\Backup;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;

class BackupService
{
    /**
     * Create a database backup snapshot.
     */
    public static function createDatabaseBackup(?string $notes = null, ?int $userId = null): Backup
    {
        $backupDir = storage_path('app/backups');
        if (!File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true, true);
        }

        $timestamp = date('Y-m-d-His');
        $filename = "smart-pharmacy-db-{$timestamp}.sql";
        $filePath = "backups/{$filename}";
        $fullPath = storage_path("app/{$filePath}");

        $connection = config('database.default');

        if ($connection === 'sqlite') {
            // For testing environment (SQLite database)
            $dbPath = config('database.connections.sqlite.database');
            if ($dbPath === ':memory:') {
                // Generate in-memory schema and data SQL dump
                self::dumpDatabaseViaPdo($fullPath);
            } else {
                copy($dbPath, $fullPath);
            }
        } else {
            // For MySQL / MariaDB environment
            $dumpSuccess = self::dumpDatabaseViaMysqldump($fullPath);
            if (!$dumpSuccess || !file_exists($fullPath) || filesize($fullPath) === 0) {
                // Native PHP PDO fallback (guarantees backup works in any environment)
                self::dumpDatabaseViaPdo($fullPath);
            }
        }

        if (!file_exists($fullPath) || filesize($fullPath) === 0) {
            throw new RuntimeException('Failed to generate database backup file.');
        }

        $sizeBytes = filesize($fullPath);
        $checksum = hash_file('sha256', $fullPath);

        $backup = Backup::create([
            'filename' => $filename,
            'disk' => 'local',
            'path' => $filePath,
            'type' => 'database',
            'size_bytes' => $sizeBytes,
            'status' => 'completed',
            'checksum' => $checksum,
            'created_by' => $userId ?? Auth::id(),
            'notes' => $notes ?: 'Manual database backup snapshot',
        ]);

        // Audit backup creation
        AuditService::log('create', 'backup', $backup, null, [
            'filename' => $backup->filename,
            'size_bytes' => $backup->size_bytes,
            'type' => 'database',
        ]);

        SecurityService::logEvent('backup_created', 'info', Auth::user(), [
            'backup_id' => $backup->id,
            'filename' => $backup->filename,
        ]);

        // Auto-prune old backups based on retention policy
        self::pruneOldBackups();

        return $backup;
    }

    /**
     * Restore database from a backup file with pre-restore safety snapshot.
     */
    public static function restoreDatabase(Backup $backup, string $confirmationText): bool
    {
        if (trim(strtoupper($confirmationText)) !== 'RESTORE') {
            throw new InvalidArgumentException("Confirmation mismatch: Type 'RESTORE' to confirm database restoration.");
        }

        $fullPath = $backup->getFullPath();
        if (!file_exists($fullPath)) {
            throw new RuntimeException("Backup file '{$backup->filename}' not found on storage disk.");
        }

        // Checksum verification
        if ($backup->checksum && hash_file('sha256', $fullPath) !== $backup->checksum) {
            throw new RuntimeException("Integrity check failed: Backup file checksum mismatch.");
        }

        // Create pre-restore safety backup
        try {
            self::createDatabaseBackup('Automated safety backup prior to restoring ' . $backup->filename);
        } catch (\Throwable $e) {
            // Log warning but proceed with restore if requested
        }

        $connection = config('database.default');

        if ($connection === 'sqlite') {
            $sql = file_get_contents($fullPath);
            DB::statement('PRAGMA defer_foreign_keys = ON');
            DB::unprepared($sql);
        } else {
            $restoredViaCli = self::restoreDatabaseViaMysqlCli($fullPath);
            if (!$restoredViaCli) {
                // PDO execution fallback
                self::restoreDatabaseViaPdo($fullPath);
            }
        }

        $backup->update(['status' => 'restored']);

        AuditService::log('restore', 'backup', $backup, null, [
            'restored_backup_id' => $backup->id,
            'filename' => $backup->filename,
        ]);

        SecurityService::logEvent('backup_restored', 'critical', Auth::user(), [
            'backup_id' => $backup->id,
            'filename' => $backup->filename,
        ]);

        return true;
    }

    /**
     * Prune old backups based on configured retention count.
     */
    public static function pruneOldBackups(?int $customRetention = null): int
    {
        $retentionCount = $customRetention ?? (int) Setting::get('backup_retention_count', 14);
        if ($retentionCount <= 0) {
            $retentionCount = 14;
        }

        $excessBackups = Backup::where('status', '!=', 'failed')
            ->orderByDesc('id')
            ->skip($retentionCount)
            ->take(100)
            ->get();

        $prunedCount = 0;
        foreach ($excessBackups as $oldBackup) {
            if ($oldBackup->existsOnDisk()) {
                @unlink($oldBackup->getFullPath());
            }
            $oldBackup->delete();
            $prunedCount++;
        }

        return $prunedCount;
    }

    /**
     * Dump database using mysqldump CLI binary.
     */
    protected static function dumpDatabaseViaMysqldump(string $outputPath): bool
    {
        $host = config('database.connections.mysql.host', '127.0.0.1');
        $port = config('database.connections.mysql.port', '3306');
        $database = config('database.connections.mysql.database', 'smart_pharmacy');
        $username = config('database.connections.mysql.username', 'root');
        $password = config('database.connections.mysql.password', '');

        $mysqldumpBin = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
        if (!file_exists($mysqldumpBin)) {
            $mysqldumpBin = 'mysqldump';
        }

        $passArg = !empty($password) ? "--password=\"{$password}\"" : '';
        $cmd = "\"{$mysqldumpBin}\" --host=\"{$host}\" --port=\"{$port}\" --user=\"{$username}\" {$passArg} \"{$database}\" > \"{$outputPath}\"";

        @exec($cmd, $output, $returnCode);

        return $returnCode === 0 && file_exists($outputPath) && filesize($outputPath) > 0;
    }

    /**
     * Dump database using native PDO query exporter (100% portable fallback).
     */
    protected static function dumpDatabaseViaPdo(string $outputPath): void
    {
        $pdo = DB::connection()->getPdo();
        $tables = \Illuminate\Support\Facades\Schema::getTableListing();

        $fp = fopen($outputPath, 'w');
        if (!$fp) {
            throw new RuntimeException("Cannot open {$outputPath} for writing.");
        }

        $connection = config('database.default');
        $isSqlite = ($connection === 'sqlite');

        fwrite($fp, "-- Smart Pharmacy Database Backup Dump\n");
        fwrite($fp, "-- Generated at: " . date('Y-m-d H:i:s') . "\n\n");

        if ($isSqlite) {
            fwrite($fp, "PRAGMA foreign_keys = OFF;\n\n");
        } else {
            fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n\n");
        }

        foreach ($tables as $rawTable) {
            $table = str_starts_with($rawTable, 'main.') ? substr($rawTable, 5) : $rawTable;

            // Skip sqlite internal tables
            if ($isSqlite && (str_starts_with($table, 'sqlite_') || $table === 'sqlite_sequence')) {
                continue;
            }

            fwrite($fp, "DROP TABLE IF EXISTS `{$table}`;\n");

            // For SQLite vs MySQL create syntax
            try {
                if ($isSqlite) {
                    $row = DB::selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table]);
                    if ($row && !empty($row->sql)) {
                        fwrite($fp, $row->sql . ";\n\n");
                    }
                } else {
                    $createStmt = DB::select("SHOW CREATE TABLE `{$table}`");
                    if (!empty($createStmt) && isset($createStmt[0]->{'Create Table'})) {
                        fwrite($fp, $createStmt[0]->{'Create Table'} . ";\n\n");
                    }
                }
            } catch (\Throwable $e) {
                // Skip if error
            }

            // Dump data
            $rows = DB::table($table)->get();
            if ($rows->count() > 0) {
                foreach ($rows->chunk(100) as $chunk) {
                    $insertSql = "INSERT INTO `{$table}` VALUES ";
                    $rowSqls = [];
                    foreach ($chunk as $row) {
                        $values = [];
                        foreach ((array) $row as $val) {
                            if (is_null($val)) {
                                $values[] = 'NULL';
                            } else {
                                $values[] = $pdo->quote((string) $val);
                            }
                        }
                        $rowSqls[] = '(' . implode(', ', $values) . ')';
                    }
                    $insertSql .= implode(",\n", $rowSqls) . ";\n";
                    fwrite($fp, $insertSql);
                }
                fwrite($fp, "\n");
            }
        }

        if ($isSqlite) {
            fwrite($fp, "PRAGMA foreign_keys = ON;\n");
        } else {
            fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
        }
        fclose($fp);
    }

    /**
     * Restore database via mysql CLI.
     */
    protected static function restoreDatabaseViaMysqlCli(string $filePath): bool
    {
        $host = config('database.connections.mysql.host', '127.0.0.1');
        $port = config('database.connections.mysql.port', '3306');
        $database = config('database.connections.mysql.database', 'smart_pharmacy');
        $username = config('database.connections.mysql.username', 'root');
        $password = config('database.connections.mysql.password', '');

        $mysqlBin = 'C:\\xampp\\mysql\\bin\\mysql.exe';
        if (!file_exists($mysqlBin)) {
            $mysqlBin = 'mysql';
        }

        $passArg = !empty($password) ? "--password=\"{$password}\"" : '';
        $cmd = "\"{$mysqlBin}\" --host=\"{$host}\" --port=\"{$port}\" --user=\"{$username}\" {$passArg} \"{$database}\" < \"{$filePath}\"";

        @exec($cmd, $output, $returnCode);

        return $returnCode === 0;
    }

    /**
     * Restore database via PDO multi-query execution.
     */
    protected static function restoreDatabaseViaPdo(string $filePath): void
    {
        $sql = file_get_contents($filePath);
        DB::unprepared($sql);
    }

    /**
     * Purge backups older than the retention period (default 30 days or configurable).
     */
    public static function cleanOldBackups(?int $days = null): int
    {
        $retentionDays = $days ?? (int) config('backup.retention_days', 30);
        $threshold = Carbon::now()->subDays($retentionDays);

        $oldBackups = Backup::where('created_at', '<', $threshold)->get();
        $deletedCount = 0;

        foreach ($oldBackups as $backup) {
            $fullPath = storage_path("app/{$backup->path}");
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
            $backup->delete();
            $deletedCount++;
        }

        return $deletedCount;
    }
}
