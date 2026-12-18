<?php

namespace App\Http\Controllers;

use App\Enums\BatchStatus;
use App\Enums\StockMovementType;
use App\Http\Requests\MedicineBatchRequest;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MedicineBatchController extends Controller
{
    public function store(MedicineBatchRequest $request, Medicine $medicine)
    {
        $validated = $request->validated();
        $validated['medicine_id'] = $medicine->id;
        $validated['created_by'] = Auth::id();
        $validated['is_blocked'] = $request->boolean('is_blocked');
        $validated['is_recalled'] = $request->boolean('is_recalled');

        $quantity = (float)$validated['quantity'];
        $validated['received_quantity'] = $quantity;
        $validated['available_quantity'] = $quantity;

        // Compute batch status
        $expiryDate = Carbon::parse($validated['expiry_date'])->startOfDay();
        $today = Carbon::today();
        $daysUntilExpiry = $today->diffInDays($expiryDate, false);

        if ($validated['is_recalled'] || $validated['is_blocked']) {
            $status = $validated['is_recalled'] ? BatchStatus::RECALLED : BatchStatus::BLOCKED;
        } elseif ($daysUntilExpiry < 0 || $expiryDate->isPast()) {
            $status = BatchStatus::EXPIRED;
        } elseif ($daysUntilExpiry <= 90) {
            $status = BatchStatus::NEAR_EXPIRY;
        } elseif ($quantity <= 0) {
            $status = BatchStatus::DEPLETED;
        } else {
            $status = BatchStatus::ACTIVE;
        }
        $validated['status'] = $status;

        $batch = DB::transaction(function () use ($validated, $medicine, $quantity) {
            $batch = MedicineBatch::create($validated);

            // If initial stock quantity is present, record atomic opening stock movement in ledger
            if ($quantity > 0) {
                // Calculate current total stock balance after this batch
                $previousBalance = (float)StockMovement::where('medicine_id', $medicine->id)->sum('base_quantity');
                $newBalance = $previousBalance + $quantity;

                StockMovement::create([
                    'medicine_id' => $medicine->id,
                    'batch_id' => $batch->id,
                    'unit_id' => $medicine->base_unit_id,
                    'movement_type' => StockMovementType::OPENING_STOCK,
                    'quantity_in' => $quantity,
                    'quantity_out' => 0.00,
                    'base_quantity' => $quantity,
                    'balance_after' => $newBalance,
                    'unit_cost' => $batch->purchase_cost,
                    'total_cost' => round($quantity * $batch->purchase_cost, 2),
                    'reason' => 'Initial / Opening Stock Entry',
                    'user_id' => Auth::id(),
                    'created_at' => now(),
                ]);
            }

            return $batch;
        });

        AuditService::log('create', 'inventory', $batch, null, $batch->toArray());

        $msg = "Batch '{$batch->batch_number}' added successfully with {$quantity} {$medicine->baseUnit->name} opening stock.";
        if ($batch->status === BatchStatus::EXPIRED) {
            $msg .= ' [Warning: Batch is already expired]';
        }

        return redirect()->route('medicines.show', ['medicine' => $medicine, 'tab' => 'batches'])
            ->with('success', $msg);
    }
}
