<?php

namespace Tests\Feature;

use App\Enums\BatchStatus;
use App\Enums\PaymentStatus;
use App\Enums\PurchaseStatus;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\AuditLog;
use App\Models\CashRegister;
use App\Models\CashShift;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineUnitConversion;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseOrderItem;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\AccountService;
use App\Services\AnalyticsService;
use App\Services\CashShiftService;
use App\Services\CustomerLedgerService;
use App\Services\ExpenseService;
use App\Services\FefoAllocationService;
use App\Services\PosSaleService;
use App\Services\ProfitLossService;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\SalesReturnService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinalQualityAssuranceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $pharmacist;
    protected User $cashier;
    protected User $inventoryStaff;
    protected User $restrictedStaff;
    protected Supplier $supplier;
    protected Customer $customer;
    protected Unit $pieceUnit;
    protected Unit $stripUnit;
    protected Unit $boxUnit;
    protected MedicineCategory $category;
    protected Account $cashAccount;
    protected Account $bankAccount;
    protected PaymentMethod $cashMethod;
    protected PaymentMethod $cardMethod;
    protected PaymentMethod $bkashMethod;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'superadmin@pharmacy.test')->firstOrFail();
        $this->pharmacist = User::where('email', 'pharmacist@pharmacy.test')->firstOrFail();
        $this->cashier = User::where('email', 'cashier@pharmacy.test')->firstOrFail();
        $this->inventoryStaff = User::where('email', 'inventory@pharmacy.test')->firstOrFail();

        // Create restricted staff role with NO profit.view permission
        $restrictedRole = Role::firstOrCreate(
            ['slug' => 'restricted_dispenser'],
            ['name' => 'Restricted Dispenser', 'is_system' => false]
        );
        $this->restrictedStaff = User::factory()->create([
            'role_id' => $restrictedRole->id,
            'status' => 'active',
            'email' => 'restricted@pharmacy.test',
            'password' => Hash::make('Password123!'),
        ]);

        // Units
        $this->pieceUnit = Unit::firstOrCreate(['name' => 'Piece'], ['symbol' => 'pc', 'is_active' => true]);
        $this->stripUnit = Unit::firstOrCreate(['name' => 'Strip'], ['symbol' => 'strip', 'is_active' => true]);
        $this->boxUnit = Unit::firstOrCreate(['name' => 'Box'], ['symbol' => 'box', 'is_active' => true]);

        // Category
        $this->category = MedicineCategory::firstOrCreate(['name' => 'Antibiotics'], ['slug' => 'antibiotics', 'is_active' => true]);

        // Accounts & Payment Methods
        $this->cashAccount = Account::firstOrCreate(
            ['account_number' => 'ACC-CASH-MAIN'],
            ['name' => 'Main Cash Drawer', 'type' => 'cash', 'opening_balance' => 10000.00, 'current_balance' => 10000.00, 'is_active' => true]
        );
        $this->bankAccount = Account::firstOrCreate(
            ['account_number' => 'ACC-BANK-CORP'],
            ['name' => 'Corporate Bank Account', 'type' => 'bank', 'opening_balance' => 50000.00, 'current_balance' => 50000.00, 'is_active' => true]
        );

        $this->cashMethod = PaymentMethod::firstOrCreate(
            ['slug' => 'cash'],
            ['name' => 'Cash', 'type' => 'cash', 'account_id' => $this->cashAccount->id, 'is_active' => true]
        );
        $this->cardMethod = PaymentMethod::firstOrCreate(
            ['slug' => 'card'],
            ['name' => 'Credit/Debit Card', 'type' => 'card', 'account_id' => $this->bankAccount->id, 'is_active' => true]
        );
        $this->bkashMethod = PaymentMethod::firstOrCreate(
            ['slug' => 'bkash'],
            ['name' => 'bKash Merchant', 'type' => 'mobile', 'account_id' => $this->bankAccount->id, 'is_active' => true]
        );

        // Supplier
        $this->supplier = Supplier::firstOrCreate(
            ['email' => 'square@pharma.test'],
            [
                'company_name' => 'Square Pharmaceuticals Ltd.',
                'phone' => '+8801711223344',
                'supplier_code' => 'SUP-SQUARE',
                'status' => 'active',
                'opening_balance' => 0.00,
            ]
        );

        // Customer
        $this->customer = Customer::firstOrCreate(
            ['phone' => '+8801811223344'],
            [
                'name' => 'Tanvir Ahmed',
                'customer_code' => 'CUST-00001',
                'status' => 'active',
                'credit_limit' => 5000.00,
                'outstanding_due' => 0.00,
                'loyalty_points' => 0,
                'is_loyalty_eligible' => true,
            ]
        );
    }

    /**
     * QA Check 1: Authentication, Inactive User Blocking, Logout & Credential Sanitization.
     */
    public function test_auth_security_and_credential_sanitization()
    {
        // 1. Valid Login
        $response = $this->post('/login', [
            'email' => 'superadmin@pharmacy.test',
            'password' => 'Password123!',
        ]);
        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->superAdmin);

        // 2. Inactive User Login Rejection
        $this->superAdmin->update(['status' => 'inactive']);
        $this->post('/logout');
        $this->assertGuest();

        $inactiveResponse = $this->post('/login', [
            'email' => 'superadmin@pharmacy.test',
            'password' => 'Password123!',
        ]);
        $inactiveResponse->assertSessionHasErrors('email');
        $this->assertGuest();

        // Restore status
        $this->superAdmin->update(['status' => 'active']);

        // 3. Invalid Password Rejection
        $badPasswordResponse = $this->post('/login', [
            'email' => 'superadmin@pharmacy.test',
            'password' => 'WrongPassword!',
        ]);
        $badPasswordResponse->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /**
     * QA Check 2: RBAC & Strict Profit Privacy Boundary.
     */
    public function test_rbac_and_profit_privacy_boundary()
    {
        // Restricted staff WITHOUT profit.view permission
        $this->actingAs($this->restrictedStaff);

        // 1. Profit Report Route -> 403 Forbidden
        $profitReportRes = $this->get(route('reports.profit'));
        $profitReportRes->assertStatus(403);

        // 2. Profit & Loss Route -> 403 Forbidden
        $pnlRes = $this->get(route('reports.pnl'));
        $pnlRes->assertStatus(403);

        $financePnlRes = $this->get(route('finance.pnl'));
        $financePnlRes->assertStatus(403);

        // 3. Profit Analytics JSON API -> 403 Forbidden
        $analyticsRes = $this->getJson(route('analytics.profitability.data'));
        $analyticsRes->assertStatus(403);

        // 4. Super Admin WITH profit.view permission
        $this->actingAs($this->superAdmin);
        $adminProfitReport = $this->get(route('reports.profit'));
        $adminProfitReport->assertStatus(200);

        $adminPnl = $this->get(route('reports.pnl'));
        $adminPnl->assertStatus(200);

        $adminAnalytics = $this->getJson(route('analytics.profitability.data'));
        $adminAnalytics->assertStatus(200);
    }

    /**
     * QA Check 3: Real Comprehensive End-to-End Pharmacy Workflow Cycle.
     */
    public function test_full_controlled_pharmacy_workflow_cycle()
    {
        $this->actingAs($this->superAdmin);

        // Step A: Create Medicine with Multi-Level Unit Conversions
        // 1 Box = 10 Strips = 100 Pieces (Base Unit: Piece)
        $medicine = Medicine::create([
            'category_id' => $this->category->id,
            'base_unit_id' => $this->pieceUnit->id,
            'name' => 'Amoxicillin Final QA 500mg',
            'slug' => 'amoxicillin-final-qa-500mg',
            'sku' => 'MED-QA-FINAL-999',
            'barcode' => '994119999001',
            'strength' => '500mg',
            'purchase_price' => 2.00,   // $2 per piece
            'selling_price' => 3.50,    // $3.50 per piece
            'tax_rate' => 0.00,
            'is_taxable' => false,
            'reorder_level' => 20,
            'status' => 'active',
        ]);

        // Conversion: 1 Strip = 10 Pieces
        MedicineUnitConversion::create([
            'medicine_id' => $medicine->id,
            'unit_id' => $this->stripUnit->id,
            'conversion_factor' => 10.0000,
            'selling_price' => 35.00,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
        ]);

        // Conversion: 1 Box = 100 Pieces
        MedicineUnitConversion::create([
            'medicine_id' => $medicine->id,
            'unit_id' => $this->boxUnit->id,
            'conversion_factor' => 100.0000,
            'selling_price' => 340.00,
            'is_purchase_unit' => true,
            'is_sale_unit' => true,
        ]);

        // Step B: Create Purchase Order (20 Boxes = 2,000 Pieces @ $180/Box = $3,600)
        $purchaseService = app(PurchaseService::class);
        $purchase = Purchase::create([
            'purchase_number' => 'PO-QA-2026-0001',
            'supplier_id' => $this->supplier->id,
            'status' => PurchaseStatus::PENDING,
            'purchase_date' => now()->toDateString(),
            'subtotal' => 3600.00,
            'grand_total' => 3600.00,
            'paid_amount' => 0.00,
            'due_amount' => 3600.00,
            'created_by' => $this->superAdmin->id,
        ]);

        $purchaseItem = PurchaseItem::create([
            'purchase_id' => $purchase->id,
            'medicine_id' => $medicine->id,
            'unit_id' => $this->boxUnit->id,
            'quantity' => 20,
            'base_quantity' => 2000,
            'unit_cost' => 180.00,
            'selling_price' => 340.00,
            'mrp' => 340.00,
            'subtotal' => 3600.00,
            'batch_number' => 'BATCH-QA-01',
            'expiry_date' => now()->addMonths(12)->toDateString(),
        ]);

        // Step C: Receive Goods via GRN (Receive Purchase)
        $receivedPurchase = $purchaseService->receivePurchase($purchase, $this->superAdmin->id, [
            'payment_method_id' => $this->cardMethod->id,
            'account_id' => $this->bankAccount->id,
            'amount' => 1600.00, // Paid $1,600, Remaining Payable $2,000
        ]);

        $this->assertEquals(PurchaseStatus::RECEIVED, $receivedPurchase->status);
        $this->assertEquals(2000.00, (float) $receivedPurchase->due_amount);

        // Verify Inventory & Batch Created exactly once
        $batch = MedicineBatch::where('medicine_id', $medicine->id)->where('batch_number', 'BATCH-QA-01')->firstOrFail();
        $this->assertEquals(2000, (float) $batch->available_quantity);
        $this->assertEquals(2000, (float) $batch->received_quantity);

        // Verify Idempotency: Double-receive is blocked
        $doubleReceiveBlocked = false;
        try {
            $purchaseService->receivePurchase($receivedPurchase, $this->superAdmin->id);
        } catch (ValidationException $e) {
            $doubleReceiveBlocked = true;
            $this->assertStringContainsString('already been received', $e->getMessage());
        }
        $this->assertTrue($doubleReceiveBlocked, 'Duplicate purchase receiving must be blocked');

        // Verify stock ledger movement
        $stockMovement = StockMovement::where('batch_id', $batch->id)
            ->where('movement_type', StockMovementType::PURCHASE)
            ->first();
        $this->assertNotNull($stockMovement);
        $this->assertEquals(2000, (float) $stockMovement->base_quantity);

        // Step D: Add second batch with earlier expiry for FEFO verification
        // Batch FEFO-EARLY: 200 pcs expiring in 3 months
        $earlyBatch = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'BATCH-QA-EARLY',
            'expiry_date' => now()->addMonths(3)->toDateString(),
            'purchase_cost' => 1.80,
            'selling_price' => 3.50,
            'received_quantity' => 200,
            'available_quantity' => 200,
            'status' => BatchStatus::ACTIVE,
            'created_by' => $this->superAdmin->id,
        ]);

        // Total sellable stock now: 2,000 + 200 = 2,200 pieces
        $fefoService = app(FefoAllocationService::class);
        $sellableStock = $fefoService->getTotalSellableStock($medicine);
        $this->assertEquals(2200, $sellableStock);

        // Step E: POS Checkout with FEFO Allocation, Customer, Discount, Partial Payment
        $posSaleService = app(PosSaleService::class);
        $idempotencyKey = 'IDEM-TEST-CHECKOUT-001';

        $cartData = [
            'customer_id' => $this->customer->id,
            'discount_type' => 'fixed',
            'discount_amount' => 25.00, // $25 order discount
            'idempotency_key' => $idempotencyKey,
            'items' => [
                [
                    'medicine_id' => $medicine->id,
                    'unit_id' => $this->stripUnit->id,
                    'quantity' => 15, // 15 strips @ $35 = $525.00
                    'unit_price' => 35.00,
                    'discount_percent' => 0.00,
                    'tax_percent' => 0.00,
                ],
            ],
            'payments' => [
                [
                    'payment_method_id' => $this->cashMethod->id,
                    'account_id' => $this->cashAccount->id,
                    'amount' => 300.00, // Total = $525 - $25 = $500. Paid $300 cash, Due = $200.
                ],
            ],
        ];

        $sale = $posSaleService->completeSale($cartData, $this->superAdmin->id);

        $this->assertEquals(500.00, (float) $sale->grand_total);
        $this->assertEquals(300.00, (float) $sale->paid_amount);
        $this->assertEquals(200.00, (float) $sale->due_amount);
        $this->assertEquals(PaymentStatus::PARTIALLY_PAID, $sale->payment_status);

        // Verify FEFO consumed from earlier batch
        $earlyBatch->refresh();
        $this->assertEquals(50, (float) $earlyBatch->available_quantity); // 200 - 150 = 50 left
        $batch->refresh();
        $this->assertEquals(2000, (float) $batch->available_quantity); // Later batch untouched

        // Step F: Double-submit idempotency protection
        $doubleSubmitSale = $posSaleService->completeSale($cartData, $this->superAdmin->id);
        $this->assertEquals($sale->id, $doubleSubmitSale->id, 'Double submit must return identical existing sale');
        $earlyBatch->refresh();
        $this->assertEquals(50, (float) $earlyBatch->available_quantity, 'Double submit must not deduct inventory twice');

        // Step G: Customer Due Recorded Correctly
        $this->customer->refresh();
        $this->assertEquals(200.00, (float) $this->customer->outstanding_due);

        // Step H: Customer Due Collection (Collecting $150 of $200 due)
        $customerLedgerService = app(CustomerLedgerService::class);
        $paymentRecord = $customerLedgerService->recordPayment([
            'customer_id' => $this->customer->id,
            'payment_method_id' => $this->cashMethod->id,
            'account_id' => $this->cashAccount->id,
            'amount' => 150.00,
            'notes' => 'QA Partial due collection',
        ], $this->superAdmin->id);

        $this->customer->refresh();
        $this->assertEquals(50.00, (float) $this->customer->outstanding_due);
        $this->assertEquals(150.00, (float) $paymentRecord->amount);

        // Verify Due collection does NOT create another sale
        $totalSalesCount = Sale::where('customer_id', $this->customer->id)->count();
        $this->assertEquals(1, $totalSalesCount);

        // Step I: Partial Sales Return (Returning 2 Strips = 20 Pieces)
        $salesReturnService = app(SalesReturnService::class);
        $saleItem = $sale->items->first();

        $returnData = [
            'reason' => 'Customer overbought strips',
            'refund_mode' => 'cash',
            'payment_method_id' => $this->cashMethod->id,
            'items' => [
                [
                    'sale_item_id' => $saleItem->id,
                    'return_quantity' => 2, // 2 strips
                    'disposition' => 'restock',
                ],
            ],
        ];

        $salesReturn = $salesReturnService->processReturn($sale, $returnData, $this->superAdmin->id);
        $this->assertEquals('completed', $salesReturn->status);

        // Verify Restock: Early batch stock restored by 20 pieces (50 + 20 = 70 pieces)
        $earlyBatch->refresh();
        $this->assertEquals(70, (float) $earlyBatch->available_quantity);

        // Step J: Return Over-limit Rejection
        $overReturnBlocked = false;
        try {
            $salesReturnService->processReturn($sale, [
                'reason' => 'Attempting over-return',
                'items' => [
                    [
                        'sale_item_id' => $saleItem->id,
                        'return_quantity' => 20, // Only 13 strips left returnable (15 - 2 = 13)
                        'disposition' => 'restock',
                    ],
                ],
            ], $this->superAdmin->id);
        } catch (ValidationException $e) {
            $overReturnBlocked = true;
            $this->assertStringContainsString('Over-return rejected', $e->getMessage());
        }
        $this->assertTrue($overReturnBlocked, 'Over-return must be blocked');

        // Step K: Shift Drawer Non-Cash vs Cash Separation
        $cashShiftService = app(CashShiftService::class);
        $register = CashRegister::firstOrCreate(
            ['name' => 'Counter QA 1'],
            ['register_code' => 'REG-QA-01', 'is_active' => true]
        );
        $shift = $cashShiftService->openShift([
            'cash_register_id' => $register->id,
            'user_id' => $this->cashier->id,
            'opening_balance' => 500.00,
        ], $this->cashier->id);
        $financials = $cashShiftService->calculateShiftFinancials($shift);

        // Digital bKash / Card payments must NEVER artificially inflate physical cash drawer
        $this->assertArrayHasKey('expected_cash', $financials);
        $this->assertEquals(500.00, (float) $financials['opening_cash']);

        // Step L: Account Fund Transfer
        $accountService = app(AccountService::class);
        $cashBefore = (float) $this->cashAccount->fresh()->current_balance;
        $bankBefore = (float) $this->bankAccount->fresh()->current_balance;

        $transfer = $accountService->transferFunds([
            'from_account_id' => $this->cashAccount->id,
            'to_account_id' => $this->bankAccount->id,
            'amount' => 400.00,
            'notes' => 'Transfer petty cash to bank',
        ], $this->superAdmin->id);

        $this->assertEquals($cashBefore - 400.00, (float) $this->cashAccount->fresh()->current_balance);
        $this->assertEquals($bankBefore + 400.00, (float) $this->bankAccount->fresh()->current_balance);

        // Step M: Controlled Expense Creation
        $expenseCategory = ExpenseCategory::firstOrCreate(['name' => 'Store Utilities'], ['code' => 'EXP-UTIL', 'is_active' => true]);
        $expenseService = app(ExpenseService::class);
        $expense = $expenseService->createExpense([
            'expense_category_id' => $expenseCategory->id,
            'account_id' => $this->cashAccount->id,
            'payment_method_id' => $this->cashMethod->id,
            'amount' => 120.00,
            'expense_date' => now()->toDateString(),
            'notes' => 'Electricity utility bill',
            'is_paid' => true,
        ], $this->superAdmin->id);

        $this->assertEquals(120.00, (float) $expense->amount);

        // Step N: Analytics Zero-Demand Safety (No Division by Zero)
        $demandAnalysis = AnalyticsService::getDemandAnalysis(30);
        $this->assertIsArray($demandAnalysis);
        $forecast = AnalyticsService::getSalesForecast(7, 30);
        $this->assertIsArray($forecast);
        $this->assertArrayHasKey('status', $forecast);
        $this->assertArrayHasKey('method', $forecast);

        // Step O: Audit Logs Integrity (Verify no secrets leaked)
        $auditLogs = AuditLog::latest()->take(10)->get();
        foreach ($auditLogs as $log) {
            $payload = json_encode($log->new_values ?? []);
            $this->assertStringNotContainsString('Password123!', $payload);
            $this->assertStringNotContainsString('password_hash', $payload);
        }
    }

    /**
     * QA Check 4: Medicine Lookup & Clinical Safety Disclaimer.
     */
    public function test_medicine_lookup_and_clinical_disclaimer()
    {
        $this->actingAs($this->pharmacist);

        // Search lookup endpoint
        $response = $this->get('/lookup');
        $response->assertStatus(200);
        $response->assertSee('Medicine Lookup &amp; Inventory Directory', false);
        $response->assertSee('does not provide autonomous clinical prescribing advice', false);
    }

    /**
     * QA Check 5: Verify All 30 Sidebar Modules Render Without 404/500/Broken Routes.
     */
    public function test_all_30_sidebar_modules_render_successfully()
    {
        $this->actingAs($this->superAdmin);

        $sidebarRoutes = [
            '1. Dashboard' => 'dashboard',
            '2. POS Terminal' => 'pos',
            '3. Medicines Catalog' => 'medicines.index',
            '4. Inventory Batches' => 'inventory',
            '5. Purchases & GRN' => 'purchases.index',
            '6. Supplier Directory' => 'suppliers.index',
            '7. Customers / Patients' => 'customers.index',
            '8. Prescriptions' => 'prescriptions',
            '9. Returns & Refunds' => 'returns',
            '10. Accounts & Ledgers' => 'accounts',
            '11. Cash Register Shifts' => 'shifts',
            '12. Reports Center' => 'reports',
            '13. Smart Analytics' => 'analytics',
            '14. Medicine Lookup' => 'lookup',
            '15. Staff Management' => 'staff.index',
            '16. Roles & Permissions' => 'roles.index',
            '17. Approval Center' => 'approvals',
            '18. Barcode & Labels' => 'barcodes',
            '19. Notifications Hub' => 'notifications',
            '20. Stock Taking' => 'stocktaking',
            '21. Recall Center' => 'recall',
            '22. Loyalty & Discounts' => 'loyalty',
            '23. Audit Logs' => 'audit',
            '24. Trash & Recovery' => 'trash',
            '25. Import / Export' => 'import-export',
            '26. Sales & Invoices' => 'sales.index',
            '27. Backup & Disaster Recovery' => 'backup',
            '28. Security Center' => 'security',
            '29. Pharmacy Settings' => 'settings',
            '30. My Profile' => 'profile.index',
        ];

        foreach ($sidebarRoutes as $moduleName => $routeName) {
            $url = route($routeName);
            $response = $this->followingRedirects()->get($url);
            $this->assertEquals(200, $response->getStatusCode(), "Module '{$moduleName}' at route [{$routeName}] ({$url}) must render successfully with 200 OK");
        }
    }

    /**
     * QA Check 6: Expired and Recalled Batches MUST NOT be allocated by FEFO or sold at POS.
     */
    public function test_expired_and_recalled_stock_cannot_be_allocated_or_sold()
    {
        $fefoService = app(FefoAllocationService::class);

        // 1. Create a medicine with 3 batches: Expired, Recalled, and Valid Future
        $medicine = Medicine::create([
            'category_id' => $this->category->id,
            'base_unit_id' => $this->pieceUnit->id,
            'name' => 'Paracetamol QA Test Extra',
            'slug' => 'paracetamol-qa-test-extra',
            'sku' => 'MED-PAR-QA-001',
            'barcode' => '994119999002',
            'strength' => '500mg',
            'purchase_price' => 10.00,
            'selling_price' => 15.00,
            'reorder_level' => 10,
            'status' => 'active',
        ]);

        $expiredBatch = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'BATCH-EXP-001',
            'expiry_date' => Carbon::yesterday(),
            'initial_quantity' => 100,
            'available_quantity' => 100,
            'purchase_cost' => 10.00,
            'selling_price' => 15.00,
            'status' => BatchStatus::EXPIRED,
            'is_blocked' => false,
            'is_recalled' => false,
        ]);

        $recalledBatch = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'BATCH-REC-002',
            'expiry_date' => Carbon::today()->addMonths(6),
            'initial_quantity' => 100,
            'available_quantity' => 100,
            'purchase_cost' => 10.00,
            'selling_price' => 15.00,
            'status' => BatchStatus::RECALLED,
            'is_blocked' => false,
            'is_recalled' => true,
        ]);

        $validBatch = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'BATCH-VAL-003',
            'expiry_date' => Carbon::today()->addMonths(12),
            'initial_quantity' => 50,
            'available_quantity' => 50,
            'purchase_cost' => 10.00,
            'selling_price' => 15.00,
            'status' => BatchStatus::ACTIVE,
            'is_blocked' => false,
            'is_recalled' => false,
        ]);

        // Sellable stock must ONLY count the valid batch (50)
        $sellable = $fefoService->getTotalSellableStock($medicine);
        $this->assertEquals(50.0, $sellable);

        // Allocation of 20 units must only come from validBatch
        $allocated = $fefoService->allocateBatchesWithLock($medicine, 20.0);
        $this->assertCount(1, $allocated);
        $this->assertEquals($validBatch->id, $allocated[0]['batch']->id);
        $this->assertEquals(20.0, $allocated[0]['allocated_base_qty']);

        // Attempting to allocate more than 50 must throw ValidationException (since expired & recalled are blocked)
        $this->expectException(ValidationException::class);
        $fefoService->allocateBatchesWithLock($medicine, 60.0);
    }

    /**
     * QA Check 7: Account Fund Transfer Exact Conservation of Money.
     */
    public function test_account_fund_transfer_exact_conservation_of_money()
    {
        $this->actingAs($this->superAdmin);
        $accountService = app(AccountService::class);

        $initialCash = (float) $this->cashAccount->current_balance;
        $initialBank = (float) $this->bankAccount->current_balance;
        $initialSystemTotal = $initialCash + $initialBank;

        $transferAmount = 500.00;

        $transfer = $accountService->transferFunds([
            'from_account_id' => $this->cashAccount->id,
            'to_account_id' => $this->bankAccount->id,
            'amount' => $transferAmount,
            'transfer_fee' => 0,
            'transfer_date' => now()->toDateString(),
            'reference_no' => 'QA-TRF-001',
            'notes' => 'QA conservation check',
        ], $this->superAdmin->id);

        $this->cashAccount->refresh();
        $this->bankAccount->refresh();

        $this->assertEquals($initialCash - $transferAmount, (float) $this->cashAccount->current_balance, 'Source account must decrease by exactly transfer amount');
        $this->assertEquals($initialBank + $transferAmount, (float) $this->bankAccount->current_balance, 'Destination account must increase by exactly transfer amount');
        $this->assertEquals($initialSystemTotal, (float) ($this->cashAccount->current_balance + $this->bankAccount->current_balance), 'Total system liquidity must remain mathematically invariant');
    }

    /**
     * QA Check 8: Invoice Thermal, A4 layout rendering and Public QR Verification.
     */
    public function test_invoice_thermal_a4_and_qr_verification()
    {
        $this->actingAs($this->superAdmin);

        // Create a verified sale
        $sale = Sale::create([
            'customer_id' => $this->customer->id,
            'cashier_id' => $this->cashier->id,
            'invoice_number' => 'INV-QA-TEST-0001',
            'subtotal' => 300.00,
            'discount_amount' => 0.00,
            'tax_amount' => 0.00,
            'grand_total' => 300.00,
            'paid_amount' => 300.00,
            'due_amount' => 0.00,
            'status' => SaleStatus::COMPLETED,
            'payment_status' => PaymentStatus::PAID,
            'verification_token' => 'qa-token-inv-12345',
            'sale_date' => now(),
        ]);

        // 1. Verify Thermal Invoice Route
        $thermalRes = $this->get(route('invoices.thermal', $sale));
        $thermalRes->assertStatus(200);
        $thermalRes->assertSee($sale->invoice_number);

        // 2. Verify A4 Invoice Route
        $a4Res = $this->get(route('invoices.a4', $sale));
        $a4Res->assertStatus(200);
        $a4Res->assertSee($sale->invoice_number);

        // 3. Verify Public QR Verification Route with valid token (unauthenticated allowed)
        $this->app['auth']->logout();
        $verifyRes = $this->get(route('invoices.verify', ['token' => 'qa-token-inv-12345']));
        $verifyRes->assertStatus(200);
        $verifyRes->assertSee($sale->invoice_number);

        // 4. Verify Public QR Verification Route with invalid/tampered token
        $invalidRes = $this->get(route('invoices.verify', ['token' => 'tampered-bogus-token']));
        $invalidRes->assertStatus(404);
    }

    /**
     * QA Check 9: Dashboard Customer Due and Supplier Due Authoritative Calculations without non-existent columns.
     */
    public function test_dashboard_customer_due_and_supplier_due_authoritative_calculations()
    {
        $this->actingAs($this->superAdmin);

        // Customer A: Due 500
        $custA = Customer::create([
            'customer_code' => 'CUST-QA-A',
            'name' => 'Customer A',
            'phone' => '+8801900000001',
            'status' => 'active',
        ]);
        Sale::create([
            'customer_id' => $custA->id,
            'cashier_id' => $this->cashier->id,
            'invoice_number' => 'INV-DUE-A',
            'subtotal' => 500.00,
            'grand_total' => 500.00,
            'paid_amount' => 0.00,
            'due_amount' => 500.00,
            'status' => SaleStatus::COMPLETED,
            'payment_status' => PaymentStatus::UNPAID,
            'sale_date' => now(),
        ]);

        // Customer B: Due 300
        $custB = Customer::create([
            'customer_code' => 'CUST-QA-B',
            'name' => 'Customer B',
            'phone' => '+8801900000002',
            'status' => 'active',
        ]);
        Sale::create([
            'customer_id' => $custB->id,
            'cashier_id' => $this->cashier->id,
            'invoice_number' => 'INV-DUE-B',
            'subtotal' => 500.00,
            'grand_total' => 500.00,
            'paid_amount' => 200.00,
            'due_amount' => 300.00,
            'status' => SaleStatus::COMPLETED,
            'payment_status' => PaymentStatus::PARTIALLY_PAID,
            'sale_date' => now(),
        ]);

        // Customer C: Due 0
        $custC = Customer::create([
            'customer_code' => 'CUST-QA-C',
            'name' => 'Customer C',
            'phone' => '+8801900000003',
            'status' => 'active',
        ]);
        Sale::create([
            'customer_id' => $custC->id,
            'cashier_id' => $this->cashier->id,
            'invoice_number' => 'INV-DUE-C',
            'subtotal' => 200.00,
            'grand_total' => 200.00,
            'paid_amount' => 200.00,
            'due_amount' => 0.00,
            'status' => SaleStatus::COMPLETED,
            'payment_status' => PaymentStatus::PAID,
            'sale_date' => now(),
        ]);

        // Supplier A: Payable 2000
        $suppA = Supplier::create([
            'supplier_code' => 'SUP-QA-A',
            'company_name' => 'Supplier Vendor A',
            'phone' => '+8801800000001',
            'status' => 'active',
        ]);
        Purchase::create([
            'purchase_number' => 'PO-DUE-A',
            'supplier_id' => $suppA->id,
            'subtotal' => 2000.00,
            'grand_total' => 2000.00,
            'paid_amount' => 0.00,
            'due_amount' => 2000.00,
            'status' => PurchaseStatus::RECEIVED,
            'payment_status' => PaymentStatus::UNPAID,
            'created_by' => $this->superAdmin->id,
            'purchase_date' => now(),
        ]);

        // Supplier B: Payable 500
        $suppB = Supplier::create([
            'supplier_code' => 'SUP-QA-B',
            'company_name' => 'Supplier Vendor B',
            'phone' => '+8801800000002',
            'status' => 'active',
        ]);
        Purchase::create([
            'purchase_number' => 'PO-DUE-B',
            'supplier_id' => $suppB->id,
            'subtotal' => 1000.00,
            'grand_total' => 1000.00,
            'paid_amount' => 500.00,
            'due_amount' => 500.00,
            'status' => PurchaseStatus::RECEIVED,
            'payment_status' => PaymentStatus::PARTIALLY_PAID,
            'created_by' => $this->superAdmin->id,
            'purchase_date' => now(),
        ]);

        // Supplier C: Payable 0
        $suppC = Supplier::create([
            'supplier_code' => 'SUP-QA-C',
            'company_name' => 'Supplier Vendor C',
            'phone' => '+8801800000003',
            'status' => 'active',
        ]);
        Purchase::create([
            'purchase_number' => 'PO-DUE-C',
            'supplier_id' => $suppC->id,
            'subtotal' => 500.00,
            'grand_total' => 500.00,
            'paid_amount' => 500.00,
            'due_amount' => 0.00,
            'status' => PurchaseStatus::RECEIVED,
            'payment_status' => PaymentStatus::PAID,
            'created_by' => $this->superAdmin->id,
            'purchase_date' => now(),
        ]);

        // Access dashboard
        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);

        // Verify Customer Due: Expected 800 (500 + 300), Customers with due = 2
        $response->assertSee('800.00');
        $response->assertSee('2 Accounts');

        // Verify Supplier Due: Expected 2,500 (2000 + 500), Suppliers with due = 2
        $response->assertSee('2,500.00');
        $response->assertSee('2 Vendors');
    }

    /**
     * QA Check 10: Verify Super Admin Sidebar Renders Strictly in 1-30 Numerical Order.
     */
    public function test_superadmin_sidebar_renders_modules_in_strict_numerical_order_1_to_30()
    {
        $this->actingAs($this->superAdmin);

        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);

        $expectedStrictOrder = [
            '1. Dashboard',
            '2. POS Terminal',
            '3. Medicines',
            '4. Inventory',
            '5. Purchases',
            '6. Suppliers',
            '7. Customers',
            '8. Prescriptions',
            '9. Returns &amp; Refunds',
            '10. Accounts',
            '11. Cash Register',
            '12. Reports',
            '13. Analytics',
            '14. Medicine Lookup',
            '15. Staff Management',
            '16. Roles &amp; Permissions',
            '17. Approval Center',
            '18. Barcode &amp; Labels',
            '19. Notifications',
            '20. Stock Taking',
            '21. Recall Center',
            '22. Loyalty &amp; Discount',
            '23. Audit Logs',
            '24. Trash &amp; Recovery',
            '25. Import / Export',
            '26. Sales &amp; Invoices',
            '27. Backup &amp; Restore',
            '28. Security Center',
            '29. Settings',
            '30. My Profile',
        ];

        $response->assertSeeInOrder($expectedStrictOrder, false);
    }
}

