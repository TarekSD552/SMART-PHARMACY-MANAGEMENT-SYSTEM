<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    /**
     * Log an administrative or business action to the immutable audit trail.
     *
     * @param string $action (e.g. 'create', 'update', 'delete', 'restore', 'status_change')
     * @param string $module (e.g. 'medicines', 'suppliers', 'customers', 'staff', 'roles', 'master_data')
     * @param Model|null $record
     * @param array|null $oldValues
     * @param array|null $newValues
     * @return AuditLog|null
     */
    public static function log(
        string $action,
        string $module,
        ?Model $record = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): ?AuditLog {
        try {
            $sensitiveKeys = [
                'password',
                'password_confirmation',
                'current_password',
                'remember_token',
                'two_factor_secret',
                'two_factor_recovery_codes',
                'api_token',
                'secret',
                'token',
                'session_secret',
            ];

            if ($oldValues) {
                foreach ($sensitiveKeys as $key) {
                    unset($oldValues[$key]);
                }
            }

            if ($newValues) {
                foreach ($sensitiveKeys as $key) {
                    unset($newValues[$key]);
                }
            }

            return AuditLog::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'module' => $module,
                'record_type' => $record ? get_class($record) : null,
                'record_id' => $record ? $record->getKey() : null,
                'old_values' => !empty($oldValues) ? $oldValues : null,
                'new_values' => !empty($newValues) ? $newValues : null,
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Audit logging should never bring down the primary business flow, but log error
            report($e);
            return null;
        }
    }

    /**
     * Generate a human-readable comparison of old vs new values.
     */
    public static function formatDiff(?array $oldValues, ?array $newValues): array
    {
        $diffs = [];
        $keys = array_unique(array_merge(array_keys($oldValues ?? []), array_keys($newValues ?? [])));

        foreach ($keys as $key) {
            $oldVal = $oldValues[$key] ?? '—';
            $newVal = $newValues[$key] ?? '—';

            if (is_array($oldVal)) {
                $oldVal = json_encode($oldVal, JSON_UNESCAPED_SLASHES);
            }
            if (is_array($newVal)) {
                $newVal = json_encode($newVal, JSON_UNESCAPED_SLASHES);
            }

            if ((string)$oldVal !== (string)$newVal) {
                $diffs[] = [
                    'attribute' => ucwords(str_replace(['_', '-'], ' ', $key)),
                    'raw_key' => $key,
                    'old' => $oldVal,
                    'new' => $newVal,
                ];
            }
        }

        return $diffs;
    }
}
