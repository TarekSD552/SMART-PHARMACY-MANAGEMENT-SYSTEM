<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\CashShift;
use App\Models\Customer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineUnitConversion;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosSaleService
{
    public function __construct(
        protected FefoAllocationService $fefoService,
        protected CustomerLedgerService $customerLedgerService
    ) {}

    /**
     * Resolve the conversion factor and validate unit eligibility for selling.
     */
    public function resolveSaleUnitConversion(Medicine $medicine, int $unitId): array
    {
        if ($medicine->base_unit_id === $unitId) {
            return [
                'conversion_factor' => 1.0,
                'unit_selling_price' => (float) $medicine->selling_price,
            ];
        }

        $conversion = MedicineUnitConversion::where('medicine_id', $medicine->id)
            ->where('unit_id', $unitId)
            ->first();

        if (!$conversion) {
            $unit = Unit::find($unitId);
            $unitName = $unit ? $unit->name : "Unit #{$unitId}";
            throw ValidationException::withMessages([
                'unit_id' => "The unit '{$unitName}' is not configured for medicine '{$medicine->name}'.",
            ]);
        }

        if (!$conversion->is_sale_unit) {
            $unit = Unit::find($unitId);
            $unitName = $unit ? $unit->name : "Unit #{$unitId}";
            throw ValidationException::withMessages([
                'unit_id' => "The unit '{$unitName}' is not enabled for sales for '{$medicine->name}'.",
            ]);
        }

        $factor = (float) $conversion->conversion_factor;
        if ($factor <= 0) {
            throw ValidationException::withMessages([
                'unit_id' => "Invalid conversion factor for unit on medicine '{$medicine->name}'.",
            ]);
        }

        $unitPrice = (float) $conversion->selling_price > 0
            ? (float) $conversion->selling_price
            : round((float) $medicine->selling_price * $factor, 2);

        return [
            'conversion_factor' => $factor,
            'unit_selling_price' => $unitPrice,
        ];
    }

    /**
     * Server-authoritative calculation of cart totals, item lines, discounts, taxes and payment totals.
     */
    public function calculateCart(array $data, ?User $user = null, bool $isHolding = false): array
    {
        $items = $data['items'] ?? [];
        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => 'Sale cart cannot be empty. Please add at least one medicine.',
            ]);
        }

        $subtotal = 0.00;
        $totalItemDiscounts = 0.00;
        $totalTax = 0.00;
        $calculatedItems = [];

        $hasDiscountPermission = $user ? ($user->isSuperAdmin() || (method_exists($user, 'hasPermission') && $user->hasPermission('pos.discount'))) : true;
        $hasPriceOverridePermission = $user ? ($user->isSuperAdmin() || (method_exists($user, 'hasPermission') && $user->hasPermission('pos.price-override'))) : true;

        foreach ($items as $index => $item) {
            $medicine = Medicine::findOrFail($item['medicine_id']);

            if ($medicine->status !== 'active') {
                throw ValidationException::withMessages([
                    "items.{$index}.medicine_id" => "Medicine '{$medicine->name}' is inactive and cannot be sold.",
                ]);
            }

            $unitId = (int) $item['unit_id'];
            $unit = Unit::findOrFail($unitId);
            $conversionData = $this->resolveSaleUnitConversion($medicine, $unitId);
            $conversionFactor = $conversionData['conversion_factor'];
            $standardUnitPrice = $conversionData['unit_selling_price'];

            $quantity = round((float) $item['quantity'], 4);
            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => "Sale quantity for '{$medicine->name}' must be strictly greater than zero.",
                ]);
            }

            // Price Override handling
            $unitPrice = $standardUnitPrice;
            if (isset($item['unit_price']) && is_numeric($item['unit_price'])) {
                $submittedPrice = round((float) $item['unit_price'], 2);
                if (abs($submittedPrice - $standardUnitPrice) > 0.01) {
                    if (!$hasPriceOverridePermission) {
                        // User lacks price override permission; revert to standard price
                        $unitPrice = $standardUnitPrice;
                    } else {
                        $unitPrice = $submittedPrice;
                    }
                }
            }

            $lineGross = round($unitPrice * $quantity, 2);

            // Item Discount
            $discountPercent = 0.00;
            $discountAmount = 0.00;
            if (!empty($item['discount_amount']) && (float) $item['discount_amount'] > 0) {
                if (!$hasDiscountPermission) {
                    throw ValidationException::withMessages([
                        "items.{$index}.discount_amount" => "You do not have permission to apply item discounts.",
                    ]);
                }
                $discountAmount = min($lineGross, round((float) $item['discount_amount'], 2));
                $discountPercent = $lineGross > 0 ? round(($discountAmount / $lineGross) * 100, 2) : 0.00;
            } elseif (!empty($item['discount_percent']) && (float) $item['discount_percent'] > 0) {
                if (!$hasDiscountPermission) {
                    throw ValidationException::withMessages([
                        "items.{$index}.discount_percent" => "You do not have permission to apply item discounts.",
                    ]);
                }
                $discountPercent = min(100.00, max(0.00, round((float) $item['discount_percent'], 2)));
                $discountAmount = round($lineGross * ($discountPercent / 100), 2);
            }

            $lineTaxable = max(0.00, $lineGross - $discountAmount);

            // Item Tax / VAT
            $taxPercent = 0.00;
            $taxAmount = 0.00;
            if ($medicine->is_taxable && (float) $medicine->tax_rate > 0) {
                $taxPercent = (float) $medicine->tax_rate;
                $taxAmount = round($lineTaxable * ($taxPercent / 100), 2);
            }

            $lineNet = round($lineGross - $discountAmount + $taxAmount, 2);

            $subtotal += $lineGross;
            $totalItemDiscounts += $discountAmount;
            $totalTax += $taxAmount;

            $baseQuantity = round($quantity * $conversionFactor, 4);

            $calculatedItems[] = [
                'medicine_id' => $medicine->id,
                'medicine' => $medicine,
                'unit_id' => $unit->id,
                'unit' => $unit,
                'batch_id' => !empty($item['batch_id']) ? (int) $item['batch_id'] : null,
                'quantity' => $quantity,
                'conversion_factor' => $conversionFactor,
                'base_quantity' => $baseQuantity,
                'unit_price' => $unitPrice,
                'standard_unit_price' => $standardUnitPrice,
                'line_gross' => $lineGross,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'tax_percent' => $taxPercent,
                'tax_amount' => $taxAmount,
                'subtotal' => $lineNet,
            ];
        }

        // Overall Cart / Order Discount
        $orderDiscountAmount = 0.00;
        $discountType = $data['discount_type'] ?? null;
        $submittedDiscount = (float) ($data['discount_amount'] ?? 0);

        if ($submittedDiscount > 0) {
            if (!$hasDiscountPermission) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'You do not have permission to apply sales discounts.',
                ]);
            }

            if ($discountType === 'percentage') {
                $pct = min(100.00, max(0.00, $submittedDiscount));
                $orderDiscountAmount = round(($subtotal - $totalItemDiscounts) * ($pct / 100), 2);
            } else {
                $orderDiscountAmount = min(max(0.00, $subtotal - $totalItemDiscounts), $submittedDiscount);
                $discountType = 'fixed';
            }
        }

        $totalDiscount = round($totalItemDiscounts + $orderDiscountAmount, 2);
        $grandTotal = max(0.00, round($subtotal - $totalDiscount + $totalTax, 2));

        // Customer Validation & Credit Limit
        $customerId = !empty($data['customer_id']) ? (int) $data['customer_id'] : null;
        $customer = null;
        if ($customerId) {
            $customer = Customer::findOrFail($customerId);
            if ($customer->status !== 'active') {
                throw ValidationException::withMessages([
                    'customer_id' => "Selected customer '{$customer->name}' is inactive.",
                ]);
            }
        }

        // Payments parsing & tender validation
        $rawPayments = $data['payments'] ?? [];
        $totalPaidTendered = 0.00;
        $parsedPayments = [];

        foreach ($rawPayments as $pIndex => $p) {
            $pAmount = round((float) ($p['amount'] ?? 0), 2);
            if ($pAmount <= 0) {
                continue;
            }
            $methodId = (int) ($p['payment_method_id'] ?? 0);
            $method = PaymentMethod::findOrFail($methodId);

            $totalPaidTendered += $pAmount;
            $parsedPayments[] = [
                'payment_method_id' => $method->id,
                'payment_method' => $method,
                'account_id' => !empty($p['account_id']) ? (int) $p['account_id'] : $method->account_id,
                'amount' => $pAmount,
                'transaction_reference' => $p['transaction_reference'] ?? $p['reference_no'] ?? null,
                'notes' => $p['notes'] ?? null,
            ];
        }

        // Change, Due & Payment Status calculations
        if ($totalPaidTendered >= $grandTotal) {
            $changeAmount = round($totalPaidTendered - $grandTotal, 2);
            $paidAmount = $grandTotal;
            $dueAmount = 0.00;
            $paymentStatus = PaymentStatus::PAID;
        } else {
            $changeAmount = 0.00;
            $paidAmount = round($totalPaidTendered, 2);
            $dueAmount = round($grandTotal - $paidAmount, 2);
            $paymentStatus = $paidAmount > 0.00 ? PaymentStatus::PARTIALLY_PAID : PaymentStatus::DUE;
        }

        // Walk-in Customer Due Rule (Requirement 26 & 90) - Only for checkout, not hold
        if (!$isHolding && $dueAmount > 0.00 && !$customer) {
            throw ValidationException::withMessages([
                'customer_id' => 'Due / credit sales are strictly prohibited for Walk-in customers. Please select or register a real customer to allow credit.',
            ]);
        }

        // Customer Credit Limit Check (Requirement 29 & 93) - Only for checkout, not hold
        if (!$isHolding && $customer && $dueAmount > 0.00) {
            $creditLimit = (float) $customer->credit_limit;
            if ($creditLimit > 0) {
                $existingDue = (float) $customer->outstanding_due;
                if (($existingDue + $dueAmount) > $creditLimit) {
                    $overAmount = round(($existingDue + $dueAmount) - $creditLimit, 2);
                    throw ValidationException::withMessages([
                        'credit_limit' => "Sale exceeds customer credit limit! Credit Limit: $" . number_format($creditLimit, 2) . ", Current Due: $" . number_format($existingDue, 2) . ", New Due: $" . number_format($dueAmount, 2) . ". Exceeded by $" . number_format($overAmount, 2) . ".",
                    ]);
                }
            }
        }

        return [
            'items' => $calculatedItems,
            'subtotal' => round($subtotal, 2),
            'discount_type' => $discountType,
            'discount_amount' => $totalDiscount,
            'order_discount' => $orderDiscountAmount,
            'item_discounts' => $totalItemDiscounts,
            'tax_amount' => round($totalTax, 2),
            'grand_total' => $grandTotal,
            'paid_amount' => $paidAmount,
            'due_amount' => $dueAmount,
            'change_amount' => $changeAmount,
            'total_tendered' => round($totalPaidTendered, 2),
            'payment_status' => $paymentStatus,
            'customer' => $customer,
            'payments' => $parsedPayments,
        ];
    }

    /**
     * Complete a Sale atomically inside a single DB transaction with FEFO,
     * concurrency locks, stock ledger deduction, payment tender, accounts integration, and audit logging.
     */
    public function completeSale(array $data, int $userId): Sale
    {
        $user = User::findOrFail($userId);

        // Double Submit / Idempotency Protection (Requirement 50 & 86)
        $idempotencyKey = $data['idempotency_key'] ?? null;
        if ($idempotencyKey) {
            $existingInvoice = Sale::where('invoice_number', $idempotencyKey)
                ->orWhere('notes', 'like', "%[IDEMPOTENCY:{$idempotencyKey}]%")
                ->first();

            if ($existingInvoice && $existingInvoice->isCompleted()) {
                return $existingInvoice;
            }
        }

        $lockKey = 'sale_checkout_lock_' . ($idempotencyKey ?: "user_{$userId}_" . md5(json_encode($data['items'] ?? [])));
        $lock = Cache::lock($lockKey, 15);

        if (!$lock->get()) {
            throw ValidationException::withMessages([
                'checkout' => 'A sale checkout request is already actively processing. Duplicate submission blocked.',
            ]);
        }

        try {
            return DB::transaction(function () use ($data, $user, $idempotencyKey) {
                // Authoritative calculation & validations
                $calculated = $this->calculateCart($data, $user);

                // Concurrency safe invoice number
                $invoiceNumber = Sale::generateInvoiceNumber();

                // Check active cash shift if cashier has one open
                $openShift = CashShift::where('user_id', $user->id)
                    ->where('status', 'open')
                    ->latest('opening_time')
                    ->first();

                $saleNotes = $data['notes'] ?? '';
                if ($idempotencyKey) {
                    $saleNotes = trim($saleNotes . " [IDEMPOTENCY:{$idempotencyKey}]");
                }
                if ($openShift) {
                    $saleNotes = trim($saleNotes . " [SHIFT:{$openShift->id}]");
                }

                // 1. Create completed Sale header
                $sale = Sale::create([
                    'invoice_number' => $invoiceNumber,
                    'customer_id' => $calculated['customer']?->id,
                    'cashier_id' => $user->id,
                    'prescription_id' => !empty($data['prescription_id']) ? (int) $data['prescription_id'] : null,
                    'sale_date' => !empty($data['sale_date']) ? Carbon::parse($data['sale_date']) : now(),
                    'subtotal' => $calculated['subtotal'],
                    'discount_type' => $calculated['discount_type'],
                    'discount_amount' => $calculated['discount_amount'],
                    'tax_amount' => $calculated['tax_amount'],
                    'rounding_adjustment' => 0.00,
                    'grand_total' => $calculated['grand_total'],
                    'paid_amount' => $calculated['paid_amount'],
                    'due_amount' => $calculated['due_amount'],
                    'change_amount' => $calculated['change_amount'],
                    'payment_status' => $calculated['payment_status'],
                    'status' => SaleStatus::COMPLETED,
                    'cash_shift_id' => $openShift?->id,
                    'notes' => $saleNotes ?: null,
                ]);

                // 2. Process each item: allocate batches via FEFO with row locks & deduct stock
                foreach ($calculated['items'] as $item) {
                    $medicine = Medicine::where('id', $item['medicine_id'])->lockForUpdate()->firstOrFail();
                    $unit = $item['unit'];
                    $baseQuantity = (float) $item['base_quantity'];
                    $manualBatchId = $item['batch_id'] ?? null;

                    // Allocate batches using FEFO
                    $allocations = $this->fefoService->allocateBatchesWithLock(
                        $medicine,
                        $baseQuantity,
                        $manualBatchId,
                        $user
                    );

                    // For each batch allocation chunk, create a SaleItem with exact historical purchase cost
                    $itemTotalQty = (float) $item['quantity'];

                    foreach ($allocations as $alloc) {
                        $batch = $alloc['batch'];
                        $chunkBaseQty = (float) $alloc['allocated_base_qty'];
                        $chunkFraction = $baseQuantity > 0 ? ($chunkBaseQty / $baseQuantity) : 1.0;
                        $chunkQty = round($itemTotalQty * $chunkFraction, 4);
                        $chunkSubtotal = round((float) $item['subtotal'] * $chunkFraction, 2);
                        $chunkDiscount = round((float) $item['discount_amount'] * $chunkFraction, 2);
                        $chunkTax = round((float) $item['tax_amount'] * $chunkFraction, 2);

                        $unitCost = (float) $batch->purchase_cost;
                        $totalCost = round($chunkBaseQty * $unitCost, 2);
                        $profitMargin = round($chunkSubtotal - $totalCost, 2);

                        // Create SaleItem preserving batch allocation & historical cost
                        $saleItem = SaleItem::create([
                            'sale_id' => $sale->id,
                            'medicine_id' => $medicine->id,
                            'batch_id' => $batch->id,
                            'unit_id' => $unit->id,
                            'quantity' => $chunkQty,
                            'base_quantity' => $chunkBaseQty,
                            'unit_price' => $item['unit_price'],
                            'unit_cost' => $unitCost,
                            'discount_percent' => $item['discount_percent'],
                            'discount_amount' => $chunkDiscount,
                            'tax_percent' => $item['tax_percent'],
                            'tax_amount' => $chunkTax,
                            'subtotal' => $chunkSubtotal,
                            'profit_margin' => $profitMargin,
                        ]);

                        // Stock Deduction from Batch
                        $newBatchQty = round((float) $batch->available_quantity - $chunkBaseQty, 4);
                        if ($newBatchQty < -0.0001) {
                            throw ValidationException::withMessages([
                                'stock' => "Concurrency conflict: Stock for batch '{$batch->batch_number}' went negative. Checkout aborted.",
                            ]);
                        }

                        $batch->available_quantity = max(0.00, $newBatchQty);
                        if ($batch->available_quantity <= 0.0001) {
                            $batch->status = BatchStatus::DEPLETED;
                        }
                        $batch->save();

                        // Stock Movement (Stock Ledger Audit Entry)
                        $previousBalance = (float) StockMovement::where('medicine_id', $medicine->id)->sum('base_quantity');
                        $newBalance = round($previousBalance - $chunkBaseQty, 2);

                        StockMovement::create([
                            'medicine_id' => $medicine->id,
                            'batch_id' => $batch->id,
                            'unit_id' => $unit->id,
                            'movement_type' => StockMovementType::SALE,
                            'reference_type' => SaleItem::class,
                            'reference_id' => $saleItem->id,
                            'quantity_in' => 0.00,
                            'quantity_out' => $chunkQty,
                            'base_quantity' => -$chunkBaseQty, // Outbound delta
                            'balance_after' => $newBalance,
                            'unit_cost' => $unitCost,
                            'total_cost' => $totalCost,
                            'reason' => "POS Sale Invoice #{$sale->invoice_number} (Batch: {$batch->batch_number})",
                            'user_id' => $user->id,
                            'created_at' => now(),
                        ]);
                    }
                }

                // 3. Process Payments (Supports Split Tenders)
                $paymentDate = $sale->sale_date;
                $effectivePaidRemaining = $calculated['paid_amount']; // We only disburse up to grand_total (excess was change)

                foreach ($calculated['payments'] as $pData) {
                    if ($effectivePaidRemaining <= 0) {
                        break;
                    }

                    $pAmount = min($effectivePaidRemaining, $pData['amount']);
                    $effectivePaidRemaining = round($effectivePaidRemaining - $pAmount, 2);

                    $paymentMethod = $pData['payment_method'];
                    $accountId = $pData['account_id'];

                    $account = null;
                    if ($accountId) {
                        $account = Account::where('id', $accountId)->lockForUpdate()->first();
                    }

                    $salePayment = SalePayment::create([
                        'sale_id' => $sale->id,
                        'payment_method_id' => $paymentMethod->id,
                        'account_id' => $account?->id,
                        'amount' => $pAmount,
                        'transaction_reference' => $pData['transaction_reference'],
                        'received_by' => $user->id,
                        'payment_date' => $paymentDate,
                        'notes' => $pData['notes'],
                    ]);

                    // Account Transaction Inflow (Credit)
                    if ($account) {
                        $balanceAfter = round((float) $account->current_balance + $pAmount, 2);

                        AccountTransaction::create([
                            'account_id' => $account->id,
                            'transaction_type' => TransactionType::CREDIT,
                            'amount' => $pAmount,
                            'balance_after' => $balanceAfter,
                            'reference_type' => SalePayment::class,
                            'reference_id' => $salePayment->id,
                            'description' => "POS Sale payment Invoice #{$sale->invoice_number} via {$paymentMethod->name}",
                            'transaction_date' => $paymentDate,
                            'created_by' => $user->id,
                        ]);

                        $account->current_balance = $balanceAfter;
                        $account->save();
                    }
                }

                // 3b. Award loyalty points on completed sale
                if ($sale->customer_id && $sale->status === SaleStatus::COMPLETED) {
                    \App\Services\LoyaltyService::earnPointsForSale($sale);
                }

                // 4. Audit Log
                AuditService::log('create', 'sales', $sale, null, $sale->toArray());

                return $sale;
            });
        } finally {
            $lock->release();
        }
    }

    /**
     * Put a cart on hold without deducting stock, creating payments, or modifying ledger.
     */
    public function holdSale(array $data, int $userId): Sale
    {
        $user = User::findOrFail($userId);
        $calculated = $this->calculateCart($data, $user, true);

        return DB::transaction(function () use ($data, $calculated, $user) {
            $invoiceNumber = Sale::generateInvoiceNumber();

            $sale = Sale::create([
                'invoice_number' => $invoiceNumber,
                'customer_id' => $calculated['customer']?->id,
                'cashier_id' => $user->id,
                'sale_date' => now(),
                'subtotal' => $calculated['subtotal'],
                'discount_type' => $calculated['discount_type'],
                'discount_amount' => $calculated['discount_amount'],
                'tax_amount' => $calculated['tax_amount'],
                'rounding_adjustment' => 0.00,
                'grand_total' => $calculated['grand_total'],
                'paid_amount' => 0.00,
                'due_amount' => $calculated['grand_total'],
                'change_amount' => 0.00,
                'payment_status' => PaymentStatus::DUE,
                'status' => SaleStatus::HELD,
                'notes' => $data['notes'] ?? 'Held Sale',
                'cart_payload' => $data,
                'held_at' => now(),
            ]);

            AuditService::log('create', 'sales', $sale, null, ['held' => true, 'invoice' => $sale->invoice_number]);

            return $sale;
        });
    }

    /**
     * Resume a held sale and prepare cart items with real-time stock and price revalidation.
     */
    public function resumeSale(Sale $sale): array
    {
        if (!$sale->canBeResumed()) {
            throw ValidationException::withMessages([
                'sale' => 'This sale cannot be resumed because its status is not Held.',
            ]);
        }

        $payload = $sale->cart_payload ?? [];
        $rawItems = $payload['items'] ?? [];
        $revalidatedItems = [];

        foreach ($rawItems as $item) {
            $medicine = Medicine::find($item['medicine_id']);
            if (!$medicine || $medicine->status !== 'active') {
                continue;
            }

            $unitId = (int) $item['unit_id'];
            $conversionData = $this->resolveSaleUnitConversion($medicine, $unitId);
            $conversionFactor = $conversionData['conversion_factor'];
            $currentPrice = $conversionData['unit_selling_price'];

            $qty = (float) $item['quantity'];
            $neededBaseQty = round($qty * $conversionFactor, 4);

            $availableSellable = $this->fefoService->getTotalSellableStock($medicine);

            $revalidatedItems[] = [
                'medicine_id' => $medicine->id,
                'name' => $medicine->name,
                'sku' => $medicine->sku,
                'barcode' => $medicine->barcode,
                'unit_id' => $unitId,
                'unit_name' => Unit::find($unitId)?->name ?? 'Unit',
                'quantity' => $qty,
                'unit_price' => $currentPrice,
                'discount_percent' => (float) ($item['discount_percent'] ?? 0),
                'discount_amount' => (float) ($item['discount_amount'] ?? 0),
                'tax_rate' => $medicine->is_taxable ? (float) $medicine->tax_rate : 0.00,
                'available_base_stock' => $availableSellable,
                'has_sufficient_stock' => $availableSellable >= $neededBaseQty,
            ];
        }

        return [
            'sale_id' => $sale->id,
            'invoice_number' => $sale->invoice_number,
            'customer_id' => $sale->customer_id,
            'customer' => $sale->customer,
            'notes' => $sale->notes,
            'items' => $revalidatedItems,
        ];
    }

    /**
     * Cancel a held sale without reversing inventory (since stock was never deducted).
     */
    public function cancelHeldSale(Sale $sale, int $userId): bool
    {
        if (!$sale->canBeCancelled()) {
            throw ValidationException::withMessages([
                'sale' => 'Only held sales can be cancelled from the POS.',
            ]);
        }

        return DB::transaction(function () use ($sale, $userId) {
            $oldValues = $sale->toArray();
            $sale->status = SaleStatus::CANCELLED;
            $sale->notes = trim(($sale->notes ?? '') . " [Cancelled by User #{$userId}]");
            $sale->save();

            AuditService::log('update', 'sales', $sale, $oldValues, $sale->fresh()->toArray());

            return true;
        });
    }
}
