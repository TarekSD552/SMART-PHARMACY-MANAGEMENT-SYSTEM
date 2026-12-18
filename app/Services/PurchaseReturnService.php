<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\PaymentStatus;
use App\Enums\PurchaseStatus;
use App\Enums\StockMovementType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\StockMovement;
use App\Models\SupplierRefund;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseReturnService
{
    /**
     * Get purchase items with already-returned, remaining returnable, and batch stock limits.
     */
    public function getReturnablePurchaseDetails(Purchase $purchase): array
    {
        $purchase->loadMissing(['supplier', 'items.medicine', 'items.batch', 'items.unit', 'returns.items']);

        $items = [];
        $totalPurchasedQty = 0;
        $totalReturnedQty = 0;

        foreach ($purchase->items as $item) {
            $alreadyReturned = (float) PurchaseReturnItem::where('purchase_item_id', $item->id)
                ->whereHas('purchaseReturn', function ($q) {
                    $q->whereIn('status', ['completed', 'approved']);
                })
                ->sum('quantity');

            $alreadyReturnedFree = (float) PurchaseReturnItem::where('purchase_item_id', $item->id)
                ->whereHas('purchaseReturn', function ($q) {
                    $q->whereIn('status', ['completed', 'approved']);
                })
                ->sum('free_quantity');

            $purchasedQty = (float) $item->quantity;
            $freeQty = (float) $item->free_quantity;
            $remainingPaid = max(0.0, round($purchasedQty - $alreadyReturned, 4));
            $remainingFree = max(0.0, round($freeQty - $alreadyReturnedFree, 4));

            $totalPurchasedQty += $purchasedQty;
            $totalReturnedQty += $alreadyReturned;

            $batch = $item->batch;
            $currentBatchStock = $batch ? (float) $batch->available_quantity : 0.0;
            $conversionFactor = $purchasedQty > 0 ? ((float) $item->base_quantity / $purchasedQty) : 1.0;

            // Physical returnable is capped by current batch stock
            $currentStockInUnits = $conversionFactor > 0 ? floor($currentBatchStock / $conversionFactor) : 0;
            $effectiveReturnablePaid = min($remainingPaid, $currentStockInUnits);

            $items[] = [
                'purchase_item_id' => $item->id,
                'medicine_id' => $item->medicine_id,
                'medicine_name' => $item->medicine->name,
                'generic_name' => $item->medicine->generic_name,
                'batch_id' => $item->batch_id,
                'batch_number' => $item->batch_number ?? $batch?->batch_number ?? 'N/A',
                'expiry_date' => $item->expiry_date?->format('Y-m-d') ?? $batch?->expiry_date?->format('Y-m-d') ?? 'N/A',
                'current_batch_stock' => $currentBatchStock,
                'unit_id' => $item->unit_id,
                'unit_name' => $item->unit->name,
                'purchased_quantity' => $purchasedQty,
                'free_quantity' => $freeQty,
                'already_returned' => $alreadyReturned,
                'already_returned_free' => $alreadyReturnedFree,
                'remaining_returnable_paid' => $remainingPaid,
                'remaining_returnable_free' => $remainingFree,
                'effective_returnable' => $effectiveReturnablePaid,
                'unit_cost' => (float) $item->unit_cost,
                'discount_amount' => (float) $item->discount_amount,
                'tax_amount' => (float) $item->tax_amount,
                'subtotal' => (float) $item->subtotal,
                'conversion_factor' => $conversionFactor,
            ];
        }

        return [
            'purchase' => $purchase,
            'items' => $items,
            'total_purchased_quantity' => $totalPurchasedQty,
            'total_returned_quantity' => $totalReturnedQty,
            'is_fully_returned' => $totalPurchasedQty > 0 && ($totalReturnedQty >= $totalPurchasedQty),
        ];
    }

    /**
     * Process and finalize a Purchase Return inside a concurrency-safe single DB transaction.
     */
    public function processReturn(Purchase $purchase, array $data, int $userId): PurchaseReturn
    {
        return DB::transaction(function () use ($purchase, $data, $userId) {
            // 1. Lock Purchase row for update
            $lockedPurchase = Purchase::where('id', $purchase->id)->lockForUpdate()->firstOrFail();

            if (!$lockedPurchase->isReceived()) {
                throw ValidationException::withMessages([
                    'purchase' => 'Only received purchases can be returned to suppliers.',
                ]);
            }

            if ($lockedPurchase->isFullyReturned()) {
                throw ValidationException::withMessages([
                    'purchase' => 'This purchase has already been fully returned.',
                ]);
            }

            $returnItemsInput = $data['items'] ?? [];
            if (empty($returnItemsInput)) {
                throw ValidationException::withMessages([
                    'items' => 'At least one item must be selected for purchase return.',
                ]);
            }

            $totalReturnAmount = 0.00;
            $preparedLines = [];

            // 2. Validate items, available batch stock, and return limits
            foreach ($returnItemsInput as $line) {
                $purchaseItemId = $line['purchase_item_id'] ?? null;
                $returnQty = (float) ($line['quantity'] ?? 0);
                $returnFreeQty = (float) ($line['free_quantity'] ?? 0);
                $reason = $line['reason'] ?? ($data['notes'] ?? 'Supplier Return');

                if ($returnQty <= 0 && $returnFreeQty <= 0) {
                    continue;
                }

                $purchaseItem = PurchaseItem::where('id', $purchaseItemId)
                    ->where('purchase_id', $lockedPurchase->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Check already-returned quantities under lock
                $alreadyReturned = (float) PurchaseReturnItem::where('purchase_item_id', $purchaseItem->id)
                    ->whereHas('purchaseReturn', function ($q) {
                        $q->whereIn('status', ['completed', 'approved']);
                    })
                    ->lockForUpdate()
                    ->sum('quantity');

                $alreadyReturnedFree = (float) PurchaseReturnItem::where('purchase_item_id', $purchaseItem->id)
                    ->whereHas('purchaseReturn', function ($q) {
                        $q->whereIn('status', ['completed', 'approved']);
                    })
                    ->lockForUpdate()
                    ->sum('free_quantity');

                $maxReturnablePaid = max(0.0, round((float) $purchaseItem->quantity - $alreadyReturned, 4));
                $maxReturnableFree = max(0.0, round((float) $purchaseItem->free_quantity - $alreadyReturnedFree, 4));

                if ($returnQty > $maxReturnablePaid + 0.0001) {
                    throw ValidationException::withMessages([
                        'items' => "Over-return rejected for {$purchaseItem->medicine->name}. Maximum returnable: {$maxReturnablePaid}, requested: {$returnQty}.",
                    ]);
                }

                if ($returnFreeQty > $maxReturnableFree + 0.0001) {
                    throw ValidationException::withMessages([
                        'items' => "Over-return rejected for free quantity of {$purchaseItem->medicine->name}. Maximum: {$maxReturnableFree}, requested: {$returnFreeQty}.",
                    ]);
                }

                // Check current available batch stock (Requirement 38, 86)
                $batch = MedicineBatch::where('id', $purchaseItem->batch_id)->lockForUpdate()->first();
                if (!$batch) {
                    throw ValidationException::withMessages([
                        'items' => "Original batch not found for item {$purchaseItem->medicine->name}.",
                    ]);
                }

                $conversionFactor = (float) $purchaseItem->quantity > 0
                    ? ((float) $purchaseItem->base_quantity / (float) $purchaseItem->quantity)
                    : 1.0;

                $totalUnitsToReturn = $returnQty + $returnFreeQty;
                $totalBaseToDeduct = round($totalUnitsToReturn * $conversionFactor, 4);

                if ((float) $batch->available_quantity < $totalBaseToDeduct) {
                    $availableUnits = floor((float) $batch->available_quantity / ($conversionFactor ?: 1));
                    throw ValidationException::withMessages([
                        'items' => "Insufficient stock in batch {$batch->batch_number} for {$purchaseItem->medicine->name}. Current batch stock: {$batch->available_quantity} base units (approx {$availableUnits} {$purchaseItem->unit->name}), requested: {$totalUnitsToReturn} {$purchaseItem->unit->name}.",
                    ]);
                }

                // Financial value: only paid quantity generates refund/payable reduction (Req 40, 89)
                $purchasedQty = (float) $purchaseItem->quantity;
                $ratio = $purchasedQty > 0 ? ($returnQty / $purchasedQty) : 0;
                $lineSubtotal = round($returnQty * (float) $purchaseItem->unit_cost, 2);
                $lineDiscount = round($ratio * (float) $purchaseItem->discount_amount, 2);
                $lineTax = round($ratio * (float) $purchaseItem->tax_amount, 2);
                $lineNet = round($lineSubtotal - $lineDiscount + $lineTax, 2);

                $totalReturnAmount += $lineNet;

                $preparedLines[] = [
                    'purchase_item' => $purchaseItem,
                    'batch' => $batch,
                    'quantity' => $returnQty,
                    'free_quantity' => $returnFreeQty,
                    'base_quantity' => $totalBaseToDeduct,
                    'unit_cost' => (float) $purchaseItem->unit_cost,
                    'discount_amount' => $lineDiscount,
                    'tax_amount' => $lineTax,
                    'subtotal' => $lineNet,
                    'reason' => $reason,
                ];
            }

            if (empty($preparedLines)) {
                throw ValidationException::withMessages([
                    'items' => 'Please enter a valid return quantity greater than zero.',
                ]);
            }

            $totalReturnAmount = round($totalReturnAmount, 2);

            // 3. Supplier Payable vs Supplier Refund Settlement (Requirements 42, 43, 44, 87, 88)
            $currentDue = (float) $lockedPurchase->due_amount;
            $dueAdjusted = 0.00;
            $refundAmount = 0.00;

            if ($currentDue > 0) {
                // Reduce payable first
                $dueAdjusted = min($currentDue, $totalReturnAmount);
                $refundAmount = round($totalReturnAmount - $dueAdjusted, 2);

                $newDue = max(0.00, round($currentDue - $dueAdjusted, 2));
                $lockedPurchase->due_amount = $newDue;
                $lockedPurchase->payment_status = $newDue <= 0.0001 ? PaymentStatus::PAID : PaymentStatus::PARTIALLY_PAID;
                $lockedPurchase->save();
            } else {
                // Fully paid purchase: entire return value is supplier refund receivable
                $dueAdjusted = 0.00;
                $refundAmount = $totalReturnAmount;
            }

            $refundStatus = $refundAmount > 0 ? (!empty($data['refund_received']) ? 'received' : 'pending') : 'none';

            // 4. Create PurchaseReturn Header
            $purchaseReturn = PurchaseReturn::create([
                'return_number' => PurchaseReturn::generateReturnNumber(),
                'purchase_id' => $lockedPurchase->id,
                'supplier_id' => $lockedPurchase->supplier_id,
                'return_date' => now()->toDateString(),
                'total_amount' => $totalReturnAmount,
                'due_adjusted' => $dueAdjusted,
                'refund_amount' => $refundAmount,
                'refund_status' => $refundStatus,
                'status' => 'completed',
                'created_by' => $userId,
                'approved_by' => $userId,
                'notes' => $data['notes'] ?? 'Supplier Purchase Return',
            ]);

            // 5. Create Return Items and Stock Movements (Stock Decrement from EXACT batch)
            foreach ($preparedLines as $line) {
                $pItem = $line['purchase_item'];
                $batch = $line['batch'];
                $baseDeduct = $line['base_quantity'];

                $returnItem = PurchaseReturnItem::create([
                    'purchase_return_id' => $purchaseReturn->id,
                    'purchase_item_id' => $pItem->id,
                    'medicine_id' => $pItem->medicine_id,
                    'batch_id' => $pItem->batch_id,
                    'unit_id' => $pItem->unit_id,
                    'quantity' => $line['quantity'],
                    'free_quantity' => $line['free_quantity'],
                    'base_quantity' => $baseDeduct,
                    'unit_cost' => $line['unit_cost'],
                    'discount_amount' => $line['discount_amount'],
                    'tax_amount' => $line['tax_amount'],
                    'subtotal' => $line['subtotal'],
                    'reason' => $line['reason'],
                ]);

                // Deduct exact batch stock
                $batch->available_quantity = max(0.00, round((float) $batch->available_quantity - $baseDeduct, 4));
                if ($batch->available_quantity <= 0.0001) {
                    $batch->status = BatchStatus::DEPLETED;
                }
                $batch->save();

                StockMovement::create([
                    'medicine_id' => $pItem->medicine_id,
                    'batch_id' => $pItem->batch_id,
                    'unit_id' => $pItem->unit_id,
                    'movement_type' => StockMovementType::PURCHASE_RETURN,
                    'reference_type' => PurchaseReturnItem::class,
                    'reference_id' => $returnItem->id,
                    'quantity_in' => 0.00,
                    'quantity_out' => $baseDeduct,
                    'base_quantity' => $baseDeduct,
                    'balance_after' => $batch->quantity,
                    'unit_cost' => $pItem->unit_cost,
                    'total_cost' => round($baseDeduct * (float) $pItem->unit_cost, 2),
                    'reason' => "Purchase Return {$purchaseReturn->return_number}: Returned {$returnItem->quantity} {$pItem->unit->name} to supplier {$lockedPurchase->supplier->company_name}",
                    'user_id' => $userId,
                    'created_at' => now(),
                ]);
            }

            // 6. Handle Immediate Supplier Refund Receipt if indicated
            if ($refundAmount > 0 && !empty($data['refund_received'])) {
                $paymentMethodId = $data['payment_method_id'] ?? null;
                $paymentMethod = $paymentMethodId ? PaymentMethod::find($paymentMethodId) : PaymentMethod::first();
                $accountId = $data['account_id'] ?? $paymentMethod?->account_id;
                $account = $accountId ? Account::where('id', $accountId)->lockForUpdate()->first() : null;

                if (!$account) {
                    $account = Account::where('is_active', true)->orderBy('id')->first();
                }

                $supplierRefund = SupplierRefund::create([
                    'refund_number' => SupplierRefund::generateRefundNumber(),
                    'purchase_return_id' => $purchaseReturn->id,
                    'supplier_id' => $lockedPurchase->supplier_id,
                    'payment_method_id' => $paymentMethod?->id ?? 1,
                    'account_id' => $account?->id,
                    'amount' => $refundAmount,
                    'refund_date' => now(),
                    'processed_by' => $userId,
                    'reference_number' => $data['reference_number'] ?? null,
                    'notes' => $data['refund_notes'] ?? "Supplier refund for Purchase Return #{$purchaseReturn->return_number}",
                ]);

                if ($account) {
                    $newBalance = round((float) $account->current_balance + $refundAmount, 2);

                    AccountTransaction::create([
                        'account_id' => $account->id,
                        'transaction_type' => TransactionType::CREDIT, // Credit represents inflow
                        'amount' => $refundAmount,
                        'balance_after' => $newBalance,
                        'reference_type' => SupplierRefund::class,
                        'reference_id' => $supplierRefund->id,
                        'description' => "Supplier refund for Purchase Return #{$purchaseReturn->return_number} from {$lockedPurchase->supplier->company_name}",
                        'transaction_date' => now(),
                        'created_by' => $userId,
                    ]);

                    $account->current_balance = $newBalance;
                    $account->save();
                }
            }

            // 7. Update Purchase Return Status
            $totalPurchased = (float) $lockedPurchase->items()->sum('quantity');
            $totalReturnedAll = (float) PurchaseReturnItem::whereIn('purchase_item_id', $lockedPurchase->items()->pluck('id'))
                ->whereHas('purchaseReturn', fn($q) => $q->where('status', 'completed'))
                ->sum('quantity');

            if ($totalReturnedAll >= $totalPurchased - 0.0001) {
                $lockedPurchase->return_status = 'fully_returned';
            } else {
                $lockedPurchase->return_status = 'partially_returned';
            }
            $lockedPurchase->save();

            // 8. Audit Log
            AuditService::log('create', 'purchase_returns', $purchaseReturn, null, $purchaseReturn->toArray());

            return $purchaseReturn;
        });
    }

    /**
     * Record a later supplier refund received for a completed purchase return.
     */
    public function recordSupplierRefund(PurchaseReturn $purchaseReturn, array $data, int $userId): SupplierRefund
    {
        return DB::transaction(function () use ($purchaseReturn, $data, $userId) {
            $lockedReturn = PurchaseReturn::where('id', $purchaseReturn->id)->lockForUpdate()->firstOrFail();

            $refundableBalance = (float) $lockedReturn->refund_amount;
            $alreadyReceived = (float) SupplierRefund::where('purchase_return_id', $lockedReturn->id)->sum('amount');
            $remainingRefundable = max(0.00, round($refundableBalance - $alreadyReceived, 2));

            $amount = round((float) ($data['amount'] ?? $remainingRefundable), 2);

            if ($amount <= 0 || $amount > $remainingRefundable + 0.0001) {
                throw ValidationException::withMessages([
                    'amount' => "Invalid refund amount. Maximum refundable: {$remainingRefundable}, requested: {$amount}.",
                ]);
            }

            $paymentMethodId = $data['payment_method_id'] ?? null;
            $paymentMethod = $paymentMethodId ? PaymentMethod::find($paymentMethodId) : PaymentMethod::first();
            $accountId = $data['account_id'] ?? $paymentMethod?->account_id;
            $account = $accountId ? Account::where('id', $accountId)->lockForUpdate()->first() : null;

            if (!$account) {
                $account = Account::where('is_active', true)->orderBy('id')->first();
            }

            $supplierRefund = SupplierRefund::create([
                'refund_number' => SupplierRefund::generateRefundNumber(),
                'purchase_return_id' => $lockedReturn->id,
                'supplier_id' => $lockedReturn->supplier_id,
                'payment_method_id' => $paymentMethod?->id ?? 1,
                'account_id' => $account?->id,
                'amount' => $amount,
                'refund_date' => now(),
                'processed_by' => $userId,
                'reference_number' => $data['reference_number'] ?? null,
                'notes' => $data['notes'] ?? "Supplier refund for Purchase Return #{$lockedReturn->return_number}",
            ]);

            if ($account) {
                $newBalance = round((float) $account->current_balance + $amount, 2);

                AccountTransaction::create([
                    'account_id' => $account->id,
                    'transaction_type' => TransactionType::CREDIT,
                    'amount' => $amount,
                    'balance_after' => $newBalance,
                    'reference_type' => SupplierRefund::class,
                    'reference_id' => $supplierRefund->id,
                    'description' => "Supplier refund for Purchase Return #{$lockedReturn->return_number} from {$lockedReturn->supplier->company_name}",
                    'transaction_date' => now(),
                    'created_by' => $userId,
                ]);

                $account->current_balance = $newBalance;
                $account->save();
            }

            $totalReceivedAfter = round($alreadyReceived + $amount, 2);
            if ($totalReceivedAfter >= $refundableBalance - 0.0001) {
                $lockedReturn->refund_status = 'received';
            } else {
                $lockedReturn->refund_status = 'partially_received';
            }
            $lockedReturn->save();

            AuditService::log('create', 'supplier_refunds', $supplierRefund, null, $supplierRefund->toArray());

            return $supplierRefund;
        });
    }
}
