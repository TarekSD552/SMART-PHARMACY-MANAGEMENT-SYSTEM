<?php

namespace Tests\Feature;

use App\Enums\BatchStatus;
use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineUnitConversion;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\CustomerLedgerService;
use App\Services\FefoAllocationService;
use App\Services\PosSaleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseFourBPosSalesSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $cashier;
    protected User $pharmacist;
    protected User $unauthorizedUser;
    protected Medicine $medicine;
    protected Unit $tabletUnit;
    protected Unit $boxUnit;
    protected Unit $stripUnit;
    protected Customer $customer;
    protected Account $cashAccount;
    protected Account $bkashAccount;
    protected PaymentMethod $cashMethod;
    protected PaymentMethod $bkashMethod;
    protected PosSaleService $posSaleService;
    protected FefoAllocationService $fefoService;
    protected CustomerLedgerService $customerLedgerService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'superadmin@pharmacy.test')->firstOrFail();
        $this->cashier = User::where('email', 'cashier@pharmacy.test')->firstOrFail();
        $this->pharmacist = User::where('email', 'pharmacist@pharmacy.test')->firstOrFail();

        // Create an unauthorized user without pos / sales permissions
        $guestRole = \App\Models\Role::firstOrCreate(['slug' => 'guest_user'], ['name' => 'Guest User', 'is_system' => false]);
        $this->unauthorizedUser = User::factory()->create([
            'role_id' => $guestRole->id,
            'status' => 'active',
        ]);

        $this->fefoService = app(FefoAllocationService::class);
        $this->customerLedgerService = app(CustomerLedgerService::class);
        $this->posSaleService = app(PosSaleService::class);

        // Core units
        $this->tabletUnit = Unit::firstOrCreate(['name' => 'Tablet'], ['symbol' => 'tab', 'is_active' => true]);
        $this->stripUnit = Unit::firstOrCreate(['name' => 'Strip'], ['symbol' => 'strip', 'is_active' => true]);
        $this->boxUnit = Unit::firstOrCreate(['name' => 'Box'], ['symbol' => 'box', 'is_active' => true]);

        // Category
        $category = MedicineCategory::firstOrCreate(['name' => 'Analgesics'], ['slug' => 'analgesics', 'is_active' => true]);

        // Medicine
        $this->medicine = Medicine::create([
            'category_id' => $category->id,
            'base_unit_id' => $this->tabletUnit->id,
            'name' => 'Napa 500mg',
            'slug' => 'napa-500mg',
            'sku' => 'MED-NAPA-500',
            'barcode' => '894110000001',
            'internal_code' => 'NAPA01',
            'strength' => '500mg',
            'purchase_price' => 1.20,
            'selling_price' => 2.00,
            'tax_rate' => 5.00,
            'is_taxable' => true,
            'is_prescription_required' => false,
            'status' => 'active',
        ]);

        // Unit conversions: 1 Strip = 10 Tablets (unit barcode 894110000002)
        MedicineUnitConversion::create([
            'medicine_id' => $this->medicine->id,
            'unit_id' => $this->stripUnit->id,
            'conversion_factor' => 10.0000,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
            'unit_barcode' => '894110000002',
            'selling_price' => 20.00,
        ]);

        // 1 Box = 100 Tablets (unit barcode 894110000003)
        MedicineUnitConversion::create([
            'medicine_id' => $this->medicine->id,
            'unit_id' => $this->boxUnit->id,
            'conversion_factor' => 100.0000,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
            'unit_barcode' => '894110000003',
            'selling_price' => 190.00, // slight pack discount
        ]);

        // Accounts
        $this->cashAccount = Account::firstOrCreate(
            ['account_number' => 'ACC-VAULT-001'],
            [
                'name' => 'Main Cash Drawer',
                'type' => \App\Enums\AccountType::CASH,
                'opening_balance' => 5000.00,
                'current_balance' => 5000.00,
                'is_active' => true,
            ]
        );

        $this->bkashAccount = Account::firstOrCreate(
            ['account_number' => 'ACC-BKASH-001'],
            [
                'name' => 'bKash Merchant Account',
                'type' => \App\Enums\AccountType::MOBILE_BANKING,
                'opening_balance' => 10000.00,
                'current_balance' => 10000.00,
                'is_active' => true,
            ]
        );

        // Payment Methods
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

        $this->bkashMethod = PaymentMethod::firstOrCreate(
            ['code' => 'bkash'],
            [
                'name' => 'bKash',
                'slug' => 'bkash',
                'type' => 'mobile_banking',
                'account_id' => $this->bkashAccount->id,
                'is_active' => true,
            ]
        );
        $this->bkashMethod->account_id = $this->bkashAccount->id;
        $this->bkashMethod->save();

        // Real Customer
        $this->customer = Customer::create([
            'customer_code' => 'CUST-00001',
            'name' => 'Mr. Rahim Khan',
            'phone' => '01711223344',
            'email' => 'rahim@test.com',
            'opening_balance' => 0.00,
            'credit_limit' => 10000.00,
            'loyalty_points' => 50,
            'status' => 'active',
        ]);
    }

    /**
     * Requirement 78: Basic Sale with Stock Deduction, Batch Allocation, Movement Ledger, and Payment.
     */
    public function test_requirement_78_basic_sale_stock_deduction_and_ledger(): void
    {
        // Setup initial batch: 100 tablets
        $batch = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-78',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.20,
            'selling_price' => 2.00,
            'received_quantity' => 100,
            'available_quantity' => 100,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $payload = [
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 10,
                ],
            ],
            'payments' => [
                [
                    'payment_method_id' => $this->cashMethod->id,
                    'amount' => 50.00, // tendered cash
                ],
            ],
        ];

        $sale = $this->posSaleService->completeSale($payload, $this->cashier->id);

        $this->assertInstanceOf(Sale::class, $sale);
        $this->assertEquals(SaleStatus::COMPLETED, $sale->status);
        $this->assertStringStartsWith('INV-', $sale->invoice_number);

        // Verify batch stock remaining: 100 - 10 = 90
        $batch->refresh();
        $this->assertEquals(90.00, (float) $batch->available_quantity);

        // Verify sale items
        $this->assertCount(1, $sale->items);
        $item = $sale->items->first();
        $this->assertEquals($batch->id, $item->batch_id);
        $this->assertEquals(10.00, (float) $item->quantity);
        $this->assertEquals(10.00, (float) $item->base_quantity);
        $this->assertEquals(1.20, (float) $item->unit_cost);

        // Verify stock movement ledger
        $movement = StockMovement::where('reference_type', SaleItem::class)
            ->where('reference_id', $item->id)
            ->first();

        $this->assertNotNull($movement);
        $this->assertEquals(StockMovementType::SALE, $movement->movement_type);
        $this->assertEquals(-10.00, (float) $movement->base_quantity);
        $this->assertEquals(10.00, (float) $movement->quantity_out);
        $this->assertEquals(1.20, (float) $movement->unit_cost);

        // Financials: Rate = 2.00 * 10 = 20.00 subtotal, 5% tax = 1.00, Grand total = 21.00
        $this->assertEquals(20.00, (float) $sale->subtotal);
        $this->assertEquals(1.00, (float) $sale->tax_amount);
        $this->assertEquals(21.00, (float) $sale->grand_total);
        $this->assertEquals(21.00, (float) $sale->paid_amount);
        $this->assertEquals(0.00, (float) $sale->due_amount);
        $this->assertEquals(29.00, (float) $sale->change_amount); // 50 - 21 = 29 change
        $this->assertEquals(PaymentStatus::PAID, $sale->payment_status);

        // Vault account balance increased by paid amount 21.00
        $this->cashAccount->refresh();
        $this->assertEquals(5021.00, (float) $this->cashAccount->current_balance);
    }

    /**
     * Requirement 79: Unit Conversion Sale (Box to Base Tablets).
     * Conversion: 1 Box = 100 Tablets. Stock: 500 Tablets. Sell: 2 Boxes. Base deduction: 200 Tablets. Remaining: 300.
     */
    public function test_requirement_79_unit_conversion_sale(): void
    {
        $batch = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-BOX-79',
            'expiry_date' => Carbon::today()->addMonths(8),
            'purchase_cost' => 1.20,
            'selling_price' => 2.00,
            'received_quantity' => 500,
            'available_quantity' => 500,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $payload = [
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'unit_id' => $this->boxUnit->id, // Selling 2 Boxes
                    'quantity' => 2,
                ],
            ],
            'payments' => [
                [
                    'payment_method_id' => $this->cashMethod->id,
                    'amount' => 400.00,
                ],
            ],
        ];

        $sale = $this->posSaleService->completeSale($payload, $this->cashier->id);

        // Verify remaining batch stock: 500 - (2 * 100) = 300
        $batch->refresh();
        $this->assertEquals(300.00, (float) $batch->available_quantity);

        $item = $sale->items->first();
        $this->assertEquals(2.00, (float) $item->quantity);
        $this->assertEquals(200.00, (float) $item->base_quantity); // Exactly 200 base tablets
    }

    /**
     * Requirement 80: FEFO (First Expire, First Out) Single Batch Selection.
     * Batch A: Expiry earlier, Stock 30.
     * Batch B: Expiry later, Stock 100.
     * Sell: 20 -> All 20 from Batch A.
     */
    public function test_requirement_80_fefo_single_batch_allocation(): void
    {
        $batchA = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-EARLY-A',
            'expiry_date' => Carbon::today()->addMonths(2), // Earlier
            'purchase_cost' => 1.10,
            'selling_price' => 2.00,
            'received_quantity' => 30,
            'available_quantity' => 30,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $batchB = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-LATER-B',
            'expiry_date' => Carbon::today()->addMonths(12), // Later
            'purchase_cost' => 1.30,
            'selling_price' => 2.00,
            'received_quantity' => 100,
            'available_quantity' => 100,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $payload = [
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 20,
                ],
            ],
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount' => 100.00],
            ],
        ];

        $sale = $this->posSaleService->completeSale($payload, $this->cashier->id);

        $batchA->refresh();
        $batchB->refresh();

        // Batch A deducted by 20 -> remaining 10
        $this->assertEquals(10.00, (float) $batchA->available_quantity);
        // Batch B untouched -> remaining 100
        $this->assertEquals(100.00, (float) $batchB->available_quantity);

        $this->assertEquals($batchA->id, $sale->items->first()->batch_id);
    }

    /**
     * Requirement 81: Multi-Batch FEFO Allocation & Historical Cost Preservation.
     * Batch A: 20 available, purchase cost 1.00
     * Batch B: 100 available, purchase cost 1.50
     * Sell: 50 -> Batch A: 20, Batch B: 30.
     */
    public function test_requirement_81_multi_batch_fefo_allocation_and_historical_costs(): void
    {
        $batchA = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-A-20',
            'expiry_date' => Carbon::today()->addMonths(2),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 20,
            'available_quantity' => 20,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $batchB = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-B-100',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.50,
            'selling_price' => 2.00,
            'received_quantity' => 100,
            'available_quantity' => 100,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $payload = [
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 50,
                ],
            ],
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount' => 200.00],
            ],
        ];

        $sale = $this->posSaleService->completeSale($payload, $this->cashier->id);

        $batchA->refresh();
        $batchB->refresh();

        // Batch A depleted (0), Batch B has 70 remaining (100 - 30)
        $this->assertEquals(0.00, (float) $batchA->available_quantity);
        $this->assertEquals(BatchStatus::DEPLETED, $batchA->status);
        $this->assertEquals(70.00, (float) $batchB->available_quantity);

        // 2 separate SaleItems created to preserve batch historical costs
        $this->assertCount(2, $sale->items);

        $itemA = $sale->items->where('batch_id', $batchA->id)->first();
        $itemB = $sale->items->where('batch_id', $batchB->id)->first();

        $this->assertNotNull($itemA);
        $this->assertNotNull($itemB);

        $this->assertEquals(20.00, (float) $itemA->quantity);
        $this->assertEquals(1.00, (float) $itemA->unit_cost);

        $this->assertEquals(30.00, (float) $itemB->quantity);
        $this->assertEquals(1.50, (float) $itemB->unit_cost);
    }

    /**
     * Requirement 82: Expired Batches are Strictly Blocked from Allocation.
     * Expired Batch: 100. Valid Batch: 50. Sell: 20 -> Must use Valid Batch.
     */
    public function test_requirement_82_expired_batches_strictly_blocked(): void
    {
        $expiredBatch = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-EXPIRED',
            'expiry_date' => Carbon::yesterday(), // Expired!
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 100,
            'available_quantity' => 100,
            'status' => BatchStatus::EXPIRED,
            'created_by' => $this->superAdmin->id,
        ]);

        $validBatch = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-VALID',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.20,
            'selling_price' => 2.00,
            'received_quantity' => 50,
            'available_quantity' => 50,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $payload = [
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 20,
                ],
            ],
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount' => 50.00],
            ],
        ];

        $sale = $this->posSaleService->completeSale($payload, $this->cashier->id);

        $expiredBatch->refresh();
        $validBatch->refresh();

        // Expired batch was completely ignored
        $this->assertEquals(100.00, (float) $expiredBatch->available_quantity);
        // Valid batch was used
        $this->assertEquals(30.00, (float) $validBatch->available_quantity);
        $this->assertEquals($validBatch->id, $sale->items->first()->batch_id);
    }

    /**
     * Requirement 83: Recalled & Blocked Batches Must Never Be Allocated.
     */
    public function test_requirement_83_recalled_and_blocked_batches_never_allocated(): void
    {
        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-RECALLED',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 100,
            'available_quantity' => 100,
            'is_recalled' => true,
            'status' => BatchStatus::RECALLED,
            'created_by' => $this->superAdmin->id,
        ]);

        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-BLOCKED',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 100,
            'available_quantity' => 100,
            'is_blocked' => true,
            'created_by' => $this->superAdmin->id,
        ]);

        // Attempting to sell when only recalled/blocked batches exist must throw out of stock
        $this->expectException(ValidationException::class);

        $payload = [
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 10,
                ],
            ],
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount' => 50.00],
            ],
        ];

        $this->posSaleService->completeSale($payload, $this->cashier->id);
    }

    /**
     * Requirement 84: Out-of-Stock Sale is Rejected without Partial Stock Movements.
     */
    public function test_requirement_84_out_of_stock_rejected_no_partial_leakage(): void
    {
        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-OOS-10',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 10,
            'available_quantity' => 10,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        // Available is 10, requesting 11 -> must fail
        $payload = [
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 11,
                ],
            ],
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount' => 50.00],
            ],
        ];

        $this->expectException(ValidationException::class);
        $this->posSaleService->completeSale($payload, $this->cashier->id);

        // Ensure no sales created
        $this->assertEquals(0, Sale::count());
        $this->assertEquals(0, StockMovement::count());
    }

    /**
     * Requirement 86: Double Submit Protection / Idempotency.
     */
    public function test_requirement_86_double_submit_protection(): void
    {
        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-IDEMP',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 100,
            'available_quantity' => 100,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $payload = [
            'idempotency_key' => 'CLIENT-REQ-123456',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 10,
                ],
            ],
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount' => 50.00],
            ],
        ];

        // First call completes sale
        $sale1 = $this->posSaleService->completeSale($payload, $this->cashier->id);
        $this->assertInstanceOf(Sale::class, $sale1);

        // Second call with the same idempotency key returns the already-created sale
        $sale2 = $this->posSaleService->completeSale($payload, $this->cashier->id);
        $this->assertEquals($sale1->id, $sale2->id);

        // Only ONE sale record and 10 units deducted (not 20!)
        $this->assertEquals(1, Sale::count());
        $this->assertEquals(90.00, (float) MedicineBatch::where('batch_number', 'BATCH-IDEMP')->value('available_quantity'));
    }

    /**
     * Requirement 87: Transaction Rollback on Mid-Processing Failure.
     */
    public function test_requirement_87_transaction_rollback_preserves_consistency(): void
    {
        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-ROLLBACK',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 100,
            'available_quantity' => 100,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $initialSalesCount = Sale::count();
        $initialMovementsCount = StockMovement::count();
        $initialPaymentsCount = SalePayment::count();

        // Simulate failure by passing an invalid payment method inside payload
        try {
            $this->posSaleService->completeSale([
                'items' => [
                    [
                        'medicine_id' => $this->medicine->id,
                        'unit_id' => $this->tabletUnit->id,
                        'quantity' => 10,
                    ],
                ],
                'payments' => [
                    [
                        'payment_method_id' => 999999, // Non-existent method triggers ModelNotFoundException
                        'amount' => 20.00,
                    ],
                ],
            ], $this->cashier->id);
        } catch (\Throwable $e) {
            // Expected failure
        }

        // Database must remain completely pristine and untouched
        $this->assertEquals($initialSalesCount, Sale::count());
        $this->assertEquals($initialMovementsCount, StockMovement::count());
        $this->assertEquals($initialPaymentsCount, SalePayment::count());
        $this->assertEquals(100.00, (float) MedicineBatch::where('batch_number', 'BATCH-ROLLBACK')->value('available_quantity'));
    }

    /**
     * Requirement 88: Full Payment -> Due 0, Paid status.
     */
    public function test_requirement_88_full_payment_sets_status_paid_and_zero_due(): void
    {
        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-FULL-88',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 100,
            'available_quantity' => 100,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $payload = [
            'items' => [
                ['medicine_id' => $this->medicine->id, 'unit_id' => $this->tabletUnit->id, 'quantity' => 5], // 10 + 0.5 tax = 10.50
            ],
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount' => 10.50],
            ],
        ];

        $sale = $this->posSaleService->completeSale($payload, $this->cashier->id);

        $this->assertEquals(10.50, (float) $sale->grand_total);
        $this->assertEquals(10.50, (float) $sale->paid_amount);
        $this->assertEquals(0.00, (float) $sale->due_amount);
        $this->assertEquals(PaymentStatus::PAID, $sale->payment_status);
    }

    /**
     * Requirement 89: Partial Payment Tracks Customer Due Correctly in Ledger.
     */
    public function test_requirement_89_partial_payment_tracks_customer_due(): void
    {
        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-PART-89',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 1000,
            'available_quantity' => 1000,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        // Non-taxable for exact 1000 calculation
        $this->medicine->is_taxable = false;
        $this->medicine->save();

        $payload = [
            'customer_id' => $this->customer->id,
            'items' => [
                ['medicine_id' => $this->medicine->id, 'unit_id' => $this->tabletUnit->id, 'quantity' => 500], // 500 * 2 = 1000
            ],
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount' => 600.00], // Paid 600
            ],
        ];

        $sale = $this->posSaleService->completeSale($payload, $this->cashier->id);

        $this->assertEquals(1000.00, (float) $sale->grand_total);
        $this->assertEquals(600.00, (float) $sale->paid_amount);
        $this->assertEquals(400.00, (float) $sale->due_amount);
        $this->assertEquals(PaymentStatus::PARTIALLY_PAID, $sale->payment_status);

        // Customer outstanding due must reflect exactly 400.00
        $this->customer->refresh();
        $this->assertEquals(400.00, (float) $this->customer->outstanding_due);
    }

    /**
     * Requirement 90: Walk-in Customer Due Sale is Strictly Rejected.
     */
    public function test_requirement_90_walk_in_due_sale_strictly_rejected(): void
    {
        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-WALKIN-90',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 100,
            'available_quantity' => 100,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $payload = [
            'customer_id' => null, // Walk-in customer!
            'items' => [
                ['medicine_id' => $this->medicine->id, 'unit_id' => $this->tabletUnit->id, 'quantity' => 10], // ~21.00 total
            ],
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount' => 10.00], // Partial payment -> creates due
            ],
        ];

        $this->expectException(ValidationException::class);
        $this->posSaleService->completeSale($payload, $this->cashier->id);
    }

    /**
     * Requirement 91: Customer Due Collection & Ledger Balance Update.
     */
    public function test_requirement_91_customer_due_payment_and_ledger_update(): void
    {
        // 1. Create sale with due of 1000
        $this->medicine->is_taxable = false;
        $this->medicine->save();

        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-COLL-91',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 1000,
            'available_quantity' => 1000,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $sale = $this->posSaleService->completeSale([
            'customer_id' => $this->customer->id,
            'items' => [
                ['medicine_id' => $this->medicine->id, 'unit_id' => $this->tabletUnit->id, 'quantity' => 500], // 1000 total
            ],
            'payments' => [], // 0 paid -> 1000 due
        ], $this->cashier->id);

        $this->assertEquals(1000.00, (float) $this->customer->fresh()->outstanding_due);

        // 2. Later customer due collection payment: 600
        $payment = $this->customerLedgerService->recordPayment([
            'customer_id' => $this->customer->id,
            'sale_id' => $sale->id,
            'payment_method_id' => $this->cashMethod->id,
            'amount' => 600.00,
            'reference_no' => 'REC-91-001',
        ], $this->cashier->id);

        $this->assertInstanceOf(CustomerPayment::class, $payment);
        $this->assertEquals(600.00, (float) $payment->amount);

        // Sale due updated: 1000 - 600 = 400
        $sale->refresh();
        $this->assertEquals(600.00, (float) $sale->paid_amount);
        $this->assertEquals(400.00, (float) $sale->due_amount);
        $this->assertEquals(PaymentStatus::PARTIALLY_PAID, $sale->payment_status);

        // Customer outstanding due updated: 400
        $this->assertEquals(400.00, (float) $this->customer->fresh()->outstanding_due);

        // Chronological ledger verification
        $ledger = $this->customerLedgerService->getCustomerLedger($this->customer);
        $lastRow = end($ledger);
        $this->assertEquals(400.00, (float) $lastRow['balance']);
    }

    /**
     * Requirement 92: Over-Collection Beyond Total Due is Strictly Blocked.
     */
    public function test_requirement_92_over_collection_strictly_rejected(): void
    {
        // Customer has 0 due
        $this->customer->opening_balance = 400.00;
        $this->customer->save();

        $this->assertEquals(400.00, (float) $this->customer->outstanding_due);

        // Attempting to pay 500 when due is 400 must throw ValidationException
        $this->expectException(ValidationException::class);

        $this->customerLedgerService->recordPayment([
            'customer_id' => $this->customer->id,
            'payment_method_id' => $this->cashMethod->id,
            'amount' => 500.00, // Exceeds 400
        ], $this->cashier->id);
    }

    /**
     * Requirement 93: Customer Credit Limit Enforcement.
     * Credit Limit: 10,000. Existing Due: 9,000. Attempt new due 2,000 -> Blocked.
     */
    public function test_requirement_93_customer_credit_limit_validation(): void
    {
        $this->customer->credit_limit = 10000.00;
        $this->customer->opening_balance = 9000.00; // Existing due = 9000
        $this->customer->save();

        $this->medicine->is_taxable = false;
        $this->medicine->save();

        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-CRED-93',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 2000,
            'available_quantity' => 2000,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        // Attempting sale with 2,000 new due (9,000 + 2,000 = 11,000 > 10,000)
        $payload = [
            'customer_id' => $this->customer->id,
            'items' => [
                ['medicine_id' => $this->medicine->id, 'unit_id' => $this->tabletUnit->id, 'quantity' => 1000], // 2000 total
            ],
            'payments' => [], // 0 paid -> 2000 new due
        ];

        $this->expectException(ValidationException::class);
        $this->posSaleService->completeSale($payload, $this->cashier->id);
    }

    /**
     * Requirement 94: Split Payment Settlement.
     * Total: 2000. Cash: 1000, bKash: 1000. Paid: 2000, Due: 0.
     */
    public function test_requirement_94_split_payment_tender_settlement(): void
    {
        $this->medicine->is_taxable = false;
        $this->medicine->save();

        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-SPLIT-94',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 2000,
            'available_quantity' => 2000,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $payload = [
            'items' => [
                ['medicine_id' => $this->medicine->id, 'unit_id' => $this->tabletUnit->id, 'quantity' => 1000], // 2000
            ],
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount' => 1000.00],
                ['payment_method_id' => $this->bkashMethod->id, 'amount' => 1000.00, 'transaction_reference' => 'BKASH-TXN-9988'],
            ],
        ];

        $sale = $this->posSaleService->completeSale($payload, $this->cashier->id);

        $this->assertEquals(2000.00, (float) $sale->grand_total);
        $this->assertEquals(2000.00, (float) $sale->paid_amount);
        $this->assertEquals(0.00, (float) $sale->due_amount);
        $this->assertEquals(PaymentStatus::PAID, $sale->payment_status);

        // 2 distinct sale_payments created
        $this->assertCount(2, $sale->payments);

        $cashPayment = $sale->payments->where('payment_method_id', $this->cashMethod->id)->first();
        $bkashPayment = $sale->payments->where('payment_method_id', $this->bkashMethod->id)->first();

        $this->assertEquals(1000.00, (float) $cashPayment->amount);
        $this->assertEquals(1000.00, (float) $bkashPayment->amount);
        $this->assertEquals('BKASH-TXN-9988', $bkashPayment->transaction_reference);

        // Both accounts received inflows
        $this->assertEquals(6000.00, (float) $this->cashAccount->fresh()->current_balance);
        $this->assertEquals(11000.00, (float) $this->bkashAccount->fresh()->current_balance);
    }

    /**
     * Requirement 95: Hold Sale & Resume with Stock Revalidation.
     */
    public function test_requirement_95_hold_and_resume_sale_revalidates_stock(): void
    {
        $batch = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-HOLD-95',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 50,
            'available_quantity' => 50,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $payload = [
            'items' => [
                ['medicine_id' => $this->medicine->id, 'unit_id' => $this->tabletUnit->id, 'quantity' => 15],
            ],
            'notes' => 'Customer waiting for prescription confirmation',
        ];

        // 1. Hold Sale
        $heldSale = $this->posSaleService->holdSale($payload, $this->cashier->id);
        $this->assertEquals(SaleStatus::HELD, $heldSale->status);

        // Stock MUST NOT be deducted
        $this->assertEquals(50.00, (float) $batch->fresh()->available_quantity);
        $this->assertEquals(0, StockMovement::count());
        $this->assertEquals(0, SalePayment::count());

        // 2. Resume Sale
        $resumed = $this->posSaleService->resumeSale($heldSale);
        $this->assertEquals($heldSale->id, $resumed['sale_id']);
        $this->assertTrue($resumed['items'][0]['has_sufficient_stock']);

        // 3. Complete Resumed Sale
        $completedSale = $this->posSaleService->completeSale([
            'items' => [
                ['medicine_id' => $this->medicine->id, 'unit_id' => $this->tabletUnit->id, 'quantity' => 15],
            ],
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount' => 50.00],
            ],
        ], $this->cashier->id);

        $this->assertEquals(35.00, (float) $batch->fresh()->available_quantity);
    }

    /**
     * Requirement 96: Discount Permission Security.
     */
    public function test_requirement_96_discount_security_enforced_by_rbac(): void
    {
        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-DISC-96',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 100,
            'available_quantity' => 100,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        // Unauthorized user attempts order discount -> must fail
        $payload = [
            'discount_type' => 'fixed',
            'discount_amount' => 10.00,
            'items' => [
                ['medicine_id' => $this->medicine->id, 'unit_id' => $this->tabletUnit->id, 'quantity' => 10],
            ],
        ];

        $this->expectException(ValidationException::class);
        $this->posSaleService->completeSale($payload, $this->unauthorizedUser->id);
    }

    /**
     * Requirement 97: Price Override Permission Security.
     */
    public function test_requirement_97_price_override_security_enforced_by_rbac(): void
    {
        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-PRICE-97',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00, // Standard price is 2.00
            'received_quantity' => 100,
            'available_quantity' => 100,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        // Unauthorized cashier attempts to sell at 0.50 without price override permission
        $payload = [
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'unit_id' => $this->tabletUnit->id,
                    'quantity' => 10,
                    'unit_price' => 0.50, // Submitting overridden price
                ],
            ],
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount' => 50.00],
            ],
        ];

        // The service automatically reverts to standard system selling price (2.00)
        $sale = $this->posSaleService->completeSale($payload, $this->unauthorizedUser->id);
        $item = $sale->items->first();

        $this->assertEquals(2.00, (float) $item->unit_price);
    }

    /**
     * Requirement 98: RBAC Permission Blocks for Unauthorized Users.
     */
    public function test_requirement_98_unauthorized_user_permission_checks(): void
    {
        // 1. Guest user cannot access POS screen
        $res = $this->actingAs($this->unauthorizedUser)->get('/pos');
        $res->assertStatus(403);

        // 2. Guest user cannot access Sales list
        $res = $this->actingAs($this->unauthorizedUser)->get('/sales');
        $res->assertStatus(403);

        // 3. Guest user cannot collect due
        $res = $this->actingAs($this->unauthorizedUser)->get('/customer-payments/create');
        $res->assertStatus(403);

        // Cashier with pos.view can access POS screen
        $res = $this->actingAs($this->cashier)->get('/pos');
        $res->assertStatus(200);
    }

    /**
     * Medicine and Barcode Search Tests (Requirements 6, 7, 8).
     */
    public function test_medicine_search_and_unit_specific_barcode_lookup(): void
    {
        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-SRCH',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 500,
            'available_quantity' => 500,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        // 1. Keyword search by generic or name
        $res = $this->actingAs($this->cashier)->getJson('/pos/medicines/search?q=Napa');
        $res->assertStatus(200);
        $res->assertJsonFragment(['name' => 'Napa 500mg']);

        // 2. Unit-specific barcode search (Strip Barcode: 894110000002)
        $res = $this->actingAs($this->cashier)->getJson('/pos/medicines/search?barcode=894110000002');
        $res->assertStatus(200);
        $res->assertJson([
            'found' => true,
            'id' => $this->medicine->id,
            'default_unit_id' => $this->stripUnit->id, // Pre-selected strip unit!
        ]);

        // 3. Non-existent barcode returns 404 with error message
        $res = $this->actingAs($this->cashier)->getJson('/pos/medicines/search?barcode=000000000000');
        $res->assertStatus(404);
        $res->assertJson([
            'found' => false,
            'message' => 'Medicine not found for this barcode.',
        ]);
    }

    /**
     * Thermal Receipt and A4 Invoice views test.
     */
    public function test_thermal_and_a4_invoice_routes(): void
    {
        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-PRNT',
            'expiry_date' => Carbon::today()->addMonths(6),
            'purchase_cost' => 1.00,
            'selling_price' => 2.00,
            'received_quantity' => 50,
            'available_quantity' => 50,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        $sale = $this->posSaleService->completeSale([
            'items' => [
                ['medicine_id' => $this->medicine->id, 'unit_id' => $this->tabletUnit->id, 'quantity' => 10],
            ],
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount' => 50.00],
            ],
        ], $this->cashier->id);

        // 80mm thermal receipt
        $res = $this->actingAs($this->cashier)->get("/sales/{$sale->id}/invoice/thermal");
        $res->assertStatus(200);
        $res->assertSee($sale->invoice_number);
        $res->assertSee('80mm');

        // A4 printable invoice
        $res = $this->actingAs($this->cashier)->get("/sales/{$sale->id}/invoice/a4");
        $res->assertStatus(200);
        $res->assertSee($sale->invoice_number);
    }
}
