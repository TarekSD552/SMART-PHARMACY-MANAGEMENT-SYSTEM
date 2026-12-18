<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\StockMovementType;
use App\Models\AuditLog;
use App\Models\MedicineBatch;
use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockCountService
{
    public function startCountSession(array $data, int $userId): StockCount
    {
        return $this->createSession($data, $userId);
    }

    /**
     * Create and snapshot a new physical stock count session.
     */
    public function createSession(array $data, int $userId): StockCount
    {
        return DB::transaction(function () use ($data, $userId) {
            $scope = $data['scope'] ?? 'all'; // all, category, manufacturer, selected
            $scopeId = $data['scope_id'] ?? null;
            $countNumber = StockCount::generateCountNumber();

            // Query batches to snapshot
            $batchesQuery = MedicineBatch::with('medicine');

            if ($scope === 'category' && $scopeId) {
                $batchesQuery->whereHas('medicine', function ($q) use ($scopeId) {
                    $q->where('category_id', $scopeId);
                });
            } elseif ($scope === 'manufacturer' && $scopeId) {
                $batchesQuery->whereHas('medicine', function ($q) use ($scopeId) {
                    $q->where('manufacturer_id', $scopeId);
                });
            } elseif ($scope === 'selected' && !empty($data['medicine_ids'])) {
                $batchesQuery->whereIn('medicine_id', (array) $data['medicine_ids']);
            }

            $batches = $batchesQuery->get();

            if ($batches->isEmpty()) {
                throw ValidationException::withMessages([
                    'scope' => 'No medicine batches found for the selected count scope.',
                ]);
            }

            $count = StockCount::create([
                'count_number' => $countNumber,
                'count_date' => $data['count_date'] ?? now()->toDateString(),
                'scope' => $scope,
                'scope_id' => $scopeId,
                'counted_by' => $userId,
                'status' => 'in_progress',
                'notes' => $data['notes'] ?? 'Physical stocktake session',
            ]);

            foreach ($batches as $batch) {
                $systemQty = (float) $batch->available_quantity;
                StockCountItem::create([
                    'stock_count_id' => $count->id,
                    'medicine_id' => $batch->medicine_id,
                    'batch_id' => $batch->id,
                    'system_quantity' => $systemQty,
                    'physical_quantity' => $systemQty, // initial count matches snapshot
                    'difference_quantity' => 0.00,
                    'unit_cost' => (float) $batch->purchase_cost,
                    'difference_amount' => 0.00,
                    'notes' => null,
                ]);
            }

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'stock_count.created',
                'module' => 'inventory',
                'record_type' => StockCount::class,
                'record_id' => $count->id,
                'ip_address' => request()->ip() ?? '127.0.0.1',
                'created_at' => now(),
            ]);

            return $count;
        });
    }

    public function updatePhysicalCounts(StockCount $count, array $entries, ?int $userId = null): StockCount
    {
        return $this->updateCounts($count, $entries, $userId ?? $count->counted_by ?? 1);
    }

    /**
     * Update physical quantities entered by counting staff.
     */
    public function updateCounts(StockCount $count, array $entries, int $userId): StockCount
    {
        return DB::transaction(function () use ($count, $entries, $userId) {
            $totalGain = 0.0;
            $totalLoss = 0.0;

            foreach ($entries as $key => $row) {
                $itemId = $row['item_id'] ?? (is_numeric($key) ? $key : null);
                $physicalQty = (float) ($row['physical_quantity'] ?? 0);
                $notes = $row['notes'] ?? null;

                if (!$itemId) continue;

                $item = StockCountItem::where('id', $itemId)
                    ->where('stock_count_id', $count->id)
                    ->first();

                if (!$item) continue;

                $diffQty = round($physicalQty - (float) $item->system_quantity, 4);
                $diffAmt = round($diffQty * (float) $item->unit_cost, 2);

                $item->physical_quantity = $physicalQty;
                $item->difference_quantity = $diffQty;
                $item->difference_amount = $diffAmt;
                if ($notes) {
                    $item->notes = $notes;
                }
                $item->save();

                if ($diffAmt > 0) {
                    $totalGain += $diffAmt;
                } else {
                    $totalLoss += abs($diffAmt);
                }
            }

            $count->total_gain_amount = round($totalGain, 2);
            $count->total_loss_amount = round($totalLoss, 2);
            $count->net_difference_amount = round($totalGain - $totalLoss, 2);
            $count->save();

            return $count;
        });
    }

    /**
     * Submit physical count session for review and approval.
     */
    public function submitCount(StockCount $count, int $userId): StockCount
    {
        if (!in_array($count->status, ['draft', 'in_progress'])) {
            throw ValidationException::withMessages([
                'status' => 'Only in-progress counts can be submitted.',
            ]);
        }

        $count->status = 'submitted';
        $count->save();

        return $count;
    }

    /**
     * Approve stock count session.
     */
    public function approveCount(StockCount $count, int $userId): StockCount
    {
        $count->status = 'approved';
        $count->approved_by = $userId;
        $count->save();

        AuditLog::create([
            'user_id' => $userId,
            'action' => 'stock_count.approved',
            'module' => 'inventory',
            'record_type' => StockCount::class,
            'record_id' => $count->id,
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'created_at' => now(),
        ]);

        return $count;
    }

    /**
     * Apply stock count variances to inventory ledger and batch stock.
     */
    public function applyVariance(StockCount $count, int $userId): StockCount
    {
        return DB::transaction(function () use ($count, $userId) {
            $locked = StockCount::where('id', $count->id)->lockForUpdate()->firstOrFail();

            // Double-apply protection (Requirement 28, 85)
            if ($locked->isCompleted()) {
                throw ValidationException::withMessages([
                    'status' => "Stock count #{$locked->count_number} has already been applied.",
                ]);
            }

            foreach ($locked->items as $item) {
                $diff = (float) $item->difference_quantity;
                if (abs($diff) <= 0.0001) {
                    continue; // No discrepancy
                }

                $batch = MedicineBatch::where('id', $item->batch_id)->lockForUpdate()->firstOrFail();

                if ($diff > 0) {
                    // Physical Gain (Requirement 25, 83)
                    $gain = $diff;
                    $batch->available_quantity = round((float) $batch->available_quantity + $gain, 4);
                    if ($batch->status === BatchStatus::DEPLETED && $batch->available_quantity > 0) {
                        $batch->status = BatchStatus::ACTIVE;
                    }
                    $batch->save();

                    StockMovement::create([
                        'medicine_id' => $item->medicine_id,
                        'batch_id' => $batch->id,
                        'unit_id' => $batch->medicine->base_unit_id,
                        'movement_type' => StockMovementType::STOCK_COUNT_GAIN,
                        'reference_type' => StockCountItem::class,
                        'reference_id' => $item->id,
                        'quantity_in' => $gain,
                        'quantity_out' => 0.00,
                        'base_quantity' => $gain,
                        'balance_after' => (float) $batch->available_quantity,
                        'unit_cost' => (float) $item->unit_cost,
                        'total_cost' => (float) $item->difference_amount,
                        'reason' => "Physical Count Gain #{$locked->count_number}: Physical ({$item->physical_quantity}) > System ({$item->system_quantity})",
                        'user_id' => $userId,
                        'created_at' => now(),
                    ]);
                } else {
                    // Physical Loss (Requirement 26, 84)
                    $loss = abs($diff);
                    $batch->available_quantity = max(0.0, round((float) $batch->available_quantity - $loss, 4));
                    if ($batch->available_quantity <= 0.0001) {
                        $batch->status = BatchStatus::DEPLETED;
                    }
                    $batch->save();

                    StockMovement::create([
                        'medicine_id' => $item->medicine_id,
                        'batch_id' => $batch->id,
                        'unit_id' => $batch->medicine->base_unit_id,
                        'movement_type' => StockMovementType::STOCK_COUNT_LOSS,
                        'reference_type' => StockCountItem::class,
                        'reference_id' => $item->id,
                        'quantity_in' => 0.00,
                        'quantity_out' => $loss,
                        'base_quantity' => -$loss,
                        'balance_after' => (float) $batch->available_quantity,
                        'unit_cost' => (float) $item->unit_cost,
                        'total_cost' => abs((float) $item->difference_amount),
                        'reason' => "Physical Count Loss #{$locked->count_number}: Physical ({$item->physical_quantity}) < System ({$item->system_quantity})",
                        'user_id' => $userId,
                        'created_at' => now(),
                    ]);
                }
            }

            $locked->status = 'completed';
            $locked->applied_by = $userId;
            $locked->applied_at = now();
            if (!$locked->approved_by) {
                $locked->approved_by = $userId;
            }
            $locked->save();

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'stock_count.applied',
                'module' => 'inventory',
                'record_type' => StockCount::class,
                'record_id' => $locked->id,
                'ip_address' => request()->ip() ?? '127.0.0.1',
                'created_at' => now(),
            ]);

            return $locked;
        });
    }
}
