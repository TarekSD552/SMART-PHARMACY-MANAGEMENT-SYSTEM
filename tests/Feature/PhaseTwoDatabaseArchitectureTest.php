<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\BatchStatus;
use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Models\Account;
use App\Models\Customer;
use App\Models\DosageForm;
use App\Models\GenericName;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineUnitConversion;
use App\Models\PaymentMethod;
use App\Models\Pharmacy;
use App\Models\Prescription;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwoDatabaseArchitectureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pharmacy_and_staff_profile_relationship(): void
    {
        $pharmacy = Pharmacy::where('code', 'PHARM-001')->first();
        $this->assertNotNull($pharmacy);
        $this->assertEquals('USD', $pharmacy->currency);

        $superAdmin = User::where('email', 'superadmin@pharmacy.test')->first();
        $this->assertNotNull($superAdmin);
        $this->assertNotNull($superAdmin->staffProfile);
        $this->assertEquals($superAdmin->id, $superAdmin->staffProfile->user_id);
        $this->assertNotNull($superAdmin->staffProfile->department);
        $this->assertNotNull($superAdmin->staffProfile->designation);
    }

    public function test_medicine_master_and_unit_conversion_relationship(): void
    {
        $medicine = Medicine::where('sku', 'MED-AMOX-500')->first();
        $this->assertNotNull($medicine);
        $this->assertEquals('Antibiotics', $medicine->category->name);
        $this->assertEquals('Amoxicillin', $medicine->generic->name);
        $this->assertEquals('Capsule', $medicine->baseUnit->name);

        // Unit conversion validation (1 Box = 100 Capsules; 1 Strip = 10 Capsules)
        $boxConversion = $medicine->unitConversions()->whereHas('unit', fn ($q) => $q->where('name', 'Box'))->first();
        $this->assertNotNull($boxConversion);
        $this->assertEquals(100.0000, (float) $boxConversion->conversion_factor);
        $this->assertTrue($boxConversion->is_purchase_unit);

        $stripConversion = $medicine->unitConversions()->whereHas('unit', fn ($q) => $q->where('name', 'Strip'))->first();
        $this->assertNotNull($stripConversion);
        $this->assertEquals(10.0000, (float) $stripConversion->conversion_factor);
    }

    public function test_medicine_batches_relationship_and_fefo_expiry(): void
    {
        $medicine = Medicine::where('sku', 'MED-AMOX-500')->first();
        $this->assertNotNull($medicine);
        $this->assertGreaterThanOrEqual(2, $medicine->batches()->count());

        // FEFO order: Oldest expiring batch must appear first
        $fefoBatch = $medicine->batches()->where('status', '!=', BatchStatus::EXPIRED)->orderBy('expiry_date', 'asc')->first();
        $this->assertNotNull($fefoBatch);
        $this->assertEquals('AMX-2025-OLD', $fefoBatch->batch_number);
        $this->assertTrue($fefoBatch->isNearExpiry(90));
    }

    public function test_stock_movements_ledger_relationship(): void
    {
        $medicine = Medicine::where('sku', 'MED-AMOX-500')->first();
        $batch = $medicine->batches()->first();
        $user = User::first();

        $movement = StockMovement::create([
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'unit_id' => $medicine->base_unit_id,
            'movement_type' => StockMovementType::PURCHASE,
            'quantity_in' => 500,
            'quantity_out' => 0,
            'base_quantity' => 500,
            'balance_after' => 1340,
            'unit_cost' => 0.40,
            'total_cost' => 200.00,
            'reason' => 'Stock delivery check-in',
            'user_id' => $user->id,
            'created_at' => now(),
        ]);

        $this->assertDatabaseHas('stock_movements', ['id' => $movement->id]);
        $this->assertEquals($medicine->id, $movement->medicine->id);
        $this->assertEquals($batch->id, $movement->batch->id);
    }

    public function test_supplier_and_purchase_order_and_purchase_relationship(): void
    {
        $supplier = Supplier::where('supplier_code', 'SUP-001')->first();
        $user = User::first();
        $medicine = Medicine::first();

        $purchase = Purchase::create([
            'purchase_number' => 'PO-TEST-0001',
            'invoice_number' => 'SUP-BILL-9901',
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'subtotal' => 400.00,
            'grand_total' => 400.00,
            'paid_amount' => 300.00,
            'due_amount' => 100.00,
            'payment_status' => PaymentStatus::PARTIALLY_PAID,
            'created_by' => $user->id,
        ]);

        $item = PurchaseItem::create([
            'purchase_id' => $purchase->id,
            'medicine_id' => $medicine->id,
            'unit_id' => $medicine->base_unit_id,
            'batch_number' => 'TEST-BATCH-01',
            'expiry_date' => now()->addYear()->toDateString(),
            'quantity' => 1000,
            'base_quantity' => 1000,
            'unit_cost' => 0.40,
            'selling_price' => 0.75,
            'subtotal' => 400.00,
        ]);

        $this->assertEquals(1, $purchase->items()->count());
        $this->assertEquals($supplier->id, $purchase->supplier->id);
    }

    public function test_sales_pos_and_profit_calculation_architecture(): void
    {
        $customer = Customer::where('customer_code', 'CUST-0001')->first();
        $cashier = User::where('email', 'cashier@pharmacy.test')->first() ?? User::first();
        $medicine = Medicine::where('sku', 'MED-AMOX-500')->first();
        $batch = $medicine->batches()->first();
        $paymentMethod = PaymentMethod::where('code', 'cash')->first();
        $account = Account::first();

        $sale = Sale::create([
            'invoice_number' => 'INV-TEST-2026-0001',
            'customer_id' => $customer->id,
            'cashier_id' => $cashier->id,
            'sale_date' => now(),
            'subtotal' => 15.00,
            'grand_total' => 15.00,
            'paid_amount' => 15.00,
            'due_amount' => 0.00,
            'payment_status' => PaymentStatus::PAID,
            'status' => SaleStatus::COMPLETED,
        ]);

        // Sale item: 20 capsules sold at $0.75 each (revenue $15.00), cost $0.40 each (cost $8.00) -> profit $7.00
        $saleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'unit_id' => $medicine->base_unit_id,
            'quantity' => 20,
            'base_quantity' => 20,
            'unit_price' => 0.75,
            'unit_cost' => 0.40,
            'subtotal' => 15.00,
            'profit_margin' => 7.00,
        ]);

        SalePayment::create([
            'sale_id' => $sale->id,
            'payment_method_id' => $paymentMethod->id,
            'account_id' => $account->id,
            'amount' => 15.00,
            'received_by' => $cashier->id,
            'payment_date' => now(),
        ]);

        $this->assertEquals(1, $sale->items()->count());
        $this->assertEquals(1, $sale->payments()->count());
        $this->assertEquals(7.00, $sale->total_profit);
        $this->assertEquals($customer->id, $sale->customer->id);
    }

    public function test_customer_and_prescriptions_relationship(): void
    {
        $customer = Customer::where('customer_code', 'CUST-0001')->first();
        $user = User::first();
        $medicine = Medicine::first();

        $prescription = Prescription::create([
            'prescription_number' => 'RX-2026-0091',
            'customer_id' => $customer->id,
            'patient_name' => $customer->name,
            'doctor_name' => 'Dr. Gregory House',
            'prescription_date' => now()->toDateString(),
            'created_by' => $user->id,
        ]);

        $prescription->items()->create([
            'medicine_id' => $medicine->id,
            'medicine_name' => $medicine->name,
            'dosage' => '1-0-1',
            'duration' => '7 days',
            'quantity' => 14,
        ]);

        $this->assertEquals(1, $customer->prescriptions()->count());
        $this->assertEquals(1, $prescription->items()->count());
    }

    public function test_unique_constraints_prevent_duplicates(): void
    {
        $this->expectException(QueryException::class);

        // Attempting to duplicate SKU in medicines
        Medicine::create([
            'category_id' => MedicineCategory::first()->id,
            'base_unit_id' => Unit::first()->id,
            'name' => 'Duplicate SKU Medicine',
            'slug' => 'duplicate-sku-medicine',
            'sku' => 'MED-AMOX-500', // Already exists!
            'purchase_price' => 1.00,
            'selling_price' => 2.00,
        ]);
    }

    public function test_soft_deletes_on_master_entities(): void
    {
        $supplier = Supplier::where('supplier_code', 'SUP-002')->first();
        $this->assertNotNull($supplier);

        $supplier->delete();
        $this->assertSoftDeleted('suppliers', ['id' => $supplier->id]);

        $supplier->restore();
        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'deleted_at' => null]);
    }

    public function test_multi_tier_unit_conversion_hierarchy(): void
    {
        // Flexible hierarchy: 1 Box = 10 Strips, 1 Strip = 10 Tablets => 1 Box = 100 Tablets
        $tabletUnit = Unit::where('name', 'Tablet')->first();
        $stripUnit = Unit::where('name', 'Strip')->first();
        $boxUnit = Unit::where('name', 'Box')->first();

        $medicine = Medicine::create([
            'category_id' => MedicineCategory::first()->id,
            'base_unit_id' => $tabletUnit->id, // Indivisible base unit = Tablet
            'name' => 'Ciprofloxacin 500mg',
            'slug' => 'ciprofloxacin-500mg',
            'sku' => 'MED-CIPRO-500',
            'purchase_price' => 0.50,
            'selling_price' => 1.00,
        ]);

        // 1 Strip = 10 Tablets
        $stripConversion = MedicineUnitConversion::create([
            'medicine_id' => $medicine->id,
            'unit_id' => $stripUnit->id,
            'conversion_factor' => 10.0000,
            'is_sale_unit' => true,
            'is_purchase_unit' => false,
            'selling_price' => 9.50,
        ]);

        // 1 Box = 100 Tablets
        $boxConversion = MedicineUnitConversion::create([
            'medicine_id' => $medicine->id,
            'unit_id' => $boxUnit->id,
            'conversion_factor' => 100.0000,
            'is_sale_unit' => true,
            'is_purchase_unit' => true,
            'selling_price' => 90.00,
        ]);

        $this->assertEquals(10.0, (float) $stripConversion->conversion_factor);
        $this->assertEquals(100.0, (float) $boxConversion->conversion_factor);
        // Strips per box = Box factor / Strip factor = 100 / 10 = 10 strips per box
        $this->assertEquals(10, $boxConversion->conversion_factor / $stripConversion->conversion_factor);
    }

    public function test_multiple_batches_same_medicine_with_different_costs_prices_and_expiries(): void
    {
        $medicine = Medicine::first();
        $supplier = Supplier::first();

        $batchA = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'BATCH-A-2026',
            'manufacturing_date' => now()->subMonth(),
            'expiry_date' => now()->addMonths(24),
            'purchase_cost' => 0.40,
            'selling_price' => 0.80,
            'mrp' => 0.85,
            'received_quantity' => 1000,
            'available_quantity' => 1000,
            'status' => BatchStatus::ACTIVE,
        ]);

        $batchB = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'BATCH-B-2027',
            'manufacturing_date' => now()->subWeeks(2),
            'expiry_date' => now()->addMonths(36), // Different expiry
            'purchase_cost' => 0.45,               // Different cost
            'selling_price' => 0.90,               // Different selling price
            'mrp' => 0.95,
            'received_quantity' => 2000,
            'available_quantity' => 2000,
            'status' => BatchStatus::ACTIVE,
        ]);

        $this->assertNotEquals($batchA->batch_number, $batchB->batch_number);
        $this->assertNotEquals($batchA->purchase_cost, $batchB->purchase_cost);
        $this->assertNotEquals($batchA->selling_price, $batchB->selling_price);
        $this->assertNotEquals($batchA->expiry_date->toDateString(), $batchB->expiry_date->toDateString());
    }

    public function test_stock_movement_ledger_supports_all_movement_types(): void
    {
        $medicine = Medicine::first();
        $batch = $medicine->batches()->first();

        $types = [
            StockMovementType::OPENING_STOCK,
            StockMovementType::PURCHASE,
            StockMovementType::SALE,
            StockMovementType::SALES_RETURN,
            StockMovementType::PURCHASE_RETURN,
            StockMovementType::ADJUSTMENT_INCREASE,
            StockMovementType::ADJUSTMENT_DECREASE,
            StockMovementType::DAMAGED,
            StockMovementType::EXPIRED,
            StockMovementType::RECALL,
        ];

        foreach ($types as $type) {
            $movement = StockMovement::create([
                'medicine_id' => $medicine->id,
                'batch_id' => $batch->id,
                'movement_type' => $type,
                'quantity_in' => 10,
                'quantity_out' => 0,
                'base_quantity' => 10,
                'unit_cost' => 0.40,
                'total_cost' => 4.00,
                'reason' => 'Test type ' . $type->value,
                'created_at' => now(),
            ]);

            $this->assertEquals($type, $movement->movement_type);
        }
    }

    public function test_returns_and_payments_relational_chains(): void
    {
        $customer = Customer::first();
        $supplier = Supplier::first();
        $user = User::first();
        $method = PaymentMethod::first();
        $account = Account::first();
        $medicine = Medicine::first();
        $batch = $medicine->batches()->first();

        // 1. Customer Payment
        $custPayment = \App\Models\CustomerPayment::create([
            'payment_number' => 'CPAY-TEST-001',
            'customer_id' => $customer->id,
            'payment_method_id' => $method->id,
            'account_id' => $account->id,
            'amount' => 50.00,
            'payment_date' => now(),
            'collected_by' => $user->id,
        ]);
        $this->assertEquals($customer->id, $custPayment->customer->id);

        // 2. Supplier Payment
        $suppPayment = \App\Models\SupplierPayment::create([
            'payment_number' => 'SPAY-TEST-001',
            'supplier_id' => $supplier->id,
            'payment_method_id' => $method->id,
            'account_id' => $account->id,
            'amount' => 250.00,
            'payment_date' => now(),
            'paid_by' => $user->id,
        ]);
        $this->assertEquals($supplier->id, $suppPayment->supplier->id);

        // 3. Purchase Return chain
        $purchaseReturn = \App\Models\PurchaseReturn::create([
            'return_number' => 'PRET-TEST-001',
            'supplier_id' => $supplier->id,
            'return_date' => now()->toDateString(),
            'total_amount' => 80.00,
            'created_by' => $user->id,
        ]);
        $returnItem = $purchaseReturn->items()->create([
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'unit_id' => $medicine->base_unit_id,
            'quantity' => 200,
            'base_quantity' => 200,
            'unit_cost' => 0.40,
            'subtotal' => 80.00,
            'reason' => 'Defective packaging',
        ]);
        $this->assertEquals(1, $purchaseReturn->items()->count());
        $this->assertEquals($purchaseReturn->id, $returnItem->purchaseReturn->id);
    }

    public function test_user_cash_shifts_and_audit_logs_relationships(): void
    {
        $user = User::first();
        $register = \App\Models\CashRegister::first();

        // Cash Shift
        $shift = \App\Models\CashShift::create([
            'cash_register_id' => $register->id,
            'user_id' => $user->id,
            'opening_balance' => 100.00,
            'opening_time' => now(),
            'status' => 'open',
        ]);
        $this->assertEquals(1, $user->cashShifts()->count());
        $this->assertEquals($register->id, $shift->register->id);

        // Audit Log
        $audit = \App\Models\AuditLog::create([
            'user_id' => $user->id,
            'action' => 'test_audit',
            'module' => 'test_module',
            'record_type' => 'App\Models\Medicine',
            'record_id' => 1,
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);
        $this->assertEquals(1, $user->auditLogs()->count());
        $this->assertEquals($user->id, $audit->user->id);
    }
}
