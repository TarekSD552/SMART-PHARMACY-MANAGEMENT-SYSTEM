<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\StockMovementType;
use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineUnitConversion;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAdjustmentService
{
    /**
     * Create a new Stock Adjustment voucher.
     */
    public function createAdjustment(array $data, int $userId): StockAdjustment
    {
        return DB::transaction(function () use ($data, $userId) {
            $type = strtolower($data['adjustment_type'] ?? 'increase'); // increase | decrease
            $reason = trim($data['reason'] ?? 'General Adjustment');
            $itemsData = $data['items'] ?? [];

            // If passed single batch adjustment format from form or test
            if (empty($itemsData) && !empty($data['batch_id'])) {
                $batchObj = MedicineBatch::find($data['batch_id']);
                if ($batchObj) {
                    $itemsData = [
                        [
                            'medicine_id' => $data['medicine_id'] ?? $batchObj->medicine_id,
                            'batch_id' => $data['batch_id'],
                            'unit_id' => $data['unit_id'] ?? null,
                            'quantity' => $data['quantity'] ?? 0,
                            'reason' => $reason,
                        ]
                    ];
                }
            }

            if (empty($itemsData)) {
                throw ValidationException::withMessages([
                    'items' => 'At least one medicine batch item must be added to the adjustment.',
                ]);
            }

            $adjustmentNumber = StockAdjustment::generateAdjustmentNumber();
            $totalCost = 0.0;
            $preparedItems = [];

            foreach ($itemsData as $idx => $line) {
                $medId = $line['medicine_id'] ?? null;
                $batchId = $line['batch_id'] ?? null;
                $unitId = $line['unit_id'] ?? null;
                $quantity = (float) ($line['quantity'] ?? 0);
                $lineReason = $line['reason'] ?? $reason;

                if ($quantity <= 0) {
                    continue;
                }

                $medicine = Medicine::findOrFail($medId);
                $batch = MedicineBatch::where('id', $batchId)
                    ->where('medicine_id', $medicine->id)
                    ->firstOrFail();

                // Unit conversion validation (Requirement 15)
                $conversionFactor = 1.0;
                if ($unitId && $unitId != $medicine->base_unit_id) {
                    $conv = MedicineUnitConversion::where('medicine_id', $medicine->id)
                        ->where('unit_id', $unitId)
                        ->first();

                    if (!$conv) {
                        throw ValidationException::withMessages([
                            "items.{$idx}.unit_id" => "Missing unit conversion from selected unit to base unit for {$medicine->name}.",
                        ]);
                    }
                    $conversionFactor = (float) $conv->conversion_factor;
                } else {
                    $unitId = $medicine->base_unit_id;
                }

                $baseQuantity = round($quantity * $conversionFactor, 4);

                // Over-adjustment safety check for decrease (Requirement 16, 80)
                if ($type === 'decrease' && (float) $batch->available_quantity < $baseQuantity) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.quantity" => "Adjustment Out quantity ({$quantity} units / {$baseQuantity} base) exceeds batch {$batch->batch_number} available stock ({$batch->available_quantity}).",
                    ]);
                }

                $unitCost = (float) $batch->purchase_cost;
                $lineCost = round($baseQuantity * $unitCost, 2);
                $totalCost += $lineCost;

                $preparedItems[] = [
                    'medicine_id' => $medicine->id,
                    'batch_id' => $batch->id,
                    'unit_id' => $unitId,
                    'quantity' => $quantity,
                    'base_quantity' => $baseQuantity,
                    'unit_cost' => $unitCost,
                    'subtotal' => $lineCost,
                    'reason' => $lineReason,
                ];
            }

            if (empty($preparedItems)) {
                throw ValidationException::withMessages([
                    'items' => 'Please provide valid adjustment quantities greater than zero.',
                ]);
            }

            $adjustment = StockAdjustment::create([
                'adjustment_number' => $adjustmentNumber,
                'adjustment_date' => $data['adjustment_date'] ?? now()->toDateString(),
                'adjustment_type' => $type,
                'reason' => $reason,
                'total_cost' => round($totalCost, 2),
                'status' => $data['auto_approve'] ?? false ? 'approved' : 'draft',
                'requested_by' => $userId,
                'approved_by' => $data['auto_approve'] ?? false ? $userId : null,
                'approved_at' => $data['auto_approve'] ?? false ? now() : null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($preparedItems as $item) {
                $item['stock_adjustment_id'] = $adjustment->id;
                StockAdjustmentItem::create($item);
            }

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'stock_adjustment.created',
                'module' => 'inventory',
                'record_type' => StockAdjustment::class,
                'record_id' => $adjustment->id,
                'ip_address' => request()->ip() ?? '127.0.0.1',
                'created_at' => now(),
            ]);

            return $adjustment;
        });
    }

    /**
     * Submit adjustment for managerial approval.
     */
    public function submitAdjustment(StockAdjustment $adjustment, int $userId): StockAdjustment
    {
        if ($adjustment->status !== 'draft') {
            throw ValidationException::withMessages([
                'status' => 'Only draft adjustments can be submitted for approval.',
            ]);
        }

        $adjustment->status = 'pending_approval';
        $adjustment->save();

        return $adjustment;
    }

    /**
     * Approve adjustment voucher.
     */
    public function approveAdjustment(StockAdjustment $adjustment, int $userId): StockAdjustment
    {
        if (!in_array($adjustment->status, ['draft', 'pending_approval'])) {
            throw ValidationException::withMessages([
                'status' => 'This adjustment is not in a submittable or pending approval state.',
            ]);
        }

        $adjustment->status = 'approved';
        $adjustment->approved_by = $userId;
        $adjustment->approved_at = now();
        $adjustment->save();

        AuditLog::create([
            'user_id' => $userId,
            'action' => 'stock_adjustment.approved',
            'module' => 'inventory',
            'record_type' => StockAdjustment::class,
            'record_id' => $adjustment->id,
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'created_at' => now(),
        ]);

        return $adjustment;
    }

    /**
     * Reject adjustment voucher.
     */
    public function rejectAdjustment(StockAdjustment $adjustment, ?string $notes, int $userId): StockAdjustment
    {
        if ($adjustment->isApplied()) {
            throw ValidationException::withMessages([
                'status' => 'Cannot reject an already applied stock adjustment.',
            ]);
        }

        $adjustment->status = 'rejected';
        $adjustment->notes = $notes ? ($adjustment->notes . ' [Rejected: ' . $notes . ']') : $adjustment->notes;
        $adjustment->save();

        AuditLog::create([
            'user_id' => $userId,
            'action' => 'stock_adjustment.rejected',
            'module' => 'inventory',
            'record_type' => StockAdjustment::class,
            'record_id' => $adjustment->id,
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'created_at' => now(),
        ]);

        return $adjustment;
    }

    /**
     * Apply adjustment and execute atomic batch stock updates & movements.
     */
    public function applyAdjustment(StockAdjustment $adjustment, int $userId): StockAdjustment
    {
        return DB::transaction(function () use ($adjustment, $userId) {
            // 1. Lock adjustment row for update
            $locked = StockAdjustment::where('id', $adjustment->id)->lockForUpdate()->firstOrFail();

            // 2. Double-apply protection (Requirement 19, 81)
            if ($locked->isApplied()) {
                throw ValidationException::withMessages([
                    'status' => "Stock adjustment #{$locked->adjustment_number} has already been applied.",
                ]);
            }

            if (!in_array($locked->status, ['draft', 'approved', 'pending_approval'])) {
                throw ValidationException::withMessages([
                    'status' => "Stock adjustment cannot be applied in status: {$locked->status}.",
                ]);
            }

            $type = $locked->adjustment_type; // increase | decrease

            // 3. Process each line item under lock
            foreach ($locked->items as $item) {
                $batch = MedicineBatch::where('id', $item->batch_id)->lockForUpdate()->firstOrFail();
                $baseQty = (float) $item->base_quantity;

                if ($type === 'decrease') {
                    if ((float) $batch->available_quantity < $baseQty) {
                        throw ValidationException::withMessages([
                            'items' => "Insufficient stock in batch {$batch->batch_number} for {$item->medicine->name}. Current: {$batch->available_quantity}, requested adjustment: {$baseQty}.",
                        ]);
                    }

                    $batch->available_quantity = max(0.0, round((float) $batch->available_quantity - $baseQty, 4));
                    if ($batch->available_quantity <= 0.0001) {
                        $batch->status = BatchStatus::DEPLETED;
                    }
                    $batch->save();

                    StockMovement::create([
                        'medicine_id' => $item->medicine_id,
                        'batch_id' => $batch->id,
                        'unit_id' => $item->unit_id,
                        'movement_type' => StockMovementType::ADJUSTMENT_DECREASE,
                        'reference_type' => StockAdjustmentItem::class,
                        'reference_id' => $item->id,
                        'quantity_in' => 0.00,
                        'quantity_out' => $baseQty,
                        'base_quantity' => -$baseQty,
                        'balance_after' => (float) $batch->available_quantity,
                        'unit_cost' => (float) $item->unit_cost,
                        'total_cost' => (float) $item->subtotal,
                        'reason' => "Stock Adjustment Out #{$locked->adjustment_number}: " . ($item->reason ?? $locked->reason),
                        'user_id' => $userId,
                        'created_at' => now(),
                    ]);
                } else {
                    // Increase
                    $batch->available_quantity = round((float) $batch->available_quantity + $baseQty, 4);
                    if ($batch->status === BatchStatus::DEPLETED && $batch->available_quantity > 0) {
                        $batch->status = BatchStatus::ACTIVE;
                    }
                    $batch->save();

                    StockMovement::create([
                        'medicine_id' => $item->medicine_id,
                        'batch_id' => $batch->id,
                        'unit_id' => $item->unit_id,
                        'movement_type' => StockMovementType::ADJUSTMENT_INCREASE,
                        'reference_type' => StockAdjustmentItem::class,
                        'reference_id' => $item->id,
                        'quantity_in' => $baseQty,
                        'quantity_out' => 0.00,
                        'base_quantity' => $baseQty,
                        'balance_after' => (float) $batch->available_quantity,
                        'unit_cost' => (float) $item->unit_cost,
                        'total_cost' => (float) $item->subtotal,
                        'reason' => "Stock Adjustment In #{$locked->adjustment_number}: " . ($item->reason ?? $locked->reason),
                        'user_id' => $userId,
                        'created_at' => now(),
                    ]);
                }
            }

            // 4. Update status and metadata
            $locked->status = 'applied';
            $locked->applied_by = $userId;
            $locked->applied_at = now();
            if (!$locked->approved_by) {
                $locked->approved_by = $userId;
                $locked->approved_at = now();
            }
            $locked->save();

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'stock_adjustment.applied',
                'module' => 'inventory',
                'record_type' => StockAdjustment::class,
                'record_id' => $locked->id,
                'ip_address' => request()->ip() ?? '127.0.0.1',
                'created_at' => now(),
            ]);

            return $locked;
        });
    }
}
