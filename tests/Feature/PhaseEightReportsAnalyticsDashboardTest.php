<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CashRegister;
use App\Models\CashShift;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\GenericName;
use App\Models\OtherIncome;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\Prescription;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\ReportService;
use Carbon\Carbon;
use Database\Seeders\PharmacyMasterSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseEightReportsAnalyticsDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $staffUser;
    protected Role $adminRole;
    protected Role $staffRole;
    protected MedicineCategory $category;
    protected GenericName $generic;
    protected Manufacturer $manufacturer;
    protected Unit $unit;
    protected Supplier $supplier;
    protected Customer $customer;
    protected Account $cashAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->adminUser = User::where('email', 'superadmin@pharmacy.test')->first();
        $this->staffUser = User::where('email', 'cashier@pharmacy.test')->first();

        $this->adminRole = Role::where('slug', 'admin')->first();
        $this->staffRole = Role::where('slug', 'cashier')->first();

        // Ensure admin has all permissions
        $this->adminRole->permissions()->sync(\App\Models\Permission::all());

        // Explicitly ensure staffUser does not have profit.view or reports.custom permission
        $this->staffRole->permissions()->detach(
            \App\Models\Permission::whereIn('slug', ['profit.view', 'reports.custom', 'analytics.profit'])->pluck('id')->toArray()
        );

        $this->category = MedicineCategory::first() ?? MedicineCategory::create(
            ['name' => 'Antibiotics', 'slug' => 'antibiotics', 'is_active' => true]
        );

        $this->generic = GenericName::first() ?? GenericName::create(
            ['name' => 'Amoxicillin', 'slug' => 'amoxicillin', 'is_active' => true]
        );

        $this->manufacturer = Manufacturer::first() ?? Manufacturer::create(
            ['name' => 'Novartis Pharma', 'slug' => 'novartis', 'is_active' => true]
        );

        $this->unit = Unit::first() ?? Unit::create(
            ['name' => 'Strip', 'slug' => 'strip', 'symbol' => 'stp', 'allow_decimal' => false, 'is_active' => true]
        );

        $this->supplier = Supplier::first() ?? Supplier::create([
            'name' => 'Novartis Global Supply',
            'contact_person' => 'John Vendor',
            'phone' => '+1 555 100 200',
            'email' => 'supply@novartis.com',
            'payable_balance' => 0.0,
            'status' => 'active',
        ]);

        $this->customer = Customer::first() ?? Customer::create([
            'name' => 'Alice Patient',
            'phone' => '+1 555 300 400',
            'email' => 'alice@patient.com',
            'due_balance' => 0.0,
            'status' => 'active',
        ]);

        $this->cashAccount = Account::first() ?? Account::create(
            ['account_number' => 'CASH-MAIN', 'name' => 'Main Cash Drawer', 'type' => 'cash', 'balance' => 10000.0, 'status' => 'active']
        );
    }

    private function createMedicine(string $name, float $buyPrice = 10.0, float $sellPrice = 15.0, int $stock = 50, ?string $expiryDate = null): array
    {
        $med = Medicine::create([
            'name' => $name,
            'slug' => \Illuminate\Support\Str::slug($name . '-' . uniqid()),
            'sku' => 'SKU-' . strtoupper(substr(md5($name), 0, 8)),
            'category_id' => $this->category->id,
            'generic_id' => $this->generic->id,
            'manufacturer_id' => $this->manufacturer->id,
            'base_unit_id' => $this->unit->id,
            'purchase_price' => $buyPrice,
            'selling_price' => $sellPrice,
            'reorder_level' => 10,
            'status' => 'active',
        ]);

        $expiry = $expiryDate ?? now()->addMonths(12)->toDateString();

        $batch = MedicineBatch::create([
            'medicine_id' => $med->id,
            'supplier_id' => $this->supplier->id,
            'batch_number' => 'BAT-' . strtoupper(substr(md5($name . microtime()), 0, 6)),
            'purchase_cost' => $buyPrice,
            'selling_price' => $sellPrice,
            'received_quantity' => $stock,
            'available_quantity' => $stock,
            'expiry_date' => $expiry,
            'status' => \App\Enums\BatchStatus::ACTIVE,
            'created_by' => $this->adminUser->id,
        ]);

        return [$med, $batch];
    }

    /**
     * Requirement 117: TEST — SALES REPORT
     */
    public function test_sales_report_calculates_correct_totals_and_filters_by_date(): void
    {
        [$med, $batch] = $this->createMedicine('Amoxicillin 500mg', 10.0, 20.0, 100);

        $sale1 = Sale::create([
            'invoice_number' => 'INV-TEST-001',
            'customer_id' => $this->customer->id,
            'cashier_id' => $this->adminUser->id,
            'sale_date' => now()->startOfDay()->addHours(2),
            'subtotal' => 200.0,
            'discount_amount' => 10.0,
            'tax_amount' => 10.0,
            'grand_total' => 200.0,
            'paid_amount' => 150.0,
            'due_amount' => 50.0,
            'status' => 'completed',
        ]);

        SaleItem::create([
            'sale_id' => $sale1->id,
            'medicine_id' => $med->id,
            'batch_id' => $batch->id,
            'unit_id' => $this->unit->id,
            'quantity' => 10,
            'base_quantity' => 10,
            'unit_price' => 20.0,
            'unit_cost' => 10.0,
            'subtotal' => 200.0,
        ]);

        $report = ReportService::getSalesReport(['period' => 'today']);

        $this->assertEquals(1, $report['summary']['sales_count']);
        $this->assertEquals(200.0, $report['summary']['gross_sales']);
        $this->assertEquals(10.0, $report['summary']['discounts']);
        $this->assertEquals(190.0, $report['summary']['net_sales']);
        $this->assertEquals(150.0, $report['summary']['paid']);
        $this->assertEquals(50.0, $report['summary']['due']);

        $response = $this->actingAs($this->adminUser)->get(route('reports.sales', ['period' => 'today']));
        $response->assertStatus(200);
        $response->assertSee('INV-TEST-001');
    }

    /**
     * Requirement 118: TEST — RETURN IMPACT
     */
    public function test_return_impact_deducts_from_net_sales_and_units_sold(): void
    {
        [$med, $batch] = $this->createMedicine('Ciprofloxacin 500mg', 8.0, 15.0, 50);

        $sale = Sale::create([
            'invoice_number' => 'INV-RET-001',
            'customer_id' => $this->customer->id,
            'cashier_id' => $this->adminUser->id,
            'sale_date' => now()->startOfDay()->addHours(1),
            'subtotal' => 150.0,
            'discount_amount' => 0.0,
            'tax_amount' => 0.0,
            'grand_total' => 150.0,
            'paid_amount' => 150.0,
            'due_amount' => 0.0,
            'status' => 'completed',
        ]);

        $saleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'medicine_id' => $med->id,
            'batch_id' => $batch->id,
            'unit_id' => $this->unit->id,
            'quantity' => 10,
            'base_quantity' => 10,
            'unit_price' => 15.0,
            'unit_cost' => 8.0,
            'subtotal' => 150.0,
        ]);

        // Process a return of 2 units (refund 30.0)
        $salesReturn = SalesReturn::create([
            'return_number' => 'RET-001',
            'sale_id' => $sale->id,
            'customer_id' => $this->customer->id,
            'created_by' => $this->adminUser->id,
            'approved_by' => $this->adminUser->id,
            'return_date' => now(),
            'subtotal' => 30.0,
            'total_refund_amount' => 30.0,
            'refunded_amount' => 30.0,
            'reason' => 'Patient allergy',
            'status' => 'completed',
        ]);

        SalesReturnItem::create([
            'sales_return_id' => $salesReturn->id,
            'sale_item_id' => $saleItem->id,
            'medicine_id' => $med->id,
            'batch_id' => $batch->id,
            'unit_id' => $this->unit->id,
            'return_quantity' => 2,
            'base_quantity' => 2,
            'unit_price' => 15.0,
            'subtotal' => 30.0,
        ]);

        $report = ReportService::getSalesReport(['period' => 'today']);

        $this->assertEquals(150.0, $report['summary']['gross_sales']);
        $this->assertEquals(30.0, $report['summary']['returns']);
        $this->assertEquals(120.0, $report['summary']['net_sales']);

        $medReport = ReportService::getMedicinePerformanceReport(['period' => 'today']);
        $firstItem = collect($medReport['items'])->firstWhere('medicine_id', $med->id);

        $this->assertNotNull($firstItem);
        $this->assertEquals(10, $firstItem['units_sold']);
        $this->assertEquals(2, $firstItem['units_returned']);
        $this->assertEquals(8, $firstItem['net_units_sold']);
    }

    /**
     * Requirement 119: TEST — PURCHASE REPORT
     */
    public function test_purchase_report_matches_known_transactions(): void
    {
        $purchase = Purchase::create([
            'purchase_number' => 'PO-TEST-881',
            'supplier_id' => $this->supplier->id,
            'created_by' => $this->adminUser->id,
            'purchase_date' => now()->toDateString(),
            'subtotal' => 5000.0,
            'tax_amount' => 250.0,
            'discount_amount' => 0.0,
            'grand_total' => 5250.0,
            'paid_amount' => 3250.0,
            'due_amount' => 2000.0,
            'status' => 'received',
        ]);

        $report = ReportService::getPurchaseReport(['period' => 'today']);

        $this->assertEquals(1, $report['summary']['purchase_count']);
        $this->assertEquals(5250.0, $report['summary']['total_purchases']);
        $this->assertEquals(3250.0, $report['summary']['paid']);
        $this->assertEquals(2000.0, $report['summary']['due']);

        $response = $this->actingAs($this->adminUser)->get(route('reports.purchases', ['period' => 'today']));
        $response->assertStatus(200);
        $response->assertSee('PO-TEST-881');
    }

    /**
     * Requirement 120: TEST — PROFIT REPORT & P&L CALCULATIONS
     * Net Sales = 10,000, COGS = 6,000, Other Income = 500, Expenses = 1,500
     * Expected: Gross Profit = 4,000, Net Profit = 3,000
     */
    public function test_profit_and_pnl_mathematical_integrity(): void
    {
        [$med, $batch] = $this->createMedicine('Paracetamol 500mg', 60.0, 100.0, 200);

        // Create Sale with Gross Sales 10,000, COGS 6,000 (100 units sold @ 100, cost 60)
        $sale = Sale::create([
            'invoice_number' => 'INV-PROF-001',
            'customer_id' => $this->customer->id,
            'cashier_id' => $this->adminUser->id,
            'sale_date' => now(),
            'subtotal' => 10000.0,
            'discount_amount' => 0.0,
            'tax_amount' => 0.0,
            'grand_total' => 10000.0,
            'paid_amount' => 10000.0,
            'due_amount' => 0.0,
            'status' => 'completed',
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'medicine_id' => $med->id,
            'batch_id' => $batch->id,
            'unit_id' => $this->unit->id,
            'quantity' => 100,
            'base_quantity' => 100,
            'unit_price' => 100.0,
            'unit_cost' => 60.0,
            'subtotal' => 10000.0,
        ]);

        // Other Income = 500
        $incCat = \App\Models\IncomeCategory::first() ?? \App\Models\IncomeCategory::create(['name' => 'Consultancy', 'code' => 'INC-CAT-01', 'is_active' => true]);
        OtherIncome::create([
            'income_number' => 'INC-001',
            'income_category_id' => $incCat->id,
            'account_id' => $this->cashAccount->id,
            'amount' => 500.0,
            'income_date' => now()->toDateString(),
            'source' => 'Consultancy & Blood Pressure Check',
            'created_by' => $this->adminUser->id,
        ]);

        // Operating Expenses = 1500
        $expCat = ExpenseCategory::first() ?? ExpenseCategory::create(['name' => 'Utilities', 'code' => 'EXP-UTIL', 'is_active' => true]);
        Expense::create([
            'expense_number' => 'EXP-UTIL-01',
            'account_id' => $this->cashAccount->id,
            'expense_category_id' => $expCat->id,
            'amount' => 1500.0,
            'expense_date' => now()->toDateString(),
            'status' => 'approved',
            'created_by' => $this->adminUser->id,
        ]);

        $profitReport = ReportService::getProfitReport(['period' => 'today']);

        $this->assertEquals(10000.0, $profitReport['summary']['net_sales']);
        $this->assertEquals(6000.0, $profitReport['summary']['cogs']);
        $this->assertEquals(4000.0, $profitReport['summary']['gross_profit']);
        $this->assertEquals(500.0, $profitReport['summary']['other_income']);
        $this->assertEquals(1500.0, $profitReport['summary']['expenses']);
        $this->assertEquals(3000.0, $profitReport['summary']['net_profit']);

        $pnl = ReportService::getProfitAndLossReport(['period' => 'today']);
        $this->assertEquals(4000.0, $pnl['gross_profit']);
        $this->assertEquals(3000.0, $pnl['net_profit']);
    }

    /**
     * Requirement 121: TEST — PROFIT PERMISSION STRICT PROTECTION
     */
    public function test_profit_endpoints_return_403_for_unauthorized_user(): void
    {
        // 1. Direct URL to profit report
        $res1 = $this->actingAs($this->staffUser)->get(route('reports.profit'));
        $res1->assertStatus(403);

        // 2. Direct URL to P&L report
        $res2 = $this->actingAs($this->staffUser)->get(route('reports.pnl'));
        $res2->assertStatus(403);

        // 3. API endpoint for profitability data
        $res3 = $this->actingAs($this->staffUser)->get(route('analytics.profitability.data'));
        $res3->assertStatus(403);

        // Super Admin must have full access (200)
        $this->actingAs($this->adminUser)->get(route('reports.profit'))->assertStatus(200);
        $this->actingAs($this->adminUser)->get(route('reports.pnl'))->assertStatus(200);
    }

    /**
     * Requirement 122: TEST — INVENTORY VALUATION AT COST
     */
    public function test_inventory_valuation_uses_batch_cost_price(): void
    {
        [$med, $batch] = $this->createMedicine('Insulin Glargine', 100.0, 150.0, 10);

        $report = ReportService::getInventoryReport();
        $item = collect($report['items'])->firstWhere('medicine_id', $med->id);

        $this->assertNotNull($item);
        $this->assertEquals(10, $item['total_stock']);
        $this->assertEquals(1000.0, $item['cost_value']); // 10 * 100
        $this->assertEquals(1500.0, $item['retail_value']); // 10 * 150
        $this->assertEquals(500.0, $item['potential_profit']);
    }

    /**
     * Requirement 123 & 124: TEST — NEAR EXPIRY & EXPIRED STOCK SEPARATION
     */
    public function test_near_expiry_and_expired_stock_are_isolated(): void
    {
        Setting::set('near_expiry_alert_days', 60);

        // Batch 1: Expires in 45 days (should be included in near expiry)
        $this->createMedicine('Azithromycin 250mg', 5.0, 8.0, 20, now()->addDays(45)->toDateString());

        // Batch 2: Expires in 90 days (should NOT be included in near expiry)
        $this->createMedicine('Vitamin C 500mg', 2.0, 4.0, 30, now()->addDays(90)->toDateString());

        // Batch 3: Expired 5 days ago (should be in expired report, blocked from sellable stock)
        [$expMed, $expBatch] = $this->createMedicine('Expired Drops', 3.0, 6.0, 15, now()->subDays(5)->toDateString());

        $nearExpiry = ReportService::getNearExpiryReport(60);
        $nearBatches = collect($nearExpiry['batches']);

        $this->assertTrue($nearBatches->contains('medicine_name', 'Azithromycin 250mg'));
        $this->assertFalse($nearBatches->contains('medicine_name', 'Vitamin C 500mg'));

        $expiredReport = ReportService::getExpiredReport();
        $expiredBatches = collect($expiredReport['batches']);

        $this->assertTrue($expiredBatches->contains('medicine_name', 'Expired Drops'));
        $this->assertEquals(45.0, $expiredReport['total_cost_loss']); // 15 units * $3
    }

    /**
     * Requirement 125: TEST — STOCK MOVEMENT AUDIT TRAIL
     */
    public function test_stock_movement_ledger_tracks_movements(): void
    {
        [$med, $batch] = $this->createMedicine('Metformin 850mg', 4.0, 7.0, 100);

        StockMovement::create([
            'medicine_id' => $med->id,
            'batch_id' => $batch->id,
            'unit_id' => $this->unit->id,
            'movement_type' => \App\Enums\StockMovementType::PURCHASE,
            'reference_type' => 'GRN',
            'reference_id' => 101,
            'quantity_in' => 100,
            'quantity_out' => 0,
            'base_quantity' => 100,
            'balance_after' => 100,
            'unit_cost' => 4.0,
            'total_cost' => 400.0,
            'user_id' => $this->adminUser->id,
            'created_at' => now(),
        ]);

        StockMovement::create([
            'medicine_id' => $med->id,
            'batch_id' => $batch->id,
            'unit_id' => $this->unit->id,
            'movement_type' => \App\Enums\StockMovementType::SALE,
            'reference_type' => 'Sale',
            'reference_id' => 201,
            'quantity_in' => 0,
            'quantity_out' => 20,
            'base_quantity' => 20,
            'balance_after' => 80,
            'unit_cost' => 4.0,
            'total_cost' => 80.0,
            'user_id' => $this->adminUser->id,
            'created_at' => now(),
        ]);

        StockMovement::create([
            'medicine_id' => $med->id,
            'batch_id' => $batch->id,
            'unit_id' => $this->unit->id,
            'movement_type' => \App\Enums\StockMovementType::SALES_RETURN,
            'reference_type' => 'SalesReturn',
            'reference_id' => 301,
            'quantity_in' => 5,
            'quantity_out' => 0,
            'base_quantity' => 5,
            'balance_after' => 85,
            'unit_cost' => 4.0,
            'total_cost' => 20.0,
            'user_id' => $this->adminUser->id,
            'created_at' => now(),
        ]);

        $report = ReportService::getStockMovementReport(['medicine_id' => $med->id]);

        $this->assertCount(3, $report['movements']);
    }

    /**
     * Requirement 126: TEST — CUSTOMER DUE RECONCILIATION
     */
    public function test_customer_due_does_not_double_count_payments(): void
    {
        // Sale 1,000, paid 600, due 400
        $sale = Sale::create([
            'invoice_number' => 'INV-DUE-01',
            'customer_id' => $this->customer->id,
            'cashier_id' => $this->adminUser->id,
            'sale_date' => now(),
            'subtotal' => 1000.0,
            'discount_amount' => 0.0,
            'tax_amount' => 0.0,
            'grand_total' => 1000.0,
            'paid_amount' => 600.0,
            'due_amount' => 400.0,
            'status' => 'completed',
        ]);

        $this->customer->update(['due_balance' => 400.0]);

        $report1 = ReportService::getCustomerReport();
        $cRec1 = $report1['customers']->firstWhere('id', $this->customer->id);
        $this->assertEquals(400.0, $cRec1['due_balance']);

        // Later payment of 200 reduces due to 200
        $sale->update(['paid_amount' => 800.0, 'due_amount' => 200.0]);
        $this->customer->update(['due_balance' => 200.0]);

        $report2 = ReportService::getCustomerReport();
        $cRec2 = $report2['customers']->firstWhere('id', $this->customer->id);
        $this->assertEquals(200.0, $cRec2['due_balance']);
        $this->assertEquals(1000.0, $cRec2['total_spent']); // Still 1,000, not 1,200
    }

    /**
     * Requirement 127: TEST — SUPPLIER PAYABLE
     */
    public function test_supplier_payable_matches_outstanding_obligations(): void
    {
        // Purchase $5,000, Paid $3,000, Due $2,000
        Purchase::create([
            'purchase_number' => 'PO-SUP-01',
            'supplier_id' => $this->supplier->id,
            'created_by' => $this->adminUser->id,
            'purchase_date' => now()->toDateString(),
            'subtotal' => 5000.0,
            'tax_amount' => 0.0,
            'discount_amount' => 0.0,
            'grand_total' => 5000.0,
            'paid_amount' => 3000.0,
            'due_amount' => 2000.0,
            'status' => 'received',
        ]);

        $this->supplier->update(['payable_balance' => 2000.0]);

        $report = ReportService::getSupplierReport();
        $sRec = $report['suppliers']->firstWhere('id', $this->supplier->id);

        $this->assertEquals(5000.0, $sRec['total_purchased']);
        $this->assertEquals(3000.0, $sRec['total_paid']);
        $this->assertEquals(2000.0, $sRec['payable_balance']);
    }

    /**
     * Requirement 132 & 133: TEST — STOCKOUT RISK & ZERO DEMAND HANDLING
     */
    public function test_stockout_risk_and_zero_demand_handling(): void
    {
        // Medicine A: 20 units stock, sells 10/day (300 in 30 days) -> 2 days of stock -> CRITICAL
        [$medA, $batchA] = $this->createMedicine('Drug Alpha', 5.0, 10.0, 20);

        $saleA = Sale::create([
            'invoice_number' => 'INV-RISK-01',
            'customer_id' => $this->customer->id,
            'cashier_id' => $this->adminUser->id,
            'sale_date' => now()->subDays(5),
            'subtotal' => 3000.0,
            'grand_total' => 3000.0,
            'paid_amount' => 3000.0,
            'due_amount' => 0.0,
            'status' => 'completed',
        ]);

        SaleItem::create([
            'sale_id' => $saleA->id,
            'medicine_id' => $medA->id,
            'batch_id' => $batchA->id,
            'unit_id' => $this->unit->id,
            'quantity' => 300,
            'base_quantity' => 300,
            'unit_price' => 10.0,
            'unit_cost' => 5.0,
            'subtotal' => 3000.0,
        ]);

        // Medicine B: 50 units stock, zero sales -> no division by zero error!
        [$medB, $batchB] = $this->createMedicine('Drug Beta Zero Sales', 5.0, 10.0, 50);

        $analysis = AnalyticsService::getDemandAnalysis(30);

        $itemA = collect($analysis['items'])->firstWhere('medicine_id', $medA->id);
        $this->assertNotNull($itemA);
        $this->assertEquals(2.0, $itemA['days_of_stock']);
        $this->assertEquals('CRITICAL', $itemA['stockout_risk']);

        $itemB = collect($analysis['items'])->firstWhere('medicine_id', $medB->id);
        $this->assertNotNull($itemB);
        $this->assertNull($itemB['days_of_stock']); // Zero demand handles cleanly without crashing
        $this->assertEquals('non_moving', $itemB['velocity_class']);
    }

    /**
     * Requirement 136 & 137: TEST — SALES FORECAST DETERMINISM & INSUFFICIENT DATA
     */
    public function test_sales_forecasting_determinism_and_insufficient_data(): void
    {
        // 1. With no sales: returns insufficient_data
        $fc1 = AnalyticsService::getSalesForecast(7, 30);
        $this->assertEquals('insufficient_data', $fc1['status']);
        $this->assertStringContainsString('Insufficient historical sales data', $fc1['message']);

        // 2. Create sales across 4 distinct days
        [$med, $batch] = $this->createMedicine('Atorvastatin', 10.0, 20.0, 100);

        for ($day = 4; $day >= 1; $day--) {
            $s = Sale::create([
                'invoice_number' => "INV-FC-0{$day}",
                'customer_id' => $this->customer->id,
                'cashier_id' => $this->adminUser->id,
                'sale_date' => now()->subDays($day)->startOfDay()->addHours(12),
                'subtotal' => 100.0,
                'grand_total' => 100.0,
                'paid_amount' => 100.0,
                'due_amount' => 0.0,
                'status' => 'completed',
            ]);

            SaleItem::create([
                'sale_id' => $s->id,
                'medicine_id' => $med->id,
                'batch_id' => $batch->id,
                'unit_id' => $this->unit->id,
                'quantity' => 5,
                'base_quantity' => 5,
                'unit_price' => 20.0,
                'unit_cost' => 10.0,
                'subtotal' => 100.0,
            ]);
        }

        $fc2 = AnalyticsService::getSalesForecast(7, 30);
        $this->assertEquals('success', $fc2['status']);
        $this->assertCount(7, $fc2['forecast_points']);
        $this->assertGreaterThan(0, $fc2['projected_total']);
    }

    /**
     * Requirement 138 & 139: TEST — DASHBOARD REAL DATA & PROFIT RBAC
     */
    public function test_dashboard_renders_real_database_metrics_and_hides_profit_without_permission(): void
    {
        [$med, $batch] = $this->createMedicine('Omeprazole 20mg', 10.0, 25.0, 40);

        Sale::create([
            'invoice_number' => 'INV-DASH-99',
            'customer_id' => $this->customer->id,
            'cashier_id' => $this->adminUser->id,
            'sale_date' => now(),
            'subtotal' => 250.0,
            'grand_total' => 250.0,
            'paid_amount' => 250.0,
            'due_amount' => 0.0,
            'status' => 'completed',
        ]);

        // As Admin: Profit is visible
        $resAdmin = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $resAdmin->assertStatus(200);
        $resAdmin->assertSee("Today's Profit");

        // As Staff (without profit.view): Profit card is NOT rendered
        $resStaff = $this->actingAs($this->staffUser)->get(route('dashboard'));
        $resStaff->assertStatus(200);
        $resStaff->assertDontSee("Today's Profit");
        $resStaff->assertSee("Financial Data Restricted");
    }

    /**
     * Requirement 140: TEST — CUSTOM REPORT SECURITY INJECTION PROTECTION
     */
    public function test_custom_report_rejects_unwhitelisted_columns_and_sql_injection(): void
    {
        $maliciousConfig = [
            'source' => 'sales',
            'period' => 'this_month',
            'columns' => ['invoice_number', 'users.password', '; DROP TABLE users; --'],
            'sort_by' => 'created_at',
            'sort_dir' => 'DESC',
        ];

        $result = ReportService::buildCustomReport($maliciousConfig);

        $this->assertContains('invoice_number', $result['columns']);
        $this->assertNotContains('users.password', $result['columns']);
        $this->assertNotContains('; DROP TABLE users; --', $result['columns']);
    }

    /**
     * Requirement 145 & 148: TEST — PRESCRIPTIONS & MEDICINE LOOKUP
     */
    public function test_prescriptions_and_medicine_lookup_modules_work(): void
    {
        [$med, $batch] = $this->createMedicine('Paracetamol Syrup', 5.0, 10.0, 30);

        // 1. Prescriptions index
        $resRx = $this->actingAs($this->adminUser)->get(route('prescriptions'));
        $resRx->assertStatus(200);
        $resRx->assertSee('Prescriptions Management');

        // 2. Create prescription
        $rxStore = $this->actingAs($this->adminUser)->post(route('prescriptions.store'), [
            'patient_name' => 'Charlie Patient',
            'patient_phone' => '+1 555 777 888',
            'prescription_date' => now()->toDateString(),
            'doctor_name' => 'Dr. House',
            'items' => [
                [
                    'medicine_id' => $med->id,
                    'quantity' => 2,
                    'dosage' => '5ml',
                    'frequency' => 'Three times daily',
                    'duration' => '3 days',
                ]
            ],
        ]);
        $rxStore->assertRedirect(route('prescriptions.index'));
        $this->assertDatabaseHas('prescriptions', ['patient_name' => 'Charlie Patient']);

        // 3. Medicine Lookup
        $resLookup = $this->actingAs($this->adminUser)->get(route('lookup', ['search' => 'Paracetamol']));
        $resLookup->assertStatus(200);
        $resLookup->assertSee('Paracetamol Syrup');

        // 4. Medicine Lookup Autocomplete API
        $resSearch = $this->actingAs($this->adminUser)->get(route('lookup.search', ['q' => 'Paracetamol']));
        $resSearch->assertStatus(200);
        $resSearch->assertJsonFragment(['name' => 'Paracetamol Syrup']);
    }
}
