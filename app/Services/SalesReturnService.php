<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesReturnService
{
    /**
     * Get sale items with already-returned, remaining returnable, and batch details.
     */
    public function getReturnableSaleDetails(Sale $sale): array
    {
        $sale->loadMissing(['customer', 'cashier', 'items.medicine.baseUnit', 'items.batch', 'items.unit', 'returns.items']);

        $items = [];
        $totalSoldQty = 0;
        $totalReturnedQty = 0;

        foreach ($sale->items as $item) {
            $alreadyReturned = (float) SalesReturnItem::where('sale_item_id', $item->id)
                ->whereHas('salesReturn', function ($q) {
                    $q->whereIn('status', ['completed', 'approved']);
                })
                ->sum('return_quantity');

            $soldQty = (float) $item->quantity;
            $remaining = max(0.0, round($soldQty - $alreadyReturned, 4));

            $totalSoldQty += $soldQty;
            $totalReturnedQty += $alreadyReturned;

            $batch = $item->batch;
            $isBatchExpired = $batch ? $batch->expiry_date->isPast() : false;
            $isBatchBlocked = $batch ? ($batch->is_recalled || $batch->is_blocked || $batch->status === BatchStatus::RECALLED || $batch->status === BatchStatus::EXPIRED) : false;

            $items[] = [
                'sale_item_id' => $item->id,
                'medicine_id' => $item->medicine_id,
                'medicine_name' => $item->medicine->name,
                'generic_name' => $item->medicine->generic_name,
                'batch_id' => $item->batch_id,
                'batch_number' => $batch?->batch_number ?? 'N/A',
                'expiry_date' => $batch?->expiry_date?->format('Y-m-d') ?? 'N/A',
                'is_expired' => $isBatchExpired,
                'is_blocked' => $isBatchBlocked,
                'unit_id' => $item->unit_id,
                'unit_name' => $item->unit->name,
                'sold_quantity' => $soldQty,
                'already_returned' => $alreadyReturned,
                'remaining_returnable' => $remaining,
                'unit_price' => (float) $item->unit_price,
                'unit_cost' => (float) $item->unit_cost,
                'discount_amount' => (float) $item->discount_amount,
                'tax_amount' => (float) $item->tax_amount,
                'subtotal' => (float) $item->subtotal,
                'conversion_factor' => $soldQty > 0 ? ((float) $item->base_quantity / $soldQty) : 1.0,
            ];
        }

        return [
            'sale' => $sale,
            'items' => $items,
            'total_sold_quantity' => $totalSoldQty,
            'total_returned_quantity' => $totalReturnedQty,
            'is_fully_returned' => $totalSoldQty > 0 && ($totalReturnedQty >= $totalSoldQty),
        ];
    }

    /**
     * Process and finalize a Sales Return inside a concurrency-safe single DB transaction.
     */
    public function processReturn(Sale $sale, array $data, int $userId): SalesReturn
    {
        return DB::transaction(function () use ($sale, $data, $userId) {
            // 1. Lock Sale row for update
            $lockedSale = Sale::where('id', $sale->id)->lockForUpdate()->firstOrFail();

            if (!$lockedSale->isCompleted()) {
                throw ValidationException::withMessages([
                    'sale' => 'Only completed sales can be returned.',
                ]);
            }

            if ($lockedSale->isFullyReturned()) {
                throw ValidationException::withMessages([
                    'sale' => 'This sale has already been fully returned.',
                ]);
            }

            $returnItemsInput = $data['items'] ?? [];
            if (empty($returnItemsInput)) {
                throw ValidationException::withMessages([
                    'items' => 'At least one item must be selected for return.',
                ]);
            }

            // 2. Validate quantities & recalculate return economics
            $totalSubtotal = 0.00;
            $totalTaxRefund = 0.00;
            $totalDiscountReversal = 0.00;
            $preparedLines = [];

            foreach ($returnItemsInput as $line) {
                $saleItemId = $line['sale_item_id'] ?? null;
                $returnQty = (float) ($line['return_quantity'] ?? 0);
                $disposition = trim($line['disposition'] ?? 'restock'); // restock, damaged, expired, quarantine, waste
                $lineReason = $line['reason'] ?? ($data['reason'] ?? 'Customer Return');

                if ($returnQty <= 0) {
                    continue; // Skip zero-quantity rows
                }

                $saleItem = SaleItem::where('id', $saleItemId)
                    ->where('sale_id', $lockedSale->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Compute already returned quantity under lock
                $alreadyReturned = (float) SalesReturnItem::where('sale_item_id', $saleItem->id)
                    ->whereHas('salesReturn', function ($q) {
                        $q->whereIn('status', ['completed', 'approved']);
                    })
                    ->lockForUpdate()
                    ->sum('return_quantity');

                $maxReturnable = max(0.0, round((float) $saleItem->quantity - $alreadyReturned, 4));

                if ($returnQty > $maxReturnable + 0.0001) {
                    throw ValidationException::withMessages([
                        'items' => "Over-return rejected for {$saleItem->medicine->name}. Maximum returnable: {$maxReturnable}, requested: {$returnQty}.",
                    ]);
                }

                // Batch status checks for restock disposition
                $batch = MedicineBatch::where('id', $saleItem->batch_id)->lockForUpdate()->first();
                if ($disposition === 'restock') {
                    if ($batch && $batch->expiry_date->isPast()) {
                        // Original batch expired since sale -> cannot restock to sellable inventory (Req 15, 78)
                        $disposition = 'expired';
                    } elseif ($batch && ($batch->is_recalled || $batch->is_blocked || $batch->status === BatchStatus::RECALLED || $batch->status === BatchStatus::EXPIRED)) {
                        // Batch recalled or blocked -> cannot restock to sellable inventory (Req 16)
                        $disposition = 'quarantine';
                    }
                }

                // Economics proportional to sold quantity
                $soldQty = (float) $saleItem->quantity;
                $ratio = $soldQty > 0 ? ($returnQty / $soldQty) : 0;
                $lineSubtotal = round($returnQty * (float) $saleItem->unit_price, 2);
                $lineDiscount = round($ratio * (float) $saleItem->discount_amount, 2);
                $lineTax = round($ratio * (float) $saleItem->tax_amount, 2);

                $conversionFactor = $soldQty > 0 ? ((float) $saleItem->base_quantity / $soldQty) : 1.0;
                $baseQty = round($returnQty * $conversionFactor, 4);

                $totalSubtotal += $lineSubtotal;
                $totalDiscountReversal += $lineDiscount;
                $totalTaxRefund += $lineTax;

                $preparedLines[] = [
                    'sale_item' => $saleItem,
                    'batch' => $batch,
                    'return_quantity' => $returnQty,
                    'base_quantity' => $baseQty,
                    'unit_price' => (float) $saleItem->unit_price,
                    'discount_amount' => $lineDiscount,
                    'tax_amount' => $lineTax,
                    'subtotal' => $lineSubtotal,
                    'disposition' => $disposition,
                    'reason' => $lineReason,
                ];
            }

            if (empty($preparedLines)) {
                throw ValidationException::withMessages([
                    'items' => 'Please enter a valid return quantity greater than zero.',
                ]);
            }

            $totalRefundAmount = round($totalSubtotal - $totalDiscountReversal + $totalTaxRefund, 2);

            // 3. Financial Settlement: Due Reduction vs Refund
            $currentDue = (float) $lockedSale->due_amount;
            $dueAdjusted = 0.00;
            $cashRefundAmount = 0.00;

            if ($currentDue > 0) {
                // Reduce Due first (Requirements 22, 23, 24, 79, 80)
                $dueAdjusted = min($currentDue, $totalRefundAmount);
                $cashRefundAmount = round($totalRefundAmount - $dueAdjusted, 2);

                $newDue = max(0.00, round($currentDue - $dueAdjusted, 2));
                $lockedSale->due_amount = $newDue;
                $lockedSale->payment_status = $newDue <= 0.0001 ? PaymentStatus::PAID : PaymentStatus::PARTIALLY_PAID;
                $lockedSale->save();
            } else {
                // Fully paid sale: total return value is eligible for refund (Requirements 21, 81)
                $dueAdjusted = 0.00;
                $cashRefundAmount = $totalRefundAmount;
            }

            // 4. Create SalesReturn Header
            $salesReturn = SalesReturn::create([
                'return_number' => SalesReturn::generateReturnNumber(),
                'sale_id' => $lockedSale->id,
                'customer_id' => $lockedSale->customer_id,
                'return_date' => now(),
                'subtotal' => $totalSubtotal,
                'tax_refund' => $totalTaxRefund,
                'total_refund_amount' => $totalRefundAmount,
                'due_adjusted' => $dueAdjusted,
                'refunded_amount' => $cashRefundAmount,
                'reason' => $data['reason'] ?? 'Customer Return',
                'status' => 'completed',
                'created_by' => $userId,
                'approved_by' => $userId,
                'notes' => $data['notes'] ?? null,
            ]);

            // 5. Create Return Items and Stock Movements
            foreach ($preparedLines as $line) {
                $saleItem = $line['sale_item'];
                $batch = $line['batch'];
                $baseQty = $line['base_quantity'];
                $disposition = $line['disposition'];

                $returnItem = SalesReturnItem::create([
                    'sales_return_id' => $salesReturn->id,
                    'sale_item_id' => $saleItem->id,
                    'medicine_id' => $saleItem->medicine_id,
                    'batch_id' => $saleItem->batch_id,
                    'unit_id' => $saleItem->unit_id,
                    'return_quantity' => $line['return_quantity'],
                    'base_quantity' => $baseQty,
                    'unit_price' => $line['unit_price'],
                    'discount_amount' => $line['discount_amount'],
                    'tax_amount' => $line['tax_amount'],
                    'subtotal' => $line['subtotal'],
                    'disposition' => $disposition,
                    'reason' => $line['reason'],
                ]);

                // Stock restoration only if disposition is 'restock' (Sellable)
                if ($disposition === 'restock' && $batch) {
                    $batch->available_quantity = round((float) $batch->available_quantity + $baseQty, 4);
                    if ($batch->status === BatchStatus::DEPLETED && $batch->available_quantity > 0) {
                        $batch->status = BatchStatus::ACTIVE;
                    }
                    $batch->save();

                    StockMovement::create([
                        'medicine_id' => $saleItem->medicine_id,
                        'batch_id' => $saleItem->batch_id,
                        'unit_id' => $saleItem->unit_id,
                        'movement_type' => StockMovementType::SALES_RETURN,
                        'reference_type' => SalesReturnItem::class,
                        'reference_id' => $returnItem->id,
                        'quantity_in' => $baseQty,
                        'quantity_out' => 0.00,
                        'base_quantity' => $baseQty,
                        'balance_after' => $batch->quantity,
                        'unit_cost' => $saleItem->unit_cost,
                        'total_cost' => round($baseQty * (float) $saleItem->unit_cost, 2),
                        'reason' => "Sales Return {$salesReturn->return_number}: Restocked {$returnItem->return_quantity} {$saleItem->unit->name} to batch {$batch->batch_number}",
                        'user_id' => $userId,
                        'created_at' => now(),
                    ]);
                } else {
                    // Non-sellable disposition (damaged/expired/waste): do NOT increase sellable inventory!
                    $movementType = match ($disposition) {
                        'damaged' => StockMovementType::DAMAGED,
                        'expired' => StockMovementType::EXPIRED,
                        default => StockMovementType::SALES_RETURN,
                    };

                    StockMovement::create([
                        'medicine_id' => $saleItem->medicine_id,
                        'batch_id' => $saleItem->batch_id,
                        'unit_id' => $saleItem->unit_id,
                        'movement_type' => $movementType,
                        'reference_type' => SalesReturnItem::class,
                        'reference_id' => $returnItem->id,
                        'quantity_in' => 0.00, // Zero sellable quantity in!
                        'quantity_out' => 0.00,
                        'base_quantity' => 0.00,
                        'balance_after' => $batch ? (float) $batch->quantity : 0.00,
                        'unit_cost' => $saleItem->unit_cost,
                        'total_cost' => 0.00,
                        'reason' => "Sales Return {$salesReturn->return_number}: Marked {$disposition} (non-sellable)",
                        'user_id' => $userId,
                        'created_at' => now(),
                    ]);
                }
            }

            // 6. Handle Cash / Digital Refund Outflow if applicable
            if ($cashRefundAmount > 0) {
                $paymentMethodId = $data['payment_method_id'] ?? null;
                $paymentMethod = $paymentMethodId ? PaymentMethod::find($paymentMethodId) : PaymentMethod::first();
                $accountId = $data['account_id'] ?? $paymentMethod?->account_id;
                $account = $accountId ? Account::where('id', $accountId)->lockForUpdate()->first() : null;

                if (!$account) {
                    $account = Account::where('is_active', true)->orderBy('id')->first();
                }

                $activeShift = \App\Models\CashShift::where('user_id', $userId)
                    ->where('status', 'open')
                    ->latest('opening_time')
                    ->first();

                $refund = Refund::create([
                    'sales_return_id' => $salesReturn->id,
                    'payment_method_id' => $paymentMethod?->id ?? 1,
                    'account_id' => $account?->id,
                    'amount' => $cashRefundAmount,
                    'refund_date' => now(),
                    'processed_by' => $userId,
                    'cash_shift_id' => $activeShift?->id,
                    'reference_number' => $data['reference_number'] ?? null,
                    'notes' => $data['refund_notes'] ?? "Refund for Sales Return #{$salesReturn->return_number}",
                ]);

                if ($account) {
                    $newBalance = round((float) $account->current_balance - $cashRefundAmount, 2);

                    AccountTransaction::create([
                        'account_id' => $account->id,
                        'transaction_type' => TransactionType::DEBIT, // Debit represents outflow
                        'amount' => $cashRefundAmount,
                        'balance_after' => $newBalance,
                        'reference_type' => Refund::class,
                        'reference_id' => $refund->id,
                        'description' => "Customer refund for Return #{$salesReturn->return_number} on Invoice #{$lockedSale->invoice_number}",
                        'transaction_date' => now(),
                        'created_by' => $userId,
                    ]);

                    $account->current_balance = $newBalance;
                    $account->save();
                }
            }

            // 7. Update Sale Return Status
            $totalSold = (float) $lockedSale->items()->sum('quantity');
            $totalReturnedAll = (float) SalesReturnItem::whereIn('sale_item_id', $lockedSale->items()->pluck('id'))
                ->whereHas('salesReturn', fn($q) => $q->where('status', 'completed'))
                ->sum('return_quantity');

            if ($totalReturnedAll >= $totalSold - 0.0001) {
                $lockedSale->return_status = 'fully_returned';
                $lockedSale->status = SaleStatus::RETURNED;
            } else {
                $lockedSale->return_status = 'partially_returned';
            }
            $lockedSale->save();

            // 7b. Reverse loyalty points for returned value if applicable
            if ($lockedSale->customer_id && (float) $salesReturn->refund_amount > 0) {
                \App\Services\LoyaltyService::reversePointsForReturn(
                    $lockedSale->customer_id,
                    (float) $salesReturn->refund_amount,
                    $lockedSale->id,
                    $salesReturn->return_number
                );
            }

            // 8. Audit Log
            AuditService::log('create', 'sales_returns', $salesReturn, null, $salesReturn->toArray());

            return $salesReturn;
        });
    }
}
