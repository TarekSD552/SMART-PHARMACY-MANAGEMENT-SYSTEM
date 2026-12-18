<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\StockMovementType;
use App\Models\AuditLog;
use App\Models\MedicineBatch;
use App\Models\MedicineRecall;
use App\Models\MedicineRecallItem;
use App\Models\SaleItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicineRecallService
{
    public function activateRecall(MedicineRecall $recall, int $userId): MedicineRecall
    {
        // Recall is already activated during creation or via this call
        if ($recall->status !== 'active') {
            $recall->status = 'active';
            $recall->save();
        }
        return $recall;
    }

    /**
     * Create and activate a regulatory or manufacturer medicine batch recall.
     */
    public function createRecall(array $data, int $userId): MedicineRecall
    {
        return DB::transaction(function () use ($data, $userId) {
            $batchIds = (array) ($data['batch_ids'] ?? []);
            if (empty($batchIds) && !empty($data['batch_id'])) {
                $batchIds = [(int) $data['batch_id']];
            }
            if (empty($batchIds)) {
                throw ValidationException::withMessages([
                    'batch_ids' => 'At least one medicine batch must be selected for the recall.',
                ]);
            }

            $recallNumber = MedicineRecall::generateRecallNumber();

            $recall = MedicineRecall::create([
                'recall_number' => $recallNumber,
                'recall_date' => $data['recall_date'] ?? now()->toDateString(),
                'reason' => trim($data['reason'] ?? 'Regulatory Recall'),
                'initiated_by' => trim($data['initiated_by'] ?? 'Manufacturer / Regulatory Authority'),
                'status' => 'active',
                'created_by' => $userId,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($batchIds as $batchId) {
                $batch = MedicineBatch::where('id', $batchId)->lockForUpdate()->firstOrFail();

                // Immediately block recalled batch from dispensary sales (Requirement 43, 90)
                $batch->is_recalled = true;
                $batch->is_blocked = true;
                $batch->status = BatchStatus::RECALLED;
                $batch->save();

                $recallItem = MedicineRecallItem::create([
                    'medicine_recall_id' => $recall->id,
                    'medicine_id' => $batch->medicine_id,
                    'batch_id' => $batch->id,
                    'recalled_quantity' => (float) $batch->available_quantity,
                    'status' => 'quarantined',
                    'notes' => "Quarantined upon recall {$recall->recall_number}",
                ]);

                StockMovement::create([
                    'medicine_id' => $batch->medicine_id,
                    'batch_id' => $batch->id,
                    'unit_id' => $batch->medicine->base_unit_id,
                    'movement_type' => StockMovementType::RECALL,
                    'reference_type' => MedicineRecallItem::class,
                    'reference_id' => $recallItem->id,
                    'quantity_in' => 0.00,
                    'quantity_out' => 0.00,
                    'base_quantity' => 0.00,
                    'balance_after' => (float) $batch->available_quantity,
                    'unit_cost' => (float) $batch->purchase_cost,
                    'total_cost' => 0.00,
                    'reason' => "Batch Quarantined under Recall #{$recall->recall_number}: {$recall->reason}",
                    'user_id' => $userId,
                    'created_at' => now(),
                ]);
            }

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'recall.activated',
                'module' => 'inventory',
                'record_type' => MedicineRecall::class,
                'record_id' => $recall->id,
                'ip_address' => request()->ip() ?? '127.0.0.1',
                'created_at' => now(),
            ]);

            return $recall;
        });
    }

    /**
     * Retrieve complete patient / customer traceability for recalled batches.
     * Uses Phase 4B batch allocation records to identify who purchased the batch.
     */
    public function getRecallTraceability(MedicineRecall $recall): array
    {
        $recall->loadMissing(['items.batch.medicine', 'items.batch.supplier']);
        $traceability = [];

        foreach ($recall->items as $item) {
            $batch = $item->batch;
            if (!$batch) continue;

            $salesQuery = SaleItem::where('batch_id', $batch->id)
                ->with(['sale.customer', 'sale.cashier', 'unit'])
                ->orderBy('created_at', 'desc')
                ->get();

            $totalSold = (float) $salesQuery->sum('base_quantity');
            $affectedCustomers = [];

            foreach ($salesQuery as $saleItem) {
                $sale = $saleItem->sale;
                $customer = $sale?->customer;

                $affectedCustomers[] = [
                    'sale_id' => $sale?->id,
                    'invoice_number' => $sale?->invoice_number ?? 'N/A',
                    'sale_date' => $sale?->sale_date?->format('Y-m-d H:i') ?? 'N/A',
                    'quantity_sold' => (float) $saleItem->quantity,
                    'unit_name' => $saleItem->unit->name ?? 'Unit',
                    'is_walk_in' => $customer === null || $customer->name === 'Walk-in Customer',
                    'customer_name' => $customer?->name ?? 'Walk-in Customer',
                    'customer_phone' => $customer?->phone ?? 'N/A',
                    'cashier_name' => $sale?->cashier?->name ?? 'Staff',
                ];
            }

            $traceability[] = [
                'batch_id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'medicine_name' => $batch->medicine->name,
                'supplier_name' => $batch->supplier->company_name ?? 'N/A',
                'current_stock' => (float) $batch->available_quantity,
                'total_units_sold' => $totalSold,
                'sales_count' => $salesQuery->count(),
                'affected_customers' => $affectedCustomers,
            ];
        }

        return $traceability;
    }

    /**
     * Resolve recall with explicit disposition per batch.
     */
    public function resolveRecall(MedicineRecall $recall, array $resolutions, int $userId): MedicineRecall
    {
        return DB::transaction(function () use ($recall, $resolutions, $userId) {
            $lockedRecall = MedicineRecall::where('id', $recall->id)->lockForUpdate()->firstOrFail();

            foreach ($lockedRecall->items as $item) {
                $batch = MedicineBatch::where('id', $item->batch_id)->lockForUpdate()->firstOrFail();
                $action = $resolutions[$item->id] ?? 'quarantined'; // released, quarantined, destroyed, returned_to_supplier

                if ($action === 'released') {
                    if (!$batch->expiry_date->isPast()) {
                        $batch->is_recalled = false;
                        $batch->is_blocked = false;
                        $batch->status = BatchStatus::ACTIVE;
                        $batch->save();
                    }
                    $item->status = 'quarantined'; // resolved release
                } elseif ($action === 'destroyed') {
                    $qty = (float) $batch->available_quantity;
                    $batch->available_quantity = 0.00;
                    $batch->status = BatchStatus::DEPLETED;
                    $batch->save();

                    StockMovement::create([
                        'medicine_id' => $batch->medicine_id,
                        'batch_id' => $batch->id,
                        'unit_id' => $batch->medicine->base_unit_id,
                        'movement_type' => StockMovementType::DISPOSAL,
                        'quantity_in' => 0.00,
                        'quantity_out' => $qty,
                        'base_quantity' => -$qty,
                        'balance_after' => 0.00,
                        'unit_cost' => (float) $batch->purchase_cost,
                        'total_cost' => round($qty * (float) $batch->purchase_cost, 2),
                        'reason' => "Destroyed post-recall #{$lockedRecall->recall_number}",
                        'user_id' => $userId,
                        'created_at' => now(),
                    ]);
                    $item->status = 'destroyed';
                } else {
                    // Keep quarantined/blocked
                    $batch->is_blocked = true;
                    $batch->save();
                    $item->status = 'quarantined';
                }

                $item->save();
            }

            $lockedRecall->status = 'resolved';
            $lockedRecall->save();

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'recall.resolved',
                'module' => 'inventory',
                'record_type' => MedicineRecall::class,
                'record_id' => $lockedRecall->id,
                'ip_address' => request()->ip() ?? '127.0.0.1',
                'created_at' => now(),
            ]);

            return $lockedRecall;
        });
    }
}
