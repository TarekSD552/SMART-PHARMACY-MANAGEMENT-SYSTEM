<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\AuditLog;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuarantineService
{
    /**
     * Quarantine / block a medicine batch from dispensary sales.
     */
    public function quarantineBatch(MedicineBatch $batch, string $reason, int $userId): MedicineBatch
    {
        return DB::transaction(function () use ($batch, $reason, $userId) {
            $locked = MedicineBatch::where('id', $batch->id)->lockForUpdate()->firstOrFail();

            $locked->is_blocked = true;
            $locked->blocked_reason = $reason;
            $locked->blocked_by = $userId;
            $locked->blocked_at = now();
            $locked->save();

            StockMovement::create([
                'medicine_id' => $locked->medicine_id,
                'batch_id' => $locked->id,
                'unit_id' => $locked->medicine->base_unit_id,
                'movement_type' => StockMovementType::QUARANTINE,
                'quantity_in' => 0.00,
                'quantity_out' => 0.00,
                'base_quantity' => 0.00,
                'balance_after' => (float) $locked->available_quantity,
                'unit_cost' => (float) $locked->purchase_cost,
                'total_cost' => 0.00,
                'reason' => "Batch Quarantined/Blocked: {$reason}",
                'user_id' => $userId,
                'created_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'quarantine.applied',
                'module' => 'inventory',
                'record_type' => MedicineBatch::class,
                'record_id' => $locked->id,
                'ip_address' => request()->ip() ?? '127.0.0.1',
                'created_at' => now(),
            ]);

            return $locked;
        });
    }

    /**
     * Release batch from quarantine back to active dispensary stock if safe.
     */
    public function releaseBatch(MedicineBatch $batch, string $releaseReason, int $userId): MedicineBatch
    {
        return DB::transaction(function () use ($batch, $releaseReason, $userId) {
            $locked = MedicineBatch::where('id', $batch->id)->lockForUpdate()->firstOrFail();

            if ($locked->expiry_date->isPast()) {
                throw ValidationException::withMessages([
                    'batch_id' => "Batch {$locked->batch_number} has expired and cannot be restored to sellable inventory.",
                ]);
            }

            if ($locked->is_recalled) {
                throw ValidationException::withMessages([
                    'batch_id' => "Batch {$locked->batch_number} is under active recall and cannot be released.",
                ]);
            }

            $locked->is_blocked = false;
            $locked->blocked_reason = null;
            $locked->blocked_by = null;
            $locked->blocked_at = null;
            $locked->save();

            StockMovement::create([
                'medicine_id' => $locked->medicine_id,
                'batch_id' => $locked->id,
                'unit_id' => $locked->medicine->base_unit_id,
                'movement_type' => StockMovementType::QUARANTINE,
                'quantity_in' => 0.00,
                'quantity_out' => 0.00,
                'base_quantity' => 0.00,
                'balance_after' => (float) $locked->available_quantity,
                'unit_cost' => (float) $locked->purchase_cost,
                'total_cost' => 0.00,
                'reason' => "Batch Released from Quarantine: {$releaseReason}",
                'user_id' => $userId,
                'created_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'quarantine.released',
                'module' => 'inventory',
                'record_type' => MedicineBatch::class,
                'record_id' => $locked->id,
                'ip_address' => request()->ip() ?? '127.0.0.1',
                'created_at' => now(),
            ]);

            return $locked;
        });
    }
}
