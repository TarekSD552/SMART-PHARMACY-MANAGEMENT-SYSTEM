<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\StockMovementType;
use App\Models\AuditLog;
use App\Models\MedicineBatch;
use App\Models\MedicineUnitConversion;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DamagedStockService
{
    public function recordDamagedStock(array $data, int $userId): StockMovement
    {
        $batch = MedicineBatch::findOrFail($data['batch_id']);
        $quantity = (float) ($data['quantity'] ?? 0);
        $unitId = $data['unit_id'] ?? $batch->medicine->base_unit_id;
        $reason = $data['reason'] ?? 'Damaged';
        $notes = $data['notes'] ?? null;

        return $this->recordDamaged($batch, $quantity, $unitId, $reason, $notes, $userId);
    }

    /**
     * Write off physically damaged/broken inventory and deduct immediately from sellable stock.
     */
    public function recordDamaged(MedicineBatch $batch, float $quantity, int $unitId, string $reason, ?string $notes, int $userId): StockMovement
    {
        return DB::transaction(function () use ($batch, $quantity, $unitId, $reason, $notes, $userId) {
            $locked = MedicineBatch::where('id', $batch->id)->lockForUpdate()->firstOrFail();

            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Damaged quantity must be greater than zero.',
                ]);
            }

            // Unit conversion
            $conversionFactor = 1.0;
            if ($unitId != $locked->medicine->base_unit_id) {
                $conv = MedicineUnitConversion::where('medicine_id', $locked->medicine_id)
                    ->where('unit_id', $unitId)
                    ->first();

                if (!$conv) {
                    throw ValidationException::withMessages([
                        'unit_id' => "No conversion factor defined for the selected unit.",
                    ]);
                }
                $conversionFactor = (float) $conv->conversion_factor;
            }

            $baseQty = round($quantity * $conversionFactor, 4);

            if ((float) $locked->available_quantity < $baseQty) {
                throw ValidationException::withMessages([
                    'quantity' => "Cannot mark {$quantity} units as damaged. Only {$locked->available_quantity} base units available in batch {$locked->batch_number}.",
                ]);
            }

            // Deduct stock
            $locked->available_quantity = max(0.0, round((float) $locked->available_quantity - $baseQty, 4));
            if ($locked->available_quantity <= 0.0001) {
                $locked->status = BatchStatus::DEPLETED;
            }
            $locked->save();

            $unitCost = (float) $locked->purchase_cost;
            $totalCost = round($baseQty * $unitCost, 2);

            $movement = StockMovement::create([
                'medicine_id' => $locked->medicine_id,
                'batch_id' => $locked->id,
                'unit_id' => $unitId,
                'movement_type' => StockMovementType::DAMAGED,
                'quantity_in' => 0.00,
                'quantity_out' => $baseQty,
                'base_quantity' => -$baseQty,
                'balance_after' => (float) $locked->available_quantity,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'reason' => "Damaged Stock: {$reason}" . ($notes ? " ({$notes})" : ""),
                'user_id' => $userId,
                'created_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'damaged_stock.recorded',
                'module' => 'inventory',
                'record_type' => MedicineBatch::class,
                'record_id' => $locked->id,
                'ip_address' => request()->ip() ?? '127.0.0.1',
                'created_at' => now(),
            ]);

            return $movement;
        });
    }
}
