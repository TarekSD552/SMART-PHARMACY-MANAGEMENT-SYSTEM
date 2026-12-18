<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\PaymentStatus;
use App\Enums\PurchaseStatus;
use App\Enums\StockMovementType;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineUnitConversion;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(
        protected SupplierPaymentService $paymentService
    ) {}

    /**
     * Authoritative server-side recalculation of purchase totals and item lines.
     */
    public function calculateTotals(array $headerData, array $itemsData): array
    {
        $calculatedItems = [];
        $subtotal = 0.00;
        $totalItemsDiscount = 0.00;
        $totalItemsTax = 0.00;

        foreach ($itemsData as $item) {
            $qty = (float) ($item['quantity'] ?? 0);
            $unitCost = (float) ($item['unit_cost'] ?? 0);
            $freeQty = (float) ($item['free_quantity'] ?? 0);
            $discountPercent = (float) ($item['discount_percent'] ?? 0);
            $taxPercent = (float) ($item['tax_percent'] ?? 0);
            $sellingPrice = (float) ($item['selling_price'] ?? 0);
            $mrp = !empty($item['mrp']) ? (float) $item['mrp'] : null;

            $lineBase = round($qty * $unitCost, 2);
            $discountAmount = round($lineBase * ($discountPercent / 100), 2);
            $taxableBase = max(0.00, $lineBase - $discountAmount);
            $taxAmount = round($taxableBase * ($taxPercent / 100), 2);
            $lineTotal = round($taxableBase + $taxAmount, 2);

            $subtotal += $lineBase;
            $totalItemsDiscount += $discountAmount;
            $totalItemsTax += $taxAmount;

            $item['discount_amount'] = $discountAmount;
            $item['tax_amount'] = $taxAmount;
            $item['subtotal'] = $lineTotal;

            $calculatedItems[] = $item;
        }

        $headerDiscount = (float) ($headerData['discount_amount'] ?? 0);
        $headerTax = (float) ($headerData['tax_amount'] ?? 0);
        $shippingCost = (float) ($headerData['shipping_cost'] ?? 0);

        $finalDiscount = round($totalItemsDiscount + $headerDiscount, 2);
        $finalTax = round($totalItemsTax + $headerTax, 2);
        $grandTotal = round(max(0.00, ($subtotal - $finalDiscount) + $finalTax + $shippingCost), 2);

        $paidAmount = round((float) ($headerData['paid_amount'] ?? 0), 2);
        $paidAmount = min($paidAmount, $grandTotal);
        $dueAmount = round(max(0.00, $grandTotal - $paidAmount), 2);

        $paymentStatus = PaymentStatus::UNPAID;
        if ($dueAmount <= 0.0001 && $grandTotal > 0) {
            $paymentStatus = PaymentStatus::PAID;
        } elseif ($paidAmount > 0) {
            $paymentStatus = PaymentStatus::PARTIALLY_PAID;
        }

        return [
            'items' => $calculatedItems,
            'subtotal' => round($subtotal, 2),
            'discount_amount' => $finalDiscount,
            'tax_amount' => $finalTax,
            'shipping_cost' => round($shippingCost, 2),
            'grand_total' => $grandTotal,
            'paid_amount' => $paidAmount,
            'due_amount' => $dueAmount,
            'payment_status' => $paymentStatus,
        ];
    }

    /**
     * Create a new purchase in Draft status.
     * Draft purchases NEVER modify inventory batches, stock ledger, or supplier payable.
     */
    public function createDraft(array $data, int $userId): Purchase
    {
        $calculated = $this->calculateTotals($data, $data['items']);

        return DB::transaction(function () use ($data, $calculated, $userId) {
            $purchaseNumber = !empty($data['purchase_number'])
                ? $data['purchase_number']
                : Purchase::generatePurchaseNumber();

            $purchase = Purchase::create([
                'purchase_number' => $purchaseNumber,
                'invoice_number' => $data['invoice_number'] ?? null,
                'supplier_id' => $data['supplier_id'],
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'purchase_date' => $data['purchase_date'] ?? now()->toDateString(),
                'subtotal' => $calculated['subtotal'],
                'discount_amount' => $calculated['discount_amount'],
                'tax_amount' => $calculated['tax_amount'],
                'shipping_cost' => $calculated['shipping_cost'],
                'grand_total' => $calculated['grand_total'],
                'paid_amount' => 0.00, // Draft has no finalized payments
                'due_amount' => $calculated['grand_total'],
                'payment_status' => PaymentStatus::UNPAID,
                'status' => PurchaseStatus::DRAFT,
                'created_by' => $userId,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($calculated['items'] as $itemData) {
                $medicine = Medicine::findOrFail($itemData['medicine_id']);
                $unit = Unit::findOrFail($itemData['unit_id']);
                $conversionFactor = 0.0;
                try {
                    $conversionFactor = $this->resolveConversionFactor($medicine, $unit);
                } catch (ValidationException $e) {
                    $conversionFactor = 0.0;
                }

                $qty = (float) $itemData['quantity'];
                $freeQty = (float) ($itemData['free_quantity'] ?? 0);
                $baseQty = round(($qty + $freeQty) * $conversionFactor, 2);

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'medicine_id' => $medicine->id,
                    'unit_id' => $unit->id,
                    'batch_id' => null, // Not assigned yet in draft
                    'batch_number' => trim($itemData['batch_number']),
                    'manufacturing_date' => !empty($itemData['manufacturing_date']) ? $itemData['manufacturing_date'] : null,
                    'expiry_date' => $itemData['expiry_date'],
                    'quantity' => $qty,
                    'base_quantity' => $baseQty,
                    'free_quantity' => $freeQty,
                    'unit_cost' => $itemData['unit_cost'],
                    'selling_price' => $itemData['selling_price'],
                    'mrp' => $itemData['mrp'] ?? null,
                    'discount_percent' => $itemData['discount_percent'] ?? 0,
                    'discount_amount' => $itemData['discount_amount'] ?? 0,
                    'tax_percent' => $itemData['tax_percent'] ?? 0,
                    'tax_amount' => $itemData['tax_amount'] ?? 0,
                    'subtotal' => $itemData['subtotal'],
                ]);
            }

            AuditService::log('create', 'purchases', $purchase, null, $purchase->toArray());

            return $purchase;
        });
    }

    /**
     * Update an existing Draft purchase. Finalized purchases are strictly protected.
     */
    public function updateDraft(Purchase $purchase, array $data, int $userId): Purchase
    {
        if (!$purchase->canBeEdited()) {
            throw ValidationException::withMessages([
                'purchase' => 'Cannot edit a finalized or received purchase. History and inventory are locked.',
            ]);
        }

        $calculated = $this->calculateTotals($data, $data['items']);

        return DB::transaction(function () use ($purchase, $data, $calculated, $userId) {
            $oldValues = $purchase->toArray();

            $purchase->update([
                'invoice_number' => $data['invoice_number'] ?? null,
                'supplier_id' => $data['supplier_id'],
                'purchase_date' => $data['purchase_date'] ?? $purchase->purchase_date,
                'subtotal' => $calculated['subtotal'],
                'discount_amount' => $calculated['discount_amount'],
                'tax_amount' => $calculated['tax_amount'],
                'shipping_cost' => $calculated['shipping_cost'],
                'grand_total' => $calculated['grand_total'],
                'due_amount' => $calculated['grand_total'],
                'notes' => $data['notes'] ?? null,
            ]);

            // Re-create items
            $purchase->items()->delete();

            foreach ($calculated['items'] as $itemData) {
                $medicine = Medicine::findOrFail($itemData['medicine_id']);
                $unit = Unit::findOrFail($itemData['unit_id']);
                $conversionFactor = 0.0;
                try {
                    $conversionFactor = $this->resolveConversionFactor($medicine, $unit);
                } catch (ValidationException $e) {
                    $conversionFactor = 0.0;
                }

                $qty = (float) $itemData['quantity'];
                $freeQty = (float) ($itemData['free_quantity'] ?? 0);
                $baseQty = round(($qty + $freeQty) * $conversionFactor, 2);

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'medicine_id' => $medicine->id,
                    'unit_id' => $unit->id,
                    'batch_id' => null,
                    'batch_number' => trim($itemData['batch_number']),
                    'manufacturing_date' => !empty($itemData['manufacturing_date']) ? $itemData['manufacturing_date'] : null,
                    'expiry_date' => $itemData['expiry_date'],
                    'quantity' => $qty,
                    'base_quantity' => $baseQty,
                    'free_quantity' => $freeQty,
                    'unit_cost' => $itemData['unit_cost'],
                    'selling_price' => $itemData['selling_price'],
                    'mrp' => $itemData['mrp'] ?? null,
                    'discount_percent' => $itemData['discount_percent'] ?? 0,
                    'discount_amount' => $itemData['discount_amount'] ?? 0,
                    'tax_percent' => $itemData['tax_percent'] ?? 0,
                    'tax_amount' => $itemData['tax_amount'] ?? 0,
                    'subtotal' => $itemData['subtotal'],
                ]);
            }

            AuditService::log('update', 'purchases', $purchase, $oldValues, $purchase->fresh()->toArray());

            return $purchase;
        });
    }

    /**
     * Delete an unconfirmed draft purchase. Finalized purchases cannot be casually deleted.
     */
    public function deleteDraft(Purchase $purchase, int $userId): bool
    {
        if (!$purchase->canBeDeleted()) {
            throw ValidationException::withMessages([
                'purchase' => 'Cannot delete a finalized or received purchase. Ordinary deletion is blocked.',
            ]);
        }

        return DB::transaction(function () use ($purchase) {
            $oldValues = $purchase->toArray();
            $purchase->items()->delete();
            $purchase->delete();

            AuditService::log('delete', 'purchases', $purchase, $oldValues, null);

            return true;
        });
    }

    /**
     * Confirms and receives purchase goods into active pharmacy inventory.
     * Atomic transaction guarantees batch creation/update, stock movement ledger entries,
     * supplier payable calculation, and optional account payment disbursements.
     */
    public function receivePurchase(Purchase $purchase, int $userId, ?array $paymentData = null): Purchase
    {
        return DB::transaction(function () use ($purchase, $userId, $paymentData) {
            // 1. Concurrency Row Lock & Idempotency / Double Receive Protection
            $lockedPurchase = Purchase::where('id', $purchase->id)->lockForUpdate()->firstOrFail();

            if (!$lockedPurchase->canBeReceived()) {
                throw ValidationException::withMessages([
                    'purchase' => 'This purchase has already been received. Duplicate receiving is strictly prohibited.',
                ]);
            }

            // 2. Validate Supplier
            $supplier = Supplier::where('id', $lockedPurchase->supplier_id)->lockForUpdate()->firstOrFail();
            if ($supplier->status !== 'active') {
                throw ValidationException::withMessages([
                    'supplier_id' => "Supplier '{$supplier->company_name}' is currently inactive. Inbound receiving blocked.",
                ]);
            }

            // 3. Process every purchase item with batch traceability & unit conversion
            $items = $lockedPurchase->items()->with(['medicine', 'unit'])->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Cannot receive a purchase with no medicine items.',
                ]);
            }

            $today = Carbon::today();

            foreach ($items as $item) {
                $medicine = Medicine::where('id', $item->medicine_id)->lockForUpdate()->firstOrFail();
                $unit = $item->unit;

                // Validate conversion factor
                $conversionFactor = $this->resolveConversionFactor($medicine, $unit);

                // Expiry validation: BLOCK receiving expired medicine by default
                $expiryDate = Carbon::parse($item->expiry_date)->startOfDay();
                if ($expiryDate->lessThanOrEqualTo($today)) {
                    throw ValidationException::withMessages([
                        'expiry_date' => "Cannot receive expired medicine '{$medicine->name}' (Batch: {$item->batch_number}, Expiry: {$item->expiry_date->format('Y-m-d')}). Receiving blocked.",
                    ]);
                }

                if ($item->manufacturing_date) {
                    $mfgDate = Carbon::parse($item->manufacturing_date)->startOfDay();
                    if ($mfgDate->greaterThan($expiryDate)) {
                        throw ValidationException::withMessages([
                            'manufacturing_date' => "Manufacturing date cannot be after expiry date for medicine '{$medicine->name}'.",
                        ]);
                    }
                }

                // Mathematical Base Quantity (including free/bonus goods)
                $effectiveQty = (float) $item->quantity + (float) $item->free_quantity;
                $baseQty = round($effectiveQty * $conversionFactor, 2);
                $item->base_quantity = $baseQty;

                // Cost per base unit (financial cost allocated over paid quantity)
                $costPerBaseUnit = round((float) $item->unit_cost / $conversionFactor, 4);
                $sellingPerBaseUnit = (float) $item->selling_price > 0
                    ? round((float) $item->selling_price / $conversionFactor, 4)
                    : round((float) $medicine->selling_price, 4);
                $mrpPerBaseUnit = !empty($item->mrp) && (float) $item->mrp > 0
                    ? round((float) $item->mrp / $conversionFactor, 4)
                    : (!empty($medicine->mrp) ? round((float) $medicine->mrp, 4) : null);

                // Batch handling: Check if same Medicine + Batch Number already exists
                $batch = MedicineBatch::where('medicine_id', $medicine->id)
                    ->where('batch_number', $item->batch_number)
                    ->lockForUpdate()
                    ->first();

                $daysUntilExpiry = $today->diffInDays($expiryDate, false);
                $batchStatus = $daysUntilExpiry <= 90 ? BatchStatus::NEAR_EXPIRY : BatchStatus::ACTIVE;

                if ($batch) {
                    // Update existing batch quantities
                    $batch->received_quantity += $baseQty;
                    $batch->available_quantity += $baseQty;
                    $batch->purchase_cost = $costPerBaseUnit;
                    $batch->selling_price = $sellingPerBaseUnit;
                    if ($mrpPerBaseUnit) {
                        $batch->mrp = $mrpPerBaseUnit;
                    }
                    if ($batch->available_quantity > 0 && $batch->status === BatchStatus::DEPLETED) {
                        $batch->status = $batchStatus;
                    }
                    $batch->save();
                } else {
                    // Create new batch record
                    $batch = MedicineBatch::create([
                        'medicine_id' => $medicine->id,
                        'supplier_id' => $supplier->id,
                        'batch_number' => $item->batch_number,
                        'manufacturing_date' => $item->manufacturing_date,
                        'expiry_date' => $item->expiry_date,
                        'purchase_cost' => $costPerBaseUnit,
                        'selling_price' => $sellingPerBaseUnit,
                        'mrp' => $mrpPerBaseUnit,
                        'received_quantity' => $baseQty,
                        'available_quantity' => $baseQty,
                        'status' => $batchStatus,
                        'created_by' => $userId,
                    ]);
                }

                $item->batch_id = $batch->id;
                $item->save();

                // 4. Create Stock Movement (Stock Ledger Audit Trail)
                $previousBalance = (float) StockMovement::where('medicine_id', $medicine->id)->sum('base_quantity');
                $newBalance = round($previousBalance + $baseQty, 2);

                StockMovement::create([
                    'medicine_id' => $medicine->id,
                    'batch_id' => $batch->id,
                    'unit_id' => $unit->id,
                    'movement_type' => StockMovementType::PURCHASE,
                    'reference_type' => PurchaseItem::class,
                    'reference_id' => $item->id,
                    'quantity_in' => $effectiveQty,
                    'quantity_out' => 0.00,
                    'base_quantity' => $baseQty,
                    'balance_after' => $newBalance,
                    'unit_cost' => $costPerBaseUnit,
                    'total_cost' => round((float)$item->quantity * (float)$item->unit_cost, 2), // Free goods are not billed
                    'reason' => "Purchase #{$lockedPurchase->purchase_number} inbound stock from {$supplier->company_name}",
                    'user_id' => $userId,
                    'created_at' => now(),
                ]);
            }

            // 5. Update Purchase Status & Timestamps
            $lockedPurchase->status = PurchaseStatus::RECEIVED;
            $lockedPurchase->received_by = $userId;
            $lockedPurchase->received_at = now();
            $lockedPurchase->due_amount = $lockedPurchase->grand_total; // Initial payable before payments
            $lockedPurchase->payment_status = PaymentStatus::UNPAID;
            $lockedPurchase->save();

            // 6. Record Payment if provided at receiving
            if ($paymentData && !empty($paymentData['amount']) && (float) $paymentData['amount'] > 0) {
                $paymentPayload = [
                    'supplier_id' => $supplier->id,
                    'purchase_id' => $lockedPurchase->id,
                    'payment_method_id' => $paymentData['payment_method_id'],
                    'account_id' => $paymentData['account_id'] ?? null,
                    'amount' => $paymentData['amount'],
                    'payment_date' => $paymentData['payment_date'] ?? now()->toDateString(),
                    'reference_no' => $paymentData['reference_no'] ?? null,
                    'notes' => $paymentData['notes'] ?? ("Initial payment for Purchase #" . $lockedPurchase->purchase_number),
                ];
                $this->paymentService->recordPayment($paymentPayload, $userId);
            }

            AuditService::log('receive', 'purchases', $lockedPurchase, null, $lockedPurchase->fresh()->toArray());

            return $lockedPurchase->fresh();
        });
    }

    /**
     * Resolve unit conversion factor safely.
     * Throws clear error if conversion is not configured; guesses are never made.
     */
    public function resolveConversionFactor(Medicine $medicine, Unit $unit): float
    {
        if ($unit->id === $medicine->base_unit_id) {
            return 1.0;
        }

        $conversion = MedicineUnitConversion::where('medicine_id', $medicine->id)
            ->where('unit_id', $unit->id)
            ->first();

        if (!$conversion || (float) $conversion->conversion_factor <= 0) {
            throw ValidationException::withMessages([
                'unit_id' => "Unit conversion is not configured for this medicine.",
            ]);
        }

        return (float) $conversion->conversion_factor;
    }
}
