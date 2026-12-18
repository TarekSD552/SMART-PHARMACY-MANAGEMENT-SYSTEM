<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class FefoAllocationService
{
    public function getAvailableBatches(int $medicineId): Collection
    {
        return $this->getSellableBatchesQuery($medicineId)->get();
    }

    /**
     * Get sellable batches query for a medicine enforcing all strict safety rules:
     * - NOT Expired (expiry_date > today and status != expired)
     * - NOT Recalled (is_recalled = false and status != recalled)
     * - NOT Blocked (is_blocked = false and status != blocked)
     * - Available quantity > 0 and status != depleted
     * - Ordered deterministically by: expiry_date ASC, created_at ASC, id ASC (Tie-breaker rule)
     */
    public function getSellableBatchesQuery(int $medicineId)
    {
        $today = Carbon::today();

        return MedicineBatch::query()
            ->where('medicine_id', $medicineId)
            ->where('available_quantity', '>', 0)
            ->where('is_blocked', false)
            ->where('is_recalled', false)
            ->whereNotIn('status', [BatchStatus::EXPIRED, BatchStatus::RECALLED, BatchStatus::DEPLETED, 'expired', 'recalled', 'depleted', 'blocked'])
            ->whereDate('expiry_date', '>', $today)
            ->orderBy('expiry_date', 'asc')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * Get total sellable stock (in base units) across all eligible non-expired, non-recalled batches.
     */
    public function getTotalSellableStock(Medicine $medicine): float
    {
        return (float) $this->getSellableBatchesQuery($medicine->id)->sum('available_quantity');
    }

    /**
     * Inspect eligible batches with near-expiry indicators for UI display and warnings.
     */
    public function getBatchesForMedicine(Medicine $medicine, int $daysThreshold = 90): array
    {
        $batches = $this->getSellableBatchesQuery($medicine->id)->get();
        $result = [];

        foreach ($batches as $batch) {
            $daysUntilExpiry = Carbon::today()->diffInDays($batch->expiry_date, false);
            $isNearExpiry = $daysUntilExpiry <= $daysThreshold;

            $result[] = [
                'id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'expiry_date' => $batch->expiry_date->format('Y-m-d'),
                'available_quantity' => (float) $batch->available_quantity,
                'purchase_cost' => (float) $batch->purchase_cost,
                'selling_price' => (float) $batch->selling_price,
                'is_near_expiry' => $isNearExpiry,
                'days_until_expiry' => $daysUntilExpiry,
            ];
        }

        return $result;
    }

    /**
     * Perform FEFO batch allocation with row-level pessimistic locking (lockForUpdate).
     *
     * @param Medicine $medicine
     * @param float $requestedBaseQty
     * @param int|null $manualBatchId
     * @param User|null $user
     * @return array Array of allocated chunks: [['batch' => MedicineBatch, 'allocated_base_qty' => float, 'unit_cost' => float]]
     * @throws ValidationException
     */
    public function allocateBatchesWithLock(
        Medicine $medicine,
        float $requestedBaseQty,
        ?int $manualBatchId = null,
        ?User $user = null
    ): array {
        $requestedBaseQty = round($requestedBaseQty, 4);

        if ($requestedBaseQty <= 0) {
            throw ValidationException::withMessages([
                'quantity' => "Requested quantity for '{$medicine->name}' must be strictly greater than zero.",
            ]);
        }

        $today = Carbon::today();

        // 1. Manual Batch Selection Override Flow
        if ($manualBatchId) {
            if ($user && method_exists($user, 'hasPermission') && !$user->hasPermission('pos.manual-batch') && !$user->isSuperAdmin()) {
                throw ValidationException::withMessages([
                    'batch_id' => 'You do not have permission to manually select medicine batches.',
                ]);
            }

            $manualBatch = MedicineBatch::where('id', $manualBatchId)
                ->where('medicine_id', $medicine->id)
                ->lockForUpdate()
                ->first();

            if (!$manualBatch) {
                throw ValidationException::withMessages([
                    'batch_id' => "Selected batch not found for medicine '{$medicine->name}'.",
                ]);
            }

            if ($manualBatch->is_blocked || $manualBatch->status === BatchStatus::DEPLETED || $manualBatch->status === 'blocked') {
                throw ValidationException::withMessages([
                    'batch_id' => "Selected batch '{$manualBatch->batch_number}' is blocked from sales.",
                ]);
            }

            if ($manualBatch->is_recalled || $manualBatch->status === BatchStatus::RECALLED || $manualBatch->status === 'recalled') {
                throw ValidationException::withMessages([
                    'batch_id' => "Selected batch '{$manualBatch->batch_number}' has been recalled and quarantined.",
                ]);
            }

            if ($manualBatch->expiry_date->lessThanOrEqualTo($today) || $manualBatch->status === BatchStatus::EXPIRED || $manualBatch->status === 'expired') {
                throw ValidationException::withMessages([
                    'batch_id' => "Selected batch '{$manualBatch->batch_number}' is expired ({$manualBatch->expiry_date->format('Y-m-d')}). Expired batches cannot be sold.",
                ]);
            }

            if ((float) $manualBatch->available_quantity < $requestedBaseQty) {
                throw ValidationException::withMessages([
                    'batch_id' => "Selected batch '{$manualBatch->batch_number}' has insufficient stock. Available: {$manualBatch->available_quantity}, Requested: {$requestedBaseQty}.",
                ]);
            }

            return [
                [
                    'batch' => $manualBatch,
                    'allocated_base_qty' => $requestedBaseQty,
                    'unit_cost' => (float) $manualBatch->purchase_cost,
                ]
            ];
        }

        // 2. Automatic FEFO Allocation Flow
        $eligibleBatches = MedicineBatch::where('medicine_id', $medicine->id)
            ->where('available_quantity', '>', 0)
            ->where('is_blocked', false)
            ->where('is_recalled', false)
            ->whereNotIn('status', [BatchStatus::EXPIRED, BatchStatus::RECALLED, BatchStatus::DEPLETED, 'expired', 'recalled', 'depleted', 'blocked'])
            ->whereDate('expiry_date', '>', $today)
            ->orderBy('expiry_date', 'asc')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        $totalAvailable = (float) $eligibleBatches->sum('available_quantity');

        if ($totalAvailable < $requestedBaseQty) {
            throw ValidationException::withMessages([
                'stock' => "Insufficient sellable stock for '{$medicine->name}'. Requested: {$requestedBaseQty} base units, Available: {$totalAvailable} base units.",
            ]);
        }

        $allocations = [];
        $remainingToAllocate = $requestedBaseQty;

        foreach ($eligibleBatches as $batch) {
            if ($remainingToAllocate <= 0.0001) {
                break;
            }

            $batchAvail = (float) $batch->available_quantity;
            $take = min($remainingToAllocate, $batchAvail);

            $allocations[] = [
                'batch' => $batch,
                'allocated_base_qty' => round($take, 4),
                'unit_cost' => (float) $batch->purchase_cost,
            ];

            $remainingToAllocate = round($remainingToAllocate - $take, 4);
        }

        if ($remainingToAllocate > 0.0001) {
            throw ValidationException::withMessages([
                'stock' => "Unable to fully allocate requested stock for '{$medicine->name}'. Remaining unallocated: {$remainingToAllocate} base units.",
            ]);
        }

        return $allocations;
    }
}
