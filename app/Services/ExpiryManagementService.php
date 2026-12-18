<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\StockMovementType;
use App\Models\AuditLog;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpiryManagementService
{
    /**
     * Get categorized expiry monitoring metrics and batch lists.
     */
    public function getExpiryOverview(): array
    {
        $today = Carbon::today();
        $thirtyDays = Carbon::today()->addDays(30);
        $ninetyDays = Carbon::today()->addDays(90);
        $oneEightyDays = Carbon::today()->addDays(180);

        // 1. Expired Batches
        $expired = MedicineBatch::where('available_quantity', '>', 0)
            ->where(function ($q) use ($today) {
                $q->whereDate('expiry_date', '<=', $today)
                  ->orWhere('status', 'expired');
            })
            ->with(['medicine.baseUnit', 'supplier'])
            ->orderBy('expiry_date', 'asc')
            ->get();

        // 2. Critical (<= 30 Days)
        $critical = MedicineBatch::where('available_quantity', '>', 0)
            ->where('is_recalled', false)
            ->whereDate('expiry_date', '>', $today)
            ->whereDate('expiry_date', '<=', $thirtyDays)
            ->with(['medicine.baseUnit', 'supplier'])
            ->orderBy('expiry_date', 'asc')
            ->get();

        // 3. Warning (31 - 90 Days)
        $warning = MedicineBatch::where('available_quantity', '>', 0)
            ->where('is_recalled', false)
            ->whereDate('expiry_date', '>', $thirtyDays)
            ->whereDate('expiry_date', '<=', $ninetyDays)
            ->with(['medicine.baseUnit', 'supplier'])
            ->orderBy('expiry_date', 'asc')
            ->get();

        // 4. Upcoming (91 - 180 Days)
        $upcoming = MedicineBatch::where('available_quantity', '>', 0)
            ->where('is_recalled', false)
            ->whereDate('expiry_date', '>', $ninetyDays)
            ->whereDate('expiry_date', '<=', $oneEightyDays)
            ->with(['medicine.baseUnit', 'supplier'])
            ->orderBy('expiry_date', 'asc')
            ->get();

        // Financial loss / risk valuations
        $confirmedLoss = (float) $expired->sum(fn($b) => (float)$b->available_quantity * (float)$b->purchase_cost);
        $criticalRisk = (float) $critical->sum(fn($b) => (float)$b->available_quantity * (float)$b->purchase_cost);
        $warningRisk = (float) $warning->sum(fn($b) => (float)$b->available_quantity * (float)$b->purchase_cost);
        $totalRisk = $criticalRisk + $warningRisk;

        return [
            'expired' => $expired,
            'critical' => $critical,
            'warning' => $warning,
            'upcoming' => $upcoming,
            'confirmed_loss' => round($confirmedLoss, 2),
            'critical_risk' => round($criticalRisk, 2),
            'warning_risk' => round($warningRisk, 2),
            'total_risk' => round($totalRisk, 2),
            'expired_count' => $expired->count(),
            'critical_count' => $critical->count(),
            'warning_count' => $warning->count(),
            'upcoming_count' => $upcoming->count(),
        ];
    }

    /**
     * Dispose / write off expired medicine stock.
     */
    public function disposeExpiredBatch(MedicineBatch $batch, float $quantity, string $disposalMethod, ?string $notes, int $userId): StockMovement
    {
        return DB::transaction(function () use ($batch, $quantity, $disposalMethod, $notes, $userId) {
            $locked = MedicineBatch::where('id', $batch->id)->lockForUpdate()->firstOrFail();

            if (!$locked->expiry_date->isPast() && $locked->status !== BatchStatus::EXPIRED) {
                throw ValidationException::withMessages([
                    'batch_id' => "Batch {$locked->batch_number} is not expired yet. Only expired batches can be processed through disposal.",
                ]);
            }

            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Disposal quantity must be greater than zero.',
                ]);
            }

            if ((float) $locked->available_quantity < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Cannot dispose {$quantity} units. Only {$locked->available_quantity} available in batch {$locked->batch_number}.",
                ]);
            }

            $locked->available_quantity = max(0.0, round((float) $locked->available_quantity - $quantity, 4));
            if ($locked->available_quantity <= 0.0001) {
                $locked->status = BatchStatus::DEPLETED;
            } else {
                $locked->status = BatchStatus::EXPIRED;
            }
            $locked->save();

            $unitCost = (float) $locked->purchase_cost;
            $totalCost = round($quantity * $unitCost, 2);

            $movement = StockMovement::create([
                'medicine_id' => $locked->medicine_id,
                'batch_id' => $locked->id,
                'unit_id' => $locked->medicine->base_unit_id,
                'movement_type' => StockMovementType::DISPOSAL,
                'quantity_in' => 0.00,
                'quantity_out' => $quantity,
                'base_quantity' => -$quantity,
                'balance_after' => (float) $locked->available_quantity,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'reason' => "Expired Stock Disposal ({$disposalMethod}): " . ($notes ?? 'Official disposal write-off'),
                'user_id' => $userId,
                'created_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'expired_stock.disposed',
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
