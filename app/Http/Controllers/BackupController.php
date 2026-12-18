<?php

namespace App\Http\Controllers;

use App\Models\Backup;
use App\Models\Setting;
use App\Services\AuditService;
use App\Services\BackupService;
use App\Services\SecurityService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    /**
     * Display Disaster Recovery and Backup History Dashboard.
     */
    public function index()
    {
        $backups = Backup::with('creator')->latest('id')->paginate(15);

        $totalBackups = Backup::count();
        $totalBytes = Backup::sum('size_bytes');
        $latestBackup = Backup::latest('id')->first();

        $latestTime = $latestBackup ? $latestBackup->created_at->diffForHumans() : 'Never';

        $metrics = [
            'total_backups' => $totalBackups,
            'total_size' => $this->formatBytes($totalBytes),
            'latest_backup' => $latestTime,
            'latest_backup_time' => $latestTime,
            'retention_count' => (int) Setting::get('backup_retention_count', 14),
            'auto_backup_enabled' => (bool) Setting::get('backup_auto_enabled', false),
        ];

        $settings = [
            'auto_backup_enabled' => (bool) Setting::get('backup_auto_enabled', false),
            'auto_backup_frequency' => Setting::get('backup_auto_frequency', 'daily'),
            'retention_count' => (int) Setting::get('backup_retention_count', 14),
        ];

        return view('backup.index', compact('backups', 'metrics', 'settings'));
    }

    /**
     * Create a manual database backup snapshot.
     */
    public function create(Request $request)
    {
        $notes = $request->input('notes', 'Manual backup created via administrative panel');

        try {
            $backup = BackupService::createDatabaseBackup($notes);

            return redirect()->route('backup.index')
                ->with('success', "Database backup snapshot '{$backup->filename}' generated successfully ({$backup->formatted_size}).");
        } catch (\Throwable $e) {
            return redirect()->back()
                ->with('error', 'Backup Generation Failed: ' . $e->getMessage());
        }
    }

    /**
     * Download an existing backup file securely.
     */
    public function download(Backup $backup): BinaryFileResponse
    {
        if (!$backup->existsOnDisk()) {
            abort(404, "Backup archive '{$backup->filename}' not found on storage disk.");
        }

        AuditService::log('download', 'backup', $backup, null, [
            'filename' => $backup->filename,
            'downloaded_by' => auth()->id(),
        ]);

        SecurityService::logEvent('backup_downloaded', 'info', auth()->user(), [
            'backup_id' => $backup->id,
            'filename' => $backup->filename,
        ]);

        return response()->download($backup->getFullPath(), $backup->filename, [
            'Content-Type' => 'application/sql',
        ]);
    }

    /**
     * Restore database from backup with explicit confirmation.
     */
    public function restore(Request $request, Backup $backup)
    {
        $confirm = $request->input('confirmation') ?? $request->input('confirm_text');

        if (empty($confirm) || strtoupper(trim($confirm)) !== 'RESTORE') {
            return redirect()->back()
                ->with('error', "Restore rejected: You must type 'RESTORE' exactly to confirm this destructive operation.");
        }

        try {
            BackupService::restoreDatabase($backup, $confirm);

            return redirect()->route('backup')
                ->with('success', "Database successfully restored from snapshot '{$backup->filename}'. All tables and relations re-verified.");
        } catch (\Throwable $e) {
            return redirect()->back()
                ->with('error', 'Restore Failed: ' . $e->getMessage());
        }
    }

    /**
     * Delete an archived backup.
     */
    public function destroy(Backup $backup)
    {
        $filename = $backup->filename;

        if ($backup->existsOnDisk()) {
            @unlink($backup->getFullPath());
        }

        $backup->delete();

        AuditService::log('delete', 'backup', null, ['filename' => $filename], null);
        SecurityService::logEvent('backup_deleted', 'low', auth()->user(), ['filename' => $filename]);

        return redirect()->route('backup.index')
            ->with('success', "Backup file '{$filename}' has been deleted.");
    }

    /**
     * Update backup schedule & retention settings.
     */
    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'backup_auto_enabled' => ['nullable', 'boolean'],
            'backup_frequency' => ['required', 'in:daily,weekly'],
            'backup_retention_count' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        Setting::set('backup_auto_enabled', $request->boolean('backup_auto_enabled') ? '1' : '0', 'boolean', 'Backup');
        Setting::set('backup_frequency', $validated['backup_frequency'], 'string', 'Backup');
        Setting::set('backup_retention_count', (string) $validated['backup_retention_count'], 'integer', 'Backup');

        // Apply retention pruning
        BackupService::pruneOldBackups($validated['backup_retention_count']);

        return redirect()->route('backup.index')
            ->with('success', 'Backup schedule and retention policies updated successfully.');
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }
}
