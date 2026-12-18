<?php

namespace Tests\Feature;

use App\Enums\BatchStatus;
use App\Enums\PaymentStatus;
use App\Enums\PurchaseStatus;
use App\Enums\StockMovementType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineUnitConversion;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\Unit;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\SupplierPaymentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseFourAPurchaseSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $cashier;
    protected User $inventoryStaff;
    protected Supplier $supplier;
    protected Medicine $medicine;
    protected Unit $tabletUnit;
    protected Unit $boxUnit;
    protected Unit $stripUnit;
    protected Unit $bottleUnit;
    protected Account $cashAccount;
    protected PaymentMethod $cashMethod;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'superadmin@pharmacy.test')->firstOrFail();
        $this->cashier = User::where('email', 'cashier@pharmacy.test')->firstOrFail();
        $this->inventoryStaff = User::where('role_id', function ($query) {
            $query->select('id')->from('roles')->where('slug', 'inventory_staff');
        })->first() ?? User::factory()->create(['role_id' => 6, 'status' => 'active']);

        $this->supplier = Supplier::firstOrCreate(
            ['company_name' => 'Square Pharmaceuticals Ltd'],
            [
                'supplier_code' => 'SUP-TEST-001',
                'phone' => '+1-555-0199',
                'email' => 'square@pharma.test',
                'opening_balance' => 0.00,
                'status' => 'active',
            ]
        );

        $this->tabletUnit = Unit::firstOrCreate(['name' => 'Tablet'], ['symbol' => 'tab', 'is_active' => true]);
        $this->boxUnit = Unit::firstOrCreate(['name' => 'Box'], ['symbol' => 'box', 'is_active' => true]);
        $this->stripUnit = Unit::firstOrCreate(['name' => 'Strip'], ['symbol' => 'str', 'is_active' => true]);
        $this->bottleUnit = Unit::firstOrCreate(['name' => 'Bottle'], ['symbol' => 'btl', 'is_active' => true]);

        $category = MedicineCategory::first();

        $this->medicine = Medicine::firstOrCreate(
            ['sku' => 'MED-NAPA-500'],
            [
                'category_id' => $category?->id ?? 1,
                'name' => 'Napa 500mg Paracetamol',
                'slug' => 'napa-500mg-paracetamol',
                'strength' => '500mg',
                'base_unit_id' => $this->tabletUnit->id,
                'purchase_price' => 1.20,
                'selling_price' => 2.00,
                'status' => 'active',
            ]
        );

        // Configure unit conversion: 1 Box = 100 Tablets
        MedicineUnitConversion::updateOrCreate(
            ['medicine_id' => $this->medicine->id, 'unit_id' => $this->boxUnit->id],
            [
                'conversion_factor' => 100.0000,
                'is_purchase_unit' => true,
                'is_sale_unit' => false,
                'selling_price' => 190.00,
            ]
        );

        $this->cashAccount = Account::where('name', 'Main Cash Drawer')->firstOrFail();
        $this->cashMethod = PaymentMethod::where('code', 'cash')->firstOrFail();
    }

    /**
     * Requirement 55: TEST — DRAFT PURCHASE
     * Create Draft Purchase.
     * Verify: Purchase exists, Items exist, Stock DOES NOT change, No final payable is created, Status is Draft.
     */
    public function test_draft_purchase_saves_without_affecting_stock_or_payable(): void
    {
        $initialBatchCount = MedicineBatch::count();
        $initialMovementCount = StockMovement::count();
        $initialSupplierDue = $this->supplier->fresh()->outstanding_due;

        $response = $this->actingAs($this->superAdmin)->post(route('purchases.store'), [
            'action' => 'draft',
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'invoice_number' => 'INV-DRAFT-01',
            'notes' => 'Draft test order',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'DRAFT-LOT-1',
                    'expiry_date' => now()->addYear()->toDateString(),
                    'unit_id' => $this->boxUnit->id,
                    'quantity' => 10,
                    'free_quantity' => 0,
                    'unit_cost' => 120.00,
                    'selling_price' => 190.00,
                    'discount_percent' => 0,
                    'tax_percent' => 0,
                ],
            ],
        ]);

        $response->assertRedirect();
        $purchase = Purchase::where('invoice_number', 'INV-DRAFT-01')->firstOrFail();

        // 1. Purchase exists and status is Draft
        $this->assertEquals(PurchaseStatus::DRAFT, $purchase->status);
        $this->assertTrue($purchase->isDraft());

        // 2. Items exist
        $this->assertCount(1, $purchase->items);
        $this->assertEquals(10, (float)$purchase->items->first()->quantity);

        // 3. Stock DOES NOT change (no new batches or movements)
        $this->assertEquals($initialBatchCount, MedicineBatch::count());
        $this->assertEquals($initialMovementCount, StockMovement::count());
        $this->assertNull($purchase->items->first()->batch_id);

        // 4. No final payable created for supplier
        $this->assertEquals($initialSupplierDue, $this->supplier->fresh()->outstanding_due);
    }

    /**
     * Requirement 56: TEST — PURCHASE RECEIVING
     * Purchase 5 Boxes, Conversion: 1 Box = 100 Tablets
     * Expected: Base stock increase = 500 Tablets
     * Verify: Correct batch, Correct stock movement, Correct reference, Correct quantity, Correct status
     */
    public function test_purchase_receiving_updates_batches_and_stock_ledger_with_conversion(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('purchases.store'), [
            'action' => 'receive',
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'invoice_number' => 'INV-REC-01',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'LOT-REC-500',
                    'expiry_date' => now()->addMonths(18)->toDateString(),
                    'unit_id' => $this->boxUnit->id,
                    'quantity' => 5, // 5 Boxes
                    'free_quantity' => 0,
                    'unit_cost' => 120.00, // $120 per box = $1.20 per tablet
                    'selling_price' => 200.00,
                    'discount_percent' => 0,
                    'tax_percent' => 0,
                ],
            ],
        ]);

        $response->assertRedirect();
        $purchase = Purchase::where('invoice_number', 'INV-REC-01')->firstOrFail();

        // 1. Purchase status is Received
        $this->assertEquals(PurchaseStatus::RECEIVED, $purchase->status);
        $this->assertNotNull($purchase->received_at);

        // 2. Correct batch created
        $batch = MedicineBatch::where('medicine_id', $this->medicine->id)
            ->where('batch_number', 'LOT-REC-500')
            ->firstOrFail();

        // Base stock: 5 Boxes * 100 = 500 Tablets
        $this->assertEquals(500.00, (float)$batch->received_quantity);
        $this->assertEquals(500.00, (float)$batch->available_quantity);
        $this->assertEquals(1.20, (float)$batch->purchase_cost); // 120 / 100 = 1.20

        // 3. Correct stock movement in Stock Ledger
        $item = $purchase->items->first();
        $this->assertEquals($batch->id, $item->batch_id);

        $movement = StockMovement::where('movement_type', StockMovementType::PURCHASE)
            ->where('reference_type', PurchaseItem::class)
            ->where('reference_id', $item->id)
            ->firstOrFail();

        $this->assertEquals(5.00, (float)$movement->quantity_in);
        $this->assertEquals(500.00, (float)$movement->base_quantity);
        $this->assertEquals(1.20, (float)$movement->unit_cost);
        $this->assertEquals(600.00, (float)$movement->total_cost);
    }

    /**
     * Requirement 57: TEST — FREE QUANTITY
     * Purchase: 10 Boxes + 1 Free Box, Conversion: 1 Box = 100 Tablets
     * Expected stock: 1100 Tablets
     * Supplier financial quantity: 10 Boxes
     * Verify payable is NOT calculated as 11 paid boxes
     */
    public function test_free_bonus_quantity_increases_stock_without_increasing_payable(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('purchases.store'), [
            'action' => 'receive',
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'invoice_number' => 'INV-BONUS-01',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'LOT-BONUS-100',
                    'expiry_date' => now()->addMonths(20)->toDateString(),
                    'unit_id' => $this->boxUnit->id,
                    'quantity' => 10,     // 10 Paid Boxes
                    'free_quantity' => 1, // 1 Free Box
                    'unit_cost' => 100.00, // $100 per box
                    'selling_price' => 150.00,
                    'discount_percent' => 0,
                    'tax_percent' => 0,
                ],
            ],
        ]);

        $response->assertRedirect();
        $purchase = Purchase::where('invoice_number', 'INV-BONUS-01')->firstOrFail();

        // 1. Stock check: (10 + 1) * 100 = 1100 Tablets
        $batch = MedicineBatch::where('medicine_id', $this->medicine->id)
            ->where('batch_number', 'LOT-BONUS-100')
            ->firstOrFail();
        $this->assertEquals(1100.00, (float)$batch->received_quantity);
        $this->assertEquals(1100.00, (float)$batch->available_quantity);

        // 2. Financial check: 10 * 100 = $1,000.00 (NOT $1,100.00)
        $this->assertEquals(1000.00, (float)$purchase->subtotal);
        $this->assertEquals(1000.00, (float)$purchase->grand_total);
        $this->assertEquals(1000.00, (float)$purchase->due_amount);

        // 3. Supplier payable reflects 1000.00
        $this->assertEquals(1000.00, $this->supplier->fresh()->outstanding_due);
    }

    /**
     * Requirement 58: TEST — MULTIPLE BATCHES
     * Purchase same medicine: Batch A and Batch B
     * Verify: Two separate batches, Correct expiry, Correct cost, Correct stock movements, No batch overwrite
     */
    public function test_same_medicine_with_multiple_batches_remain_independently_traceable(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('purchases.store'), [
            'action' => 'receive',
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'invoice_number' => 'INV-MULTI-BATCH',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'BATCH-A-2027',
                    'expiry_date' => Carbon::parse('2027-01-15')->toDateString(),
                    'unit_id' => $this->tabletUnit->id, // Base unit
                    'quantity' => 200,
                    'free_quantity' => 0,
                    'unit_cost' => 1.20,
                    'selling_price' => 2.00,
                ],
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'BATCH-B-2027',
                    'expiry_date' => Carbon::parse('2027-06-30')->toDateString(),
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 300,
                    'free_quantity' => 0,
                    'unit_cost' => 1.35,
                    'selling_price' => 2.20,
                ],
            ],
        ]);

        $response->assertRedirect();

        $batchA = MedicineBatch::where('medicine_id', $this->medicine->id)
            ->where('batch_number', 'BATCH-A-2027')
            ->firstOrFail();
        $batchB = MedicineBatch::where('medicine_id', $this->medicine->id)
            ->where('batch_number', 'BATCH-B-2027')
            ->firstOrFail();

        // 1. Two separate batches exist
        $this->assertNotEquals($batchA->id, $batchB->id);

        // 2. Independent costs & expiry dates
        $this->assertEquals(1.20, (float)$batchA->purchase_cost);
        $this->assertEquals('2027-01-15', $batchA->expiry_date->format('Y-m-d'));
        $this->assertEquals(200.00, (float)$batchA->available_quantity);

        $this->assertEquals(1.35, (float)$batchB->purchase_cost);
        $this->assertEquals('2027-06-30', $batchB->expiry_date->format('Y-m-d'));
        $this->assertEquals(300.00, (float)$batchB->available_quantity);

        // 3. Stock movements created for both
        $this->assertTrue(StockMovement::where('batch_id', $batchA->id)->exists());
        $this->assertTrue(StockMovement::where('batch_id', $batchB->id)->exists());
    }

    /**
     * Requirement 59: TEST — DUPLICATE RECEIVE
     * Attempt to receive the same purchase twice.
     * Expected: Second attempt rejected, Stock must NOT increase twice, Payable must NOT duplicate.
     */
    public function test_duplicate_receive_is_strictly_prevented(): void
    {
        $purchaseService = app(PurchaseService::class);

        $purchase = $purchaseService->createDraft([
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'invoice_number' => 'INV-DUP-TEST',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'LOT-DUP-1',
                    'expiry_date' => now()->addYear()->toDateString(),
                    'unit_id' => $this->boxUnit->id,
                    'quantity' => 2, // 200 tablets
                    'free_quantity' => 0,
                    'unit_cost' => 100.00,
                    'selling_price' => 150.00,
                ],
            ],
        ], $this->superAdmin->id);

        // 1. First Receive: Succeeds
        $purchaseService->receivePurchase($purchase, $this->superAdmin->id);
        $this->assertEquals(PurchaseStatus::RECEIVED, $purchase->fresh()->status);

        $batch = MedicineBatch::where('batch_number', 'LOT-DUP-1')->firstOrFail();
        $this->assertEquals(200.00, (float)$batch->available_quantity);
        $dueAfterFirstReceive = $this->supplier->fresh()->outstanding_due;

        // 2. Second Receive Attempt: Must Throw ValidationException
        $this->expectException(ValidationException::class);
        $purchaseService->receivePurchase($purchase->fresh(), $this->superAdmin->id);

        // 3. Verify stock did NOT double
        $this->assertEquals(200.00, (float)$batch->fresh()->available_quantity);
        $this->assertEquals($dueAfterFirstReceive, $this->supplier->fresh()->outstanding_due);
    }

    /**
     * Requirement 60: TEST — TRANSACTION ROLLBACK
     * Simulate a failure during receiving.
     * Expected: Database remains consistent, no partial batch, no partial stock, no partial payable.
     */
    public function test_transaction_rollback_cleans_up_on_failure(): void
    {
        $purchaseService = app(PurchaseService::class);

        $purchase = $purchaseService->createDraft([
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'invoice_number' => 'INV-ROLLBACK-TEST',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'LOT-ROLLBACK-VALID',
                    'expiry_date' => now()->addYear()->toDateString(),
                    'unit_id' => $this->boxUnit->id,
                    'quantity' => 2,
                    'free_quantity' => 0,
                    'unit_cost' => 100.00,
                    'selling_price' => 150.00,
                ],
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'LOT-ROLLBACK-EXPIRED',
                    'expiry_date' => now()->subDay()->toDateString(), // This item fails!
                    'unit_id' => $this->boxUnit->id,
                    'quantity' => 1,
                    'free_quantity' => 0,
                    'unit_cost' => 100.00,
                    'selling_price' => 150.00,
                ],
            ],
        ], $this->superAdmin->id);

        try {
            $purchaseService->receivePurchase($purchase, $this->superAdmin->id);
            $this->fail('Expected ValidationException due to expired item.');
        } catch (ValidationException $e) {
            // Expected
        }

        // Verify: Purchase is still Draft
        $this->assertEquals(PurchaseStatus::DRAFT, $purchase->fresh()->status);

        // Verify: No batch was created for the first item either!
        $this->assertNull(MedicineBatch::where('batch_number', 'LOT-ROLLBACK-VALID')->first());
        $this->assertNull(StockMovement::where('reason', 'like', '%INV-ROLLBACK-TEST%')->first());
    }

    /**
     * Requirement 61: TEST — PAYMENT & PARTIAL DUE
     * Purchase: Grand Total = 10,000, Initial payment = 4,000
     * Expected: Paid = 4,000, Due = 6,000, Status = Partial
     * Later payment: 2,000
     * Expected: Paid = 6,000, Due = 4,000, Verify supplier ledger
     */
    public function test_purchase_payment_flow_and_supplier_ledger(): void
    {
        $purchaseService = app(PurchaseService::class);
        $paymentService = app(SupplierPaymentService::class);

        // 1. Create and receive 10,000 grand total purchase
        $purchase = $purchaseService->createDraft([
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'invoice_number' => 'INV-PAY-10000',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'LOT-PAY-1',
                    'expiry_date' => now()->addYear()->toDateString(),
                    'unit_id' => $this->boxUnit->id,
                    'quantity' => 100, // 100 Boxes * $100 = $10,000
                    'free_quantity' => 0,
                    'unit_cost' => 100.00,
                    'selling_price' => 150.00,
                ],
            ],
        ], $this->superAdmin->id);

        // Receive with initial payment of $4,000
        $initialBalance = (float) $this->cashAccount->current_balance;

        $receivedPurchase = $purchaseService->receivePurchase($purchase, $this->superAdmin->id, [
            'payment_method_id' => $this->cashMethod->id,
            'account_id' => $this->cashAccount->id,
            'amount' => 4000.00,
            'payment_date' => now()->toDateString(),
            'reference_no' => 'CHQ-4000',
        ]);

        $this->assertEquals(4000.00, (float)$receivedPurchase->paid_amount);
        $this->assertEquals(6000.00, (float)$receivedPurchase->due_amount);
        $this->assertEquals(PaymentStatus::PARTIALLY_PAID, $receivedPurchase->payment_status);

        // Account balance decreased by 4000
        $this->assertEquals($initialBalance - 4000.00, (float)$this->cashAccount->fresh()->current_balance);

        // 2. Later payment of $2,000
        $paymentService->recordPayment([
            'supplier_id' => $this->supplier->id,
            'purchase_id' => $receivedPurchase->id,
            'payment_method_id' => $this->cashMethod->id,
            'account_id' => $this->cashAccount->id,
            'amount' => 2000.00,
            'payment_date' => now()->toDateString(),
            'reference_no' => 'TRX-2000',
        ], $this->superAdmin->id);

        $freshPurchase = $receivedPurchase->fresh();
        $this->assertEquals(6000.00, (float)$freshPurchase->paid_amount);
        $this->assertEquals(4000.00, (float)$freshPurchase->due_amount);
        $this->assertEquals(PaymentStatus::PARTIALLY_PAID, $freshPurchase->payment_status);

        // 3. Verify Supplier Ledger
        $ledger = $paymentService->getSupplierLedger($this->supplier);
        $this->assertNotEmpty($ledger);

        // Last entry running balance should be 4000.00
        $lastRow = end($ledger);
        $this->assertEquals(4000.00, $lastRow['balance']);
    }

    /**
     * Requirement 62: TEST — FULL PAYMENT
     * Grand Total: 10,000, Payment: 10,000
     * Expected: Due = 0, Payment Status = Paid
     */
    public function test_full_payment_sets_due_to_zero_and_status_to_paid(): void
    {
        $purchaseService = app(PurchaseService::class);

        $purchase = $purchaseService->createDraft([
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'invoice_number' => 'INV-FULLPAY',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'LOT-FULLPAY',
                    'expiry_date' => now()->addYear()->toDateString(),
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 1000,
                    'free_quantity' => 0,
                    'unit_cost' => 10.00, // 10,000.00
                    'selling_price' => 15.00,
                ],
            ],
        ], $this->superAdmin->id);

        $received = $purchaseService->receivePurchase($purchase, $this->superAdmin->id, [
            'payment_method_id' => $this->cashMethod->id,
            'account_id' => $this->cashAccount->id,
            'amount' => 10000.00,
            'payment_date' => now()->toDateString(),
        ]);

        $this->assertEquals(10000.00, (float)$received->paid_amount);
        $this->assertEquals(0.00, (float)$received->due_amount);
        $this->assertEquals(PaymentStatus::PAID, $received->payment_status);
    }

    /**
     * Requirement 63: TEST — OVERPAYMENT
     * Outstanding: 4,000, Attempt: 5,000
     * Expected: Reject overpayment, do not silently create negative due.
     */
    public function test_overpayment_is_rejected(): void
    {
        $purchaseService = app(PurchaseService::class);
        $paymentService = app(SupplierPaymentService::class);

        $purchase = $purchaseService->createDraft([
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'invoice_number' => 'INV-OVERPAY-TEST',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'LOT-OVERPAY',
                    'expiry_date' => now()->addYear()->toDateString(),
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 400,
                    'free_quantity' => 0,
                    'unit_cost' => 10.00, // 4,000.00
                    'selling_price' => 15.00,
                ],
            ],
        ], $this->superAdmin->id);

        $received = $purchaseService->receivePurchase($purchase, $this->superAdmin->id);
        $this->assertEquals(4000.00, (float)$received->due_amount);

        // Attempt to disburse 5,000 against a 4,000 due
        $this->expectException(ValidationException::class);
        $paymentService->recordPayment([
            'supplier_id' => $this->supplier->id,
            'purchase_id' => $received->id,
            'payment_method_id' => $this->cashMethod->id,
            'account_id' => $this->cashAccount->id,
            'amount' => 5000.00, // Exceeds 4000!
            'payment_date' => now()->toDateString(),
        ], $this->superAdmin->id);
    }

    /**
     * Requirement 64: TEST — EXPIRED BATCH
     * Attempt to receive already expired medicine batch.
     * Expected: Blocked by default, No stock movement.
     */
    public function test_expired_batch_receiving_is_blocked(): void
    {
        $purchaseService = app(PurchaseService::class);

        $purchase = $purchaseService->createDraft([
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'invoice_number' => 'INV-EXPIRED-TEST',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'LOT-EXPIRED-BATCH',
                    'expiry_date' => now()->subMonths(2)->toDateString(), // Already expired 2 months ago
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 50,
                    'free_quantity' => 0,
                    'unit_cost' => 1.00,
                    'selling_price' => 2.00,
                ],
            ],
        ], $this->superAdmin->id);

        $this->expectException(ValidationException::class);
        $purchaseService->receivePurchase($purchase, $this->superAdmin->id);

        $this->assertNull(MedicineBatch::where('batch_number', 'LOT-EXPIRED-BATCH')->first());
    }

    /**
     * Requirement 65: TEST — MISSING UNIT CONVERSION
     * Purchase using unit without valid medicine conversion.
     * Expected: Receiving blocked, No guessed conversion, No stock corruption.
     */
    public function test_missing_unit_conversion_blocks_receiving_without_guessing(): void
    {
        $purchaseService = app(PurchaseService::class);

        // Bottle is not configured in conversions for this medicine
        $this->assertNull(
            MedicineUnitConversion::where('medicine_id', $this->medicine->id)
                ->where('unit_id', $this->bottleUnit->id)
                ->first()
        );

        $purchase = $purchaseService->createDraft([
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'invoice_number' => 'INV-NOCONV-TEST',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'LOT-NOCONV',
                    'expiry_date' => now()->addYear()->toDateString(),
                    'unit_id' => $this->bottleUnit->id, // Unconfigured unit!
                    'quantity' => 5,
                    'free_quantity' => 0,
                    'unit_cost' => 50.00,
                    'selling_price' => 80.00,
                ],
            ],
        ], $this->superAdmin->id);

        $this->expectException(ValidationException::class);
        $purchaseService->receivePurchase($purchase, $this->superAdmin->id);

        $this->assertNull(MedicineBatch::where('batch_number', 'LOT-NOCONV')->first());
    }

    /**
     * Requirement 66: TEST — PERMISSIONS (RBAC)
     * Test unauthorized user:
     * - Cannot create Purchase if permission absent
     * - Cannot edit
     * - Cannot receive
     * - Cannot record supplier payment
     * - Cannot delete
     * - Cannot bypass by direct URL/API request
     */
    public function test_unauthorized_user_cannot_perform_restricted_purchase_actions(): void
    {
        // Cashier role has NO purchase permissions
        $this->assertFalse($this->cashier->hasPermission('purchases.create'));
        $this->assertFalse($this->cashier->hasPermission('purchases.receive'));
        $this->assertFalse($this->cashier->hasPermission('purchases.edit'));
        $this->assertFalse($this->cashier->hasPermission('purchases.delete'));
        $this->assertFalse($this->cashier->hasPermission('suppliers.payment'));

        // 1. Cannot access create purchase page
        $response = $this->actingAs($this->cashier)->get(route('purchases.create'));
        $response->assertStatus(403);

        // 2. Cannot post new purchase
        $postResponse = $this->actingAs($this->cashier)->post(route('purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'LOT-UNAUTH',
                    'expiry_date' => now()->addYear()->toDateString(),
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 10,
                    'unit_cost' => 1.00,
                    'selling_price' => 2.00,
                ],
            ],
        ]);
        $postResponse->assertStatus(403);

        // 3. Create a valid draft as admin
        $purchaseService = app(PurchaseService::class);
        $draft = $purchaseService->createDraft([
            'supplier_id' => $this->supplier->id,
            'purchase_date' => now()->toDateString(),
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'batch_number' => 'LOT-UNAUTH-2',
                    'expiry_date' => now()->addYear()->toDateString(),
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 10,
                    'unit_cost' => 1.00,
                    'selling_price' => 2.00,
                ],
            ],
        ], $this->superAdmin->id);

        // 4. Cashier cannot edit
        $editResponse = $this->actingAs($this->cashier)->get(route('purchases.edit', $draft));
        $editResponse->assertStatus(403);

        // 5. Cashier cannot receive
        $receiveResponse = $this->actingAs($this->cashier)->post(route('purchases.receive', $draft));
        $receiveResponse->assertStatus(403);

        // 6. Cashier cannot delete
        $deleteResponse = $this->actingAs($this->cashier)->delete(route('purchases.destroy', $draft));
        $deleteResponse->assertStatus(403);

        // 7. Cashier cannot disburse supplier payment
        $paymentResponse = $this->actingAs($this->cashier)->post(route('supplier-payments.store'), [
            'supplier_id' => $this->supplier->id,
            'payment_method_id' => $this->cashMethod->id,
            'amount' => 100.00,
            'payment_date' => now()->toDateString(),
        ]);
        $paymentResponse->assertStatus(403);
    }
}
