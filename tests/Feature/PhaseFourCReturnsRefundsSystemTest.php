<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\PurchaseStatus;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Customer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Refund;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SupplierRefund;
use App\Models\Unit;
use App\Models\User;
use App\Services\CustomerLedgerService;
use App\Services\PurchaseReturnService;
use App\Services\SalesReturnService;
use App\Services\SupplierPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseFourCReturnsRefundsSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $staffUser;
    protected Account $cashAccount;
    protected PaymentMethod $cashMethod;
    protected Unit $pieceUnit;
    protected Unit $boxUnit;
    protected MedicineCategory $category;
    protected Customer $customer;
    protected Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->adminUser = User::where('email', 'superadmin@pharmacy.test')->firstOrFail();
        $this->staffUser = User::where('email', 'pharmacist@pharmacy.test')->firstOrFail();

        $this->cashAccount = Account::firstOrCreate(
            ['account_number' => 'ACC-CASH-TEST'],
            [
                'name' => 'Main Cash Drawer',
                'type' => 'cash',
                'opening_balance' => 50000.00,
                'current_balance' => 50000.00,
                'is_active' => true,
            ]
        );

        $this->cashMethod = PaymentMethod::firstOrCreate(
            ['code' => 'cash'],
            [
                'name' => 'Cash',
                'slug' => 'cash',
                'type' => 'cash',
                'account_id' => $this->cashAccount->id,
                'is_active' => true,
            ]
        );
        $this->cashMethod->account_id = $this->cashAccount->id;
        $this->cashMethod->save();

        $this->pieceUnit = Unit::firstOrCreate(['name' => 'Tablet'], ['short_name' => 'Tab', 'is_active' => true]);
        $this->boxUnit = Unit::firstOrCreate(['name' => 'Box'], ['short_name' => 'Box', 'is_active' => true]);
        $this->category = MedicineCategory::firstOrCreate(['name' => 'Analgesics'], ['slug' => 'analgesics', 'is_active' => true]);

        $this->customer = Customer::first() ?? Customer::create([
            'customer_code' => 'CUST-TEST-001',
            'name' => 'Jane Patient',
            'phone' => '01711223344',
            'credit_limit' => 20000.00,
            'opening_balance' => 0.00,
            'status' => 'active',
        ]);

        $this->supplier = Supplier::first() ?? Supplier::create([
            'supplier_code' => 'SUP-TEST-001',
            'company_name' => 'Acme Pharma Ltd',
            'phone' => '01811223344',
            'status' => 'active',
            'opening_balance' => 0.00,
        ]);
    }

    protected function createMedicineWithBatch(float $qty = 100.0, float $price = 10.0, float $cost = 6.0, ?string $expiry = null): array
    {
        $uid = uniqid();
        $medicine = Medicine::create([
            'name' => 'Paracetamol 500mg ' . $uid,
            'slug' => 'paracetamol-500mg-' . $uid,
            'sku' => 'SKU-' . $uid,
            'category_id' => $this->category->id,
            'base_unit_id' => $this->pieceUnit->id,
            'purchase_price' => $cost,
            'selling_price' => $price,
            'status' => 'active',
        ]);

        $batch = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'B-' . $uid,
            'expiry_date' => $expiry ?? now()->addYear()->toDateString(),
            'purchase_cost' => $cost,
            'selling_price' => $price,
            'received_quantity' => $qty,
            'available_quantity' => $qty,
            'status' => 'active',
        ]);

        return [$medicine, $batch];
    }

    protected function createCompletedSale(Medicine $medicine, MedicineBatch $batch, float $qty = 10.0, float $price = 10.0, float $paid = 100.0): Sale
    {
        $subtotal = round($qty * $price, 2);
        $due = max(0.0, round($subtotal - $paid, 2));

        $sale = Sale::create([
            'invoice_number' => Sale::generateInvoiceNumber(),
            'customer_id' => $this->customer->id,
            'cashier_id' => $this->adminUser->id,
            'sale_date' => now(),
            'subtotal' => $subtotal,
            'discount_amount' => 0.00,
            'tax_amount' => 0.00,
            'grand_total' => $subtotal,
            'paid_amount' => $paid,
            'due_amount' => $due,
            'payment_status' => $due <= 0 ? PaymentStatus::PAID : PaymentStatus::PARTIALLY_PAID,
            'status' => SaleStatus::COMPLETED,
            'return_status' => 'no_return',
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'unit_id' => $this->pieceUnit->id,
            'quantity' => $qty,
            'base_quantity' => $qty,
            'unit_price' => $price,
            'unit_cost' => (float)$batch->purchase_cost,
            'discount_amount' => 0.00,
            'tax_amount' => 0.00,
            'subtotal' => $subtotal,
            'profit_margin' => round(($price - (float)$batch->purchase_cost) * $qty, 2),
        ]);

        if ($paid > 0) {
            SalePayment::create([
                'sale_id' => $sale->id,
                'payment_method_id' => $this->cashMethod->id,
                'account_id' => $this->cashAccount->id,
                'amount' => $paid,
                'received_by' => $this->adminUser->id,
                'payment_date' => now(),
            ]);
        }

        return $sale;
    }

    /**
     * Requirement 73: Basic Sales Return
     * Original sale: 10 tablets. Return: 3. Return Qty = 3, Remaining = 7, Sellable stock +3 if Restock.
     */
    public function test_basic_sales_return_restocks_and_calculates_remaining()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(100, 10, 6);
        $sale = $this->createCompletedSale($medicine, $batch, 10, 10, 100);

        $initialBatchStock = (float) $batch->available_quantity;

        $service = app(SalesReturnService::class);
        $saleItem = $sale->items->first();

        $return = $service->processReturn($sale, [
            'reason' => 'Customer Changed Mind',
            'items' => [
                [
                    'sale_item_id' => $saleItem->id,
                    'return_quantity' => 3,
                    'disposition' => 'restock',
                ]
            ],
            'payment_method_id' => $this->cashMethod->id,
            'account_id' => $this->cashAccount->id,
        ], $this->adminUser->id);

        $this->assertEquals('completed', $return->status);
        $this->assertEquals(30.00, (float) $return->total_refund_amount);
        $this->assertEquals(30.00, (float) $return->refunded_amount);

        // Verify batch stock restored +3
        $batch->refresh();
        $this->assertEquals($initialBatchStock + 3, (float) $batch->available_quantity);

        // Verify remaining returnable is 7
        $details = $service->getReturnableSaleDetails($sale);
        $this->assertEquals(7.0, $details['items'][0]['remaining_returnable']);

        // Verify StockMovement SALES_RETURN created
        $this->assertDatabaseHas('stock_movements', [
            'movement_type' => StockMovementType::SALES_RETURN->value,
            'batch_id' => $batch->id,
            'quantity_in' => 3.00,
        ]);
    }

    /**
     * Requirement 74: Partial Returns
     * Original: 10. First Return: 3, Second Return: 4 -> total returned 7, remaining 3.
     */
    public function test_multiple_partial_returns()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(100, 10, 6);
        $sale = $this->createCompletedSale($medicine, $batch, 10, 10, 100);
        $saleItem = $sale->items->first();
        $service = app(SalesReturnService::class);

        // 1st partial return: 3
        $ret1 = $service->processReturn($sale, [
            'reason' => 'Partial 1',
            'items' => [['sale_item_id' => $saleItem->id, 'return_quantity' => 3, 'disposition' => 'restock']],
            'payment_method_id' => $this->cashMethod->id,
        ], $this->adminUser->id);

        $this->assertEquals(30.00, (float)$ret1->total_refund_amount);

        // 2nd partial return: 4
        $ret2 = $service->processReturn($sale, [
            'reason' => 'Partial 2',
            'items' => [['sale_item_id' => $saleItem->id, 'return_quantity' => 4, 'disposition' => 'restock']],
            'payment_method_id' => $this->cashMethod->id,
        ], $this->adminUser->id);

        $this->assertEquals(40.00, (float)$ret2->total_refund_amount);

        $details = $service->getReturnableSaleDetails($sale);
        $this->assertEquals(7.0, $details['total_returned_quantity']);
        $this->assertEquals(3.0, $details['items'][0]['remaining_returnable']);
        $this->assertFalse($details['is_fully_returned']);
    }

    /**
     * Requirement 75: Over-return Protection
     * Original: 10, Already returned: 6, Attempt: 5 -> REJECT.
     */
    public function test_over_return_is_strictly_rejected()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(100, 10, 6);
        $sale = $this->createCompletedSale($medicine, $batch, 10, 10, 100);
        $saleItem = $sale->items->first();
        $service = app(SalesReturnService::class);

        // Return 6
        $service->processReturn($sale, [
            'reason' => 'Return 6',
            'items' => [['sale_item_id' => $saleItem->id, 'return_quantity' => 6, 'disposition' => 'restock']],
            'payment_method_id' => $this->cashMethod->id,
        ], $this->adminUser->id);

        // Attempt to return 5 more (6 + 5 = 11 > 10) -> Expect Exception
        $this->expectException(ValidationException::class);

        $service->processReturn($sale, [
            'reason' => 'Return 5 more',
            'items' => [['sale_item_id' => $saleItem->id, 'return_quantity' => 5, 'disposition' => 'restock']],
            'payment_method_id' => $this->cashMethod->id,
        ], $this->adminUser->id);
    }

    /**
     * Requirement 76: Exact Batch Reversal
     * Multi-batch allocation: Batch A = 20, Batch B = 30.
     * When returning 20 from Batch A and 5 from Batch B, exact batches are restored.
     */
    public function test_exact_batch_reversal_without_arbitrary_allocation()
    {
        [$medicine, $batchA] = $this->createMedicineWithBatch(50, 10, 5);
        $batchB = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'BATCH-B-' . uniqid(),
            'expiry_date' => now()->addMonths(18)->toDateString(),
            'purchase_cost' => 7.00,
            'selling_price' => 10.00,
            'received_quantity' => 100.00,
            'available_quantity' => 100.00,
            'status' => 'active',
        ]);

        // Sale with two items tied to Batch A (20) and Batch B (30)
        $sale = Sale::create([
            'invoice_number' => Sale::generateInvoiceNumber(),
            'customer_id' => $this->customer->id,
            'cashier_id' => $this->adminUser->id,
            'sale_date' => now(),
            'subtotal' => 500.00,
            'grand_total' => 500.00,
            'paid_amount' => 500.00,
            'due_amount' => 0.00,
            'payment_status' => PaymentStatus::PAID,
            'status' => SaleStatus::COMPLETED,
        ]);

        $itemA = SaleItem::create([
            'sale_id' => $sale->id,
            'medicine_id' => $medicine->id,
            'batch_id' => $batchA->id,
            'unit_id' => $this->pieceUnit->id,
            'quantity' => 20,
            'base_quantity' => 20,
            'unit_price' => 10,
            'unit_cost' => 5,
            'subtotal' => 200,
            'profit_margin' => 100,
        ]);

        $itemB = SaleItem::create([
            'sale_id' => $sale->id,
            'medicine_id' => $medicine->id,
            'batch_id' => $batchB->id,
            'unit_id' => $this->pieceUnit->id,
            'quantity' => 30,
            'base_quantity' => 30,
            'unit_price' => 10,
            'unit_cost' => 7,
            'subtotal' => 300,
            'profit_margin' => 90,
        ]);

        $service = app(SalesReturnService::class);
        $service->processReturn($sale, [
            'reason' => 'Multi-batch return',
            'items' => [
                ['sale_item_id' => $itemA->id, 'return_quantity' => 20, 'disposition' => 'restock'],
                ['sale_item_id' => $itemB->id, 'return_quantity' => 5, 'disposition' => 'restock'],
            ],
            'payment_method_id' => $this->cashMethod->id,
        ], $this->adminUser->id);

        $batchA->refresh();
        $batchB->refresh();

        // Batch A had 50, restored +20 = 70
        $this->assertEquals(70.0, (float) $batchA->available_quantity);
        // Batch B had 100, restored +5 = 105
        $this->assertEquals(105.0, (float) $batchB->available_quantity);
    }

    /**
     * Requirement 77: Non-sellable Return (Damaged)
     * Return 5 damaged items: financial refund handled, sellable inventory is NOT increased.
     */
    public function test_non_sellable_damaged_return_does_not_increase_inventory()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(100, 10, 6);
        $sale = $this->createCompletedSale($medicine, $batch, 10, 10, 100);
        $saleItem = $sale->items->first();
        $service = app(SalesReturnService::class);

        $initialBatchStock = (float) $batch->available_quantity;

        $return = $service->processReturn($sale, [
            'reason' => 'Broken bottle on receipt',
            'items' => [
                ['sale_item_id' => $saleItem->id, 'return_quantity' => 5, 'disposition' => 'damaged']
            ],
            'payment_method_id' => $this->cashMethod->id,
        ], $this->adminUser->id);

        $batch->refresh();
        // Batch stock MUST NOT change!
        $this->assertEquals($initialBatchStock, (float) $batch->available_quantity);

        // Financial refund IS processed (5 * 10 = 50)
        $this->assertEquals(50.00, (float) $return->total_refund_amount);

        // Movement created with zero quantity_in
        $this->assertDatabaseHas('stock_movements', [
            'movement_type' => StockMovementType::DAMAGED->value,
            'quantity_in' => 0.00,
        ]);
    }

    /**
     * Requirement 78: Expired Return Batch
     * Return item from now-expired original batch -> do not restore to sellable stock.
     */
    public function test_expired_batch_return_is_not_restored_to_sellable_stock()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(100, 10, 6, now()->subDay()->toDateString());
        $sale = $this->createCompletedSale($medicine, $batch, 10, 10, 100);
        $saleItem = $sale->items->first();
        $service = app(SalesReturnService::class);

        $initialBatchStock = (float) $batch->available_quantity;

        // Cashier submits restock, but batch has expired!
        $return = $service->processReturn($sale, [
            'reason' => 'Expired medicine brought back',
            'items' => [
                ['sale_item_id' => $saleItem->id, 'return_quantity' => 4, 'disposition' => 'restock']
            ],
            'payment_method_id' => $this->cashMethod->id,
        ], $this->adminUser->id);

        $batch->refresh();
        // Must NOT increase sellable stock!
        $this->assertEquals($initialBatchStock, (float) $batch->available_quantity);

        // Item disposition forced to expired
        $this->assertDatabaseHas('sales_return_items', [
            'sales_return_id' => $return->id,
            'disposition' => 'expired',
        ]);
    }

    /**
     * Requirement 79: Due Reduction (Partial Paid Return)
     * Total: 1000, Paid: 600, Due: 400. Return: 300.
     * Expected: New Due = 100, Cash Refund = 0.
     */
    public function test_partial_paid_sale_return_reduces_due_first()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(100, 100, 60);
        // Total 1000, Paid 600, Due 400
        $sale = $this->createCompletedSale($medicine, $batch, 10, 100, 600);
        $saleItem = $sale->items->first();
        $service = app(SalesReturnService::class);

        // Return 3 tablets (value: 300)
        $return = $service->processReturn($sale, [
            'reason' => 'Partial return',
            'items' => [['sale_item_id' => $saleItem->id, 'return_quantity' => 3, 'disposition' => 'restock']],
        ], $this->adminUser->id);

        $this->assertEquals(300.00, (float) $return->total_refund_amount);
        $this->assertEquals(300.00, (float) $return->due_adjusted);
        $this->assertEquals(0.00, (float) $return->refunded_amount);

        $sale->refresh();
        $this->assertEquals(100.00, (float) $sale->due_amount);
        $this->assertEquals(PaymentStatus::PARTIALLY_PAID, $sale->payment_status);
    }

    /**
     * Requirement 80: Due + Cash Refund
     * Total: 1000, Paid: 800, Due: 200. Return: 300.
     * Expected: Due reduction = 200, Cash Refund = 100.
     */
    public function test_return_greater_than_due_reduces_due_and_refunds_excess()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(100, 100, 60);
        // Total 1000, Paid 800, Due 200
        $sale = $this->createCompletedSale($medicine, $batch, 10, 100, 800);
        $saleItem = $sale->items->first();
        $service = app(SalesReturnService::class);

        $initialCashBalance = (float) $this->cashAccount->current_balance;

        // Return 3 tablets (value: 300)
        $return = $service->processReturn($sale, [
            'reason' => 'Return 3 tablets',
            'items' => [['sale_item_id' => $saleItem->id, 'return_quantity' => 3, 'disposition' => 'restock']],
            'payment_method_id' => $this->cashMethod->id,
            'account_id' => $this->cashAccount->id,
        ], $this->adminUser->id);

        $this->assertEquals(300.00, (float) $return->total_refund_amount);
        $this->assertEquals(200.00, (float) $return->due_adjusted);
        $this->assertEquals(100.00, (float) $return->refunded_amount);

        $sale->refresh();
        $this->assertEquals(0.00, (float) $sale->due_amount);
        $this->assertEquals(PaymentStatus::PAID, $sale->payment_status);

        // Account outflow for the 100 cash refund
        $this->cashAccount->refresh();
        $this->assertEquals($initialCashBalance - 100, (float) $this->cashAccount->current_balance);
    }

    /**
     * Requirement 81: Fully Paid Sale Return
     * Paid: 1000, Due: 0. Return: 300 -> Cash refund = 300, correct account outflow.
     */
    public function test_fully_paid_sale_refunds_full_amount_with_account_outflow()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(100, 100, 60);
        $sale = $this->createCompletedSale($medicine, $batch, 10, 100, 1000);
        $saleItem = $sale->items->first();
        $service = app(SalesReturnService::class);

        $initialCashBalance = (float) $this->cashAccount->current_balance;

        $return = $service->processReturn($sale, [
            'reason' => 'Full return',
            'items' => [['sale_item_id' => $saleItem->id, 'return_quantity' => 3, 'disposition' => 'restock']],
            'payment_method_id' => $this->cashMethod->id,
            'account_id' => $this->cashAccount->id,
        ], $this->adminUser->id);

        $this->assertEquals(300.00, (float) $return->refunded_amount);

        // Outflow verification
        $this->cashAccount->refresh();
        $this->assertEquals($initialCashBalance - 300, (float) $this->cashAccount->current_balance);

        $this->assertDatabaseHas('account_transactions', [
            'account_id' => $this->cashAccount->id,
            'transaction_type' => TransactionType::DEBIT->value,
            'amount' => 300.00,
        ]);
    }

    /**
     * Requirement 82: Double Sales Return Protection
     */
    public function test_double_sales_return_protection()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(100, 10, 6);
        $sale = $this->createCompletedSale($medicine, $batch, 10, 10, 100);
        $saleItem = $sale->items->first();
        $service = app(SalesReturnService::class);

        // First return full quantity 10
        $service->processReturn($sale, [
            'reason' => 'First attempt',
            'items' => [['sale_item_id' => $saleItem->id, 'return_quantity' => 10, 'disposition' => 'restock']],
            'payment_method_id' => $this->cashMethod->id,
        ], $this->adminUser->id);

        $this->expectException(ValidationException::class);

        // Second attempt to return 10 again
        $service->processReturn($sale, [
            'reason' => 'Double attempt',
            'items' => [['sale_item_id' => $saleItem->id, 'return_quantity' => 10, 'disposition' => 'restock']],
            'payment_method_id' => $this->cashMethod->id,
        ], $this->adminUser->id);
    }

    /**
     * Requirement 83: Sales Return Transaction Rollback
     */
    public function test_sales_return_transaction_rollback_on_failure()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(100, 10, 6);
        $sale = $this->createCompletedSale($medicine, $batch, 10, 10, 100);
        $saleItem = $sale->items->first();

        $initialBatchStock = (float) $batch->available_quantity;
        $initialReturnCount = SalesReturn::count();

        // Simulate failure by passing invalid item ID along with valid item
        try {
            app(SalesReturnService::class)->processReturn($sale, [
                'reason' => 'Rollback Test',
                'items' => [
                    ['sale_item_id' => $saleItem->id, 'return_quantity' => 5, 'disposition' => 'restock'],
                    ['sale_item_id' => 999999, 'return_quantity' => 5, 'disposition' => 'restock'],
                ],
                'payment_method_id' => $this->cashMethod->id,
            ], $this->adminUser->id);
        } catch (\Throwable $e) {
            // Expected exception
        }

        $batch->refresh();
        $this->assertEquals($initialBatchStock, (float) $batch->available_quantity);
        $this->assertEquals($initialReturnCount, SalesReturn::count());
    }

    /**
     * Helper to create a received Purchase.
     */
    protected function createReceivedPurchase(Medicine $medicine, MedicineBatch $batch, float $qty = 100, float $freeQty = 0, float $unitCost = 5, float $paid = 200): Purchase
    {
        $subtotal = round($qty * $unitCost, 2);
        $due = max(0.0, round($subtotal - $paid, 2));

        $purchase = Purchase::create([
            'purchase_number' => Purchase::generatePurchaseNumber(),
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'subtotal' => $subtotal,
            'grand_total' => $subtotal,
            'paid_amount' => $paid,
            'due_amount' => $due,
            'payment_status' => $due <= 0 ? PaymentStatus::PAID : PaymentStatus::PARTIALLY_PAID,
            'status' => PurchaseStatus::RECEIVED,
            'return_status' => 'no_return',
            'created_by' => $this->adminUser->id,
            'received_by' => $this->adminUser->id,
            'received_at' => now(),
        ]);

        PurchaseItem::create([
            'purchase_id' => $purchase->id,
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'unit_id' => $this->pieceUnit->id,
            'batch_number' => $batch->batch_number,
            'expiry_date' => $batch->expiry_date,
            'quantity' => $qty,
            'base_quantity' => $qty,
            'free_quantity' => $freeQty,
            'unit_cost' => $unitCost,
            'selling_price' => 10.00,
            'subtotal' => $subtotal,
        ]);

        if ($paid > 0) {
            SupplierPayment::create([
                'payment_number' => 'SP-TEST-' . uniqid(),
                'supplier_id' => $this->supplier->id,
                'purchase_id' => $purchase->id,
                'payment_method_id' => $this->cashMethod->id,
                'account_id' => $this->cashAccount->id,
                'amount' => $paid,
                'payment_date' => now(),
                'paid_by' => $this->adminUser->id,
            ]);
        }

        return $purchase;
    }

    /**
     * Requirement 84: Basic Purchase Return
     * Original Purchase: 100 units, Available batch stock: 80, Return: 20 -> Batch stock -20, PURCHASE_RETURN movement.
     */
    public function test_purchase_return_deducts_exact_batch_stock()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(80, 10, 5);
        $purchase = $this->createReceivedPurchase($medicine, $batch, 100, 0, 5, 200);
        $pItem = $purchase->items->first();

        $service = app(PurchaseReturnService::class);
        $return = $service->processReturn($purchase, [
            'notes' => 'Damaged boxes on delivery',
            'items' => [
                ['purchase_item_id' => $pItem->id, 'quantity' => 20]
            ],
        ], $this->adminUser->id);

        $this->assertEquals(100.00, (float) $return->total_amount); // 20 * 5 = 100

        // Stock decreased: 80 - 20 = 60
        $batch->refresh();
        $this->assertEquals(60.00, (float) $batch->available_quantity);

        $this->assertDatabaseHas('stock_movements', [
            'movement_type' => StockMovementType::PURCHASE_RETURN->value,
            'batch_id' => $batch->id,
            'quantity_out' => 20.00,
        ]);
    }

    /**
     * Requirement 85: Purchase Over-return Protection
     * Original: 100, Already returned: 40, Attempt: 70 -> REJECT.
     */
    public function test_purchase_over_return_is_rejected()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(200, 10, 5);
        $purchase = $this->createReceivedPurchase($medicine, $batch, 100, 0, 5, 500);
        $pItem = $purchase->items->first();
        $service = app(PurchaseReturnService::class);

        // Return 40
        $service->processReturn($purchase, [
            'items' => [['purchase_item_id' => $pItem->id, 'quantity' => 40]],
        ], $this->adminUser->id);

        $this->expectException(ValidationException::class);

        // Attempt to return 70 (40 + 70 = 110 > 100)
        $service->processReturn($purchase, [
            'items' => [['purchase_item_id' => $pItem->id, 'quantity' => 70]],
        ], $this->adminUser->id);
    }

    /**
     * Requirement 86: Insufficient Current Batch Stock Protection
     * Original: 100, Current batch stock: 20, Attempt supplier return: 30 -> REJECT.
     */
    public function test_insufficient_current_batch_stock_blocks_supplier_return()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(20, 10, 5); // Only 20 physically in stock
        $purchase = $this->createReceivedPurchase($medicine, $batch, 100, 0, 5, 500);
        $pItem = $purchase->items->first();

        $this->expectException(ValidationException::class);

        app(PurchaseReturnService::class)->processReturn($purchase, [
            'items' => [['purchase_item_id' => $pItem->id, 'quantity' => 30]],
        ], $this->adminUser->id);
    }

    /**
     * Requirement 87: Purchase Return Payable Reduction
     * Purchase: Total 10,000, Paid 4,000, Due 6,000. Return: 2,000 -> New Due = 4,000.
     */
    public function test_purchase_return_reduces_supplier_payable_due()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(1000, 20, 10);
        $purchase = $this->createReceivedPurchase($medicine, $batch, 1000, 0, 10, 4000); // Total 10,000, Paid 4,000, Due 6,000
        $pItem = $purchase->items->first();

        // Return 200 units (value: 200 * 10 = 2,000)
        $return = app(PurchaseReturnService::class)->processReturn($purchase, [
            'items' => [['purchase_item_id' => $pItem->id, 'quantity' => 200]],
        ], $this->adminUser->id);

        $this->assertEquals(2000.00, (float) $return->total_amount);
        $this->assertEquals(2000.00, (float) $return->due_adjusted);
        $this->assertEquals(0.00, (float) $return->refund_amount);

        $purchase->refresh();
        $this->assertEquals(4000.00, (float) $purchase->due_amount);
    }

    /**
     * Requirement 88: Supplier Refund Inflow
     * Purchase fully paid: 10,000. Return: 2,000. Supplier refunds: 2,000 -> Account inflow.
     */
    public function test_supplier_refund_receipt_creates_account_inflow()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(1000, 20, 10);
        $purchase = $this->createReceivedPurchase($medicine, $batch, 1000, 0, 10, 10000); // Paid 10,000, Due 0
        $pItem = $purchase->items->first();

        $initialCashBalance = (float) $this->cashAccount->current_balance;

        // Return 200 units with immediate refund received
        $return = app(PurchaseReturnService::class)->processReturn($purchase, [
            'items' => [['purchase_item_id' => $pItem->id, 'quantity' => 200]],
            'refund_received' => true,
            'payment_method_id' => $this->cashMethod->id,
            'account_id' => $this->cashAccount->id,
        ], $this->adminUser->id);

        $this->assertEquals(2000.00, (float) $return->refund_amount);
        $this->assertEquals('received', $return->refund_status);

        // Account balance incremented (+2,000)
        $this->cashAccount->refresh();
        $this->assertEquals($initialCashBalance + 2000, (float) $this->cashAccount->current_balance);

        $this->assertDatabaseHas('account_transactions', [
            'account_id' => $this->cashAccount->id,
            'transaction_type' => TransactionType::CREDIT->value,
            'amount' => 2000.00,
        ]);
    }

    /**
     * Requirement 89: Free Quantity Return
     * 10 paid + 1 free box. Return free box -> stock decreases, financial value is 0.
     */
    public function test_free_quantity_return_deducts_stock_with_zero_financial_value()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(100, 20, 10);
        $purchase = $this->createReceivedPurchase($medicine, $batch, 10, 1, 10, 100);
        $pItem = $purchase->items->first();

        $initialStock = (float) $batch->available_quantity;

        $return = app(PurchaseReturnService::class)->processReturn($purchase, [
            'items' => [
                ['purchase_item_id' => $pItem->id, 'quantity' => 0, 'free_quantity' => 1]
            ],
        ], $this->adminUser->id);

        // Stock decreased by 1
        $batch->refresh();
        $this->assertEquals($initialStock - 1, (float) $batch->available_quantity);

        // Financial return value MUST be 0.00!
        $this->assertEquals(0.00, (float) $return->total_amount);
        $this->assertEquals(0.00, (float) $return->due_adjusted);
        $this->assertEquals(0.00, (float) $return->refund_amount);
    }

    /**
     * Requirement 53: Customer Ledger Integration
     */
    public function test_customer_ledger_reflects_returns_and_refunds()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(100, 100, 60);
        $sale = $this->createCompletedSale($medicine, $batch, 10, 100, 600); // 1000 total, 600 paid, 400 due
        $saleItem = $sale->items->first();

        // Return 300 (due adjusted 300)
        app(SalesReturnService::class)->processReturn($sale, [
            'reason' => 'Ledger check',
            'items' => [['sale_item_id' => $saleItem->id, 'return_quantity' => 3, 'disposition' => 'restock']],
        ], $this->adminUser->id);

        $ledger = app(CustomerLedgerService::class)->getCustomerLedger($this->customer);

        // Verify Sales Return entry exists in ledger
        $returnEntries = array_filter($ledger, fn($e) => $e['type'] === 'Sales Return');
        $this->assertNotEmpty($returnEntries);

        // Final running balance should be 100 (400 due - 300 return)
        $lastEntry = end($ledger);
        $this->assertEquals(100.00, (float) $lastEntry['balance']);
    }

    /**
     * Requirement 54: Supplier Ledger Integration
     */
    public function test_supplier_ledger_reflects_purchase_returns()
    {
        [$medicine, $batch] = $this->createMedicineWithBatch(1000, 20, 10);
        $purchase = $this->createReceivedPurchase($medicine, $batch, 100, 0, 10, 400); // 1000 total, 400 paid, 600 due
        $pItem = $purchase->items->first();

        // Return 20 units (200 value)
        app(PurchaseReturnService::class)->processReturn($purchase, [
            'items' => [['purchase_item_id' => $pItem->id, 'quantity' => 20]],
        ], $this->adminUser->id);

        $ledger = app(SupplierPaymentService::class)->getSupplierLedger($this->supplier);

        $returnEntries = array_filter($ledger, fn($e) => $e['type'] === 'Purchase Return');
        $this->assertNotEmpty($returnEntries);

        // Final balance: 600 initial due - 200 return = 400
        $lastEntry = end($ledger);
        $this->assertEquals(400.00, (float) $lastEntry['balance']);
    }

    /**
     * Requirement 91: Permissions & RBAC Enforcement
     */
    public function test_unauthorized_user_cannot_access_return_endpoints()
    {
        $guestRole = \App\Models\Role::firstOrCreate(['slug' => 'guest_user'], ['name' => 'Guest User', 'is_system' => false]);
        $unauthorized = User::factory()->create([
            'role_id' => $guestRole->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($unauthorized)->get(route('returns.sales.index'));
        $response->assertStatus(403);

        $response = $this->actingAs($unauthorized)->get(route('returns.purchases.index'));
        $response->assertStatus(403);

        $response = $this->actingAs($unauthorized)->post(route('returns.sales.store'), []);
        $response->assertStatus(403);
    }
}
