<?php

namespace Tests\Feature;

use App\Enums\BatchStatus;
use App\Enums\StockMovementType;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Designation;
use App\Models\DosageForm;
use App\Models\GenericName;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineUnitConversion;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StaffProfile;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Customer;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseThreeAdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $cashier;
    protected MedicineCategory $category;
    protected GenericName $generic;
    protected Manufacturer $manufacturer;
    protected DosageForm $dosageForm;
    protected Unit $baseUnit;
    protected Unit $boxUnit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'superadmin@pharmacy.test')->firstOrFail();
        $this->cashier = User::where('email', 'cashier@pharmacy.test')->firstOrFail();

        $this->category = MedicineCategory::firstOrCreate(
            ['name' => 'Antibiotics Test Cat'],
            ['slug' => 'antibiotics-test-cat', 'is_active' => true]
        );

        $this->generic = GenericName::firstOrCreate(
            ['name' => 'Amoxicillin Trihydrate Test'],
            ['slug' => 'amoxicillin-trihydrate-test', 'is_active' => true]
        );

        $this->manufacturer = Manufacturer::firstOrCreate(
            ['name' => 'Pfizer Health Labs Test'],
            ['slug' => 'pfizer-health-labs-test', 'phone' => '+15550001', 'is_active' => true]
        );

        $this->dosageForm = DosageForm::firstOrCreate(
            ['name' => 'Capsule Test Form'],
            ['slug' => 'capsule-test-form', 'is_active' => true]
        );

        $this->baseUnit = \App\Models\Unit::firstOrCreate(
            ['name' => 'Piece Base Unit'],
            ['symbol' => 'pc', 'is_active' => true]
        );

        $this->boxUnit = \App\Models\Unit::firstOrCreate(
            ['name' => 'Carton Packaging Unit'],
            ['symbol' => 'ctn', 'is_active' => true]
        );
    }

    // ==========================================
    // 1. MASTER DATA TESTS
    // ==========================================

    public function test_super_admin_can_view_master_data_hub(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('master-data.index'));
        $response->assertStatus(200);
        $response->assertSee('Master Data Management');
        $response->assertSee('Medicine Categories');
    }

    public function test_medicine_category_crud_and_safe_delete(): void
    {
        // 1. Create Category
        $response = $this->actingAs($this->superAdmin)->post(route('master-data.categories.store'), [
            'name' => 'Ophthalmology Eye Care',
            'description' => 'Eye drops and optical treatments',
            'is_active' => 1,
        ]);
        $response->assertRedirect(route('master-data.categories.index'));
        $category = MedicineCategory::where('name', 'Ophthalmology Eye Care')->firstOrFail();
        $this->assertEquals('ophthalmology-eye-care', $category->slug);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'create',
            'module' => 'master_data',
            'record_id' => $category->id,
        ]);

        // 2. Update Category
        $response = $this->actingAs($this->superAdmin)->put(route('master-data.categories.update', $category), [
            'name' => 'Analgesics & NSAIDs',
            'description' => 'Updated description',
            'is_active' => 1,
        ]);
        $response->assertRedirect(route('master-data.categories.index'));
        $this->assertDatabaseHas('medicine_categories', ['name' => 'Analgesics & NSAIDs']);

        // 3. Safe delete: Attempt delete when medicine is linked
        $medicine = Medicine::create([
            'category_id' => $category->id,
            'base_unit_id' => $this->baseUnit->id,
            'name' => 'Paracetamol 500mg Test',
            'slug' => 'paracetamol-500mg-test-' . uniqid(),
            'sku' => 'SKU-TEST-' . uniqid(),
            'purchase_price' => 1.00,
            'selling_price' => 2.00,
            'reorder_level' => 10,
            'min_stock' => 5,
            'tax_rate' => 0.00,
            'status' => 'active',
        ]);

        $deleteResponse = $this->actingAs($this->superAdmin)->delete(route('master-data.categories.destroy', $category));
        $deleteResponse->assertSessionHas('error');
        $this->assertDatabaseHas('medicine_categories', ['id' => $category->id]);

        // Clean up medicine and now delete category
        $medicine->forceDelete();
        $deleteResponse2 = $this->actingAs($this->superAdmin)->delete(route('master-data.categories.destroy', $category));
        $deleteResponse2->assertSessionHas('success');
        $this->assertSoftDeleted('medicine_categories', ['id' => $category->id]);
    }

    public function test_generic_name_crud(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('master-data.generics.store'), [
            'name' => 'Ciprofloxacin Hydrochloride',
            'description' => 'Fluoroquinolone antibiotic',
            'side_effects' => 'Nausea, dizziness',
            'is_active' => 1,
        ]);
        $response->assertRedirect(route('master-data.generics.index'));
        $generic = GenericName::where('name', 'Ciprofloxacin Hydrochloride')->firstOrFail();

        // Update
        $this->actingAs($this->superAdmin)->put(route('master-data.generics.update', $generic), [
            'name' => 'Ciprofloxacin HCl 500mg',
            'description' => 'Updated formulation',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('generic_names', ['name' => 'Ciprofloxacin HCl 500mg']);

        // Delete
        $this->actingAs($this->superAdmin)->delete(route('master-data.generics.destroy', $generic));
        $this->assertSoftDeleted('generic_names', ['id' => $generic->id]);
    }

    public function test_manufacturer_crud(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('master-data.manufacturers.store'), [
            'name' => 'Novartis Pharmaceuticals Lab',
            'contact_person' => 'Dr. Robert King',
            'phone' => '+1555444333',
            'email' => 'contact@novartis-test.com',
            'is_active' => 1,
        ]);
        $response->assertRedirect(route('master-data.manufacturers.index'));
        $mfr = Manufacturer::where('name', 'Novartis Pharmaceuticals Lab')->firstOrFail();

        // Update
        $this->actingAs($this->superAdmin)->put(route('master-data.manufacturers.update', $mfr), [
            'name' => 'Novartis Global AG',
            'phone' => '+1555444999',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('manufacturers', ['name' => 'Novartis Global AG']);

        // Delete
        $this->actingAs($this->superAdmin)->delete(route('master-data.manufacturers.destroy', $mfr));
        $this->assertSoftDeleted('manufacturers', ['id' => $mfr->id]);
    }

    public function test_unit_and_dosage_form_crud(): void
    {
        // Dosage Form
        $this->actingAs($this->superAdmin)->post(route('master-data.dosage-forms.store'), [
            'name' => 'Effervescent Tablet',
            'description' => 'Soluble effervescent tablet format',
            'is_active' => 1,
        ]);
        $dosage = DosageForm::where('name', 'Effervescent Tablet')->firstOrFail();
        $this->assertNotNull($dosage);

        // Unit
        $this->actingAs($this->superAdmin)->post(route('master-data.units.store'), [
            'name' => 'Blister Pack Unit',
            'symbol' => 'blist',
            'is_active' => 1,
        ]);
        $unit = \App\Models\Unit::where('name', 'Blister Pack Unit')->firstOrFail();
        $this->assertNotNull($unit);
    }

    // ==========================================
    // 2. MEDICINES MANAGEMENT TESTS
    // ==========================================

    public function test_super_admin_can_view_medicines_list(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('medicines.index'));
        $response->assertStatus(200);
        $response->assertSee('Medicines Catalog');
        $response->assertSee('Total Medicines');
    }

    public function test_medicine_creation_and_validation(): void
    {
        $sku = 'SKU-' . strtoupper(uniqid());

        $response = $this->actingAs($this->superAdmin)->post(route('medicines.store'), [
            'name' => 'Amoxiclav 625mg Tablet',
            'category_id' => $this->category->id,
            'generic_id' => $this->generic->id,
            'manufacturer_id' => $this->manufacturer->id,
            'dosage_form_id' => $this->dosageForm->id,
            'base_unit_id' => $this->baseUnit->id,
            'sku' => $sku,
            'barcode' => '8901234567890',
            'strength' => '625mg',
            'shelf_location' => 'Rack A-01',
            'purchase_price' => 5.50,
            'selling_price' => 9.00,
            'mrp' => 10.00,
            'reorder_level' => 20,
            'min_stock' => 10,
            'max_stock' => 500,
            'tax_rate' => 5.00,
            'is_prescription_required' => 1,
            'is_taxable' => 1,
            'status' => 'active',
        ]);

        $response->assertRedirect();
        $medicine = Medicine::where('sku', $sku)->firstOrFail();
        $this->assertEquals('Amoxiclav 625mg Tablet', $medicine->name);
        $this->assertTrue($medicine->is_prescription_required);

        // Verify Duplicate SKU rejection
        $dupResponse = $this->actingAs($this->superAdmin)->post(route('medicines.store'), [
            'name' => 'Duplicate SKU Medicine',
            'category_id' => $this->category->id,
            'base_unit_id' => $this->baseUnit->id,
            'sku' => $sku, // Duplicate!
            'purchase_price' => 1.00,
            'selling_price' => 2.00,
            'reorder_level' => 10,
            'min_stock' => 5,
            'tax_rate' => 0.00,
            'status' => 'active',
        ]);
        $dupResponse->assertSessionHasErrors(['sku']);

        // Verify Audit Log
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'create',
            'module' => 'medicines',
            'record_id' => $medicine->id,
        ]);
    }

    public function test_medicine_unit_conversions(): void
    {
        $medicine = Medicine::create([
            'category_id' => $this->category->id,
            'base_unit_id' => $this->baseUnit->id, // Piece
            'name' => 'Cataflam 50mg Tablets',
            'slug' => 'cataflam-50mg-' . uniqid(),
            'sku' => 'CAT-' . uniqid(),
            'purchase_price' => 0.50,
            'selling_price' => 1.00,
            'reorder_level' => 10,
            'min_stock' => 5,
            'tax_rate' => 0.00,
            'status' => 'active',
        ]);

        // Add 1 Box = 50 Pieces
        $response = $this->actingAs($this->superAdmin)->post(route('medicines.conversions.store', $medicine), [
            'medicine_id' => $medicine->id,
            'unit_id' => $this->boxUnit->id,
            'conversion_factor' => 50.0000,
            'selling_price' => 45.00,
            'is_sale_unit' => 1,
            'is_purchase_unit' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('medicine_unit_conversions', [
            'medicine_id' => $medicine->id,
            'unit_id' => $this->boxUnit->id,
            'conversion_factor' => 50.0000,
        ]);

        // Rejection of self conversion (unit_id == base_unit_id)
        $selfConvResponse = $this->actingAs($this->superAdmin)->post(route('medicines.conversions.store', $medicine), [
            'medicine_id' => $medicine->id,
            'unit_id' => $this->baseUnit->id, // Same as base!
            'conversion_factor' => 1.0000,
        ]);
        $selfConvResponse->assertSessionHasErrors(['unit_id']);
    }

    public function test_batch_creation_creates_atomic_opening_stock_ledger_entry(): void
    {
        $medicine = Medicine::create([
            'category_id' => $this->category->id,
            'base_unit_id' => $this->baseUnit->id,
            'name' => 'Omeprazole 20mg Capsules',
            'slug' => 'omeprazole-20mg-' . uniqid(),
            'sku' => 'OMP-' . uniqid(),
            'purchase_price' => 2.00,
            'selling_price' => 4.00,
            'reorder_level' => 20,
            'min_stock' => 10,
            'tax_rate' => 0.00,
            'status' => 'active',
        ]);

        $batchNumber = 'LOT-OMP-' . uniqid();
        $openingQty = 150.00;

        $response = $this->actingAs($this->superAdmin)->post(route('medicines.batches.store', $medicine), [
            'medicine_id' => $medicine->id,
            'batch_number' => $batchNumber,
            'manufacturing_date' => Carbon::today()->subMonths(2)->format('Y-m-d'),
            'expiry_date' => Carbon::today()->addYear()->format('Y-m-d'),
            'purchase_cost' => 2.00,
            'selling_price' => 4.00,
            'mrp' => 4.50,
            'quantity' => $openingQty,
        ]);

        $response->assertRedirect();

        // 1. Verify MedicineBatch created
        $batch = MedicineBatch::where('batch_number', $batchNumber)->firstOrFail();
        $this->assertEquals($openingQty, (float)$batch->available_quantity);
        $this->assertEquals(BatchStatus::ACTIVE, $batch->status);

        // 2. Verify Atomic StockMovement created in ledger
        $movement = StockMovement::where('batch_id', $batch->id)->firstOrFail();
        $this->assertEquals($medicine->id, $movement->medicine_id);
        $this->assertEquals(StockMovementType::OPENING_STOCK, $movement->movement_type);
        $this->assertEquals($openingQty, (float)$movement->quantity_in);
        $this->assertEquals($openingQty, (float)$movement->base_quantity);
        $this->assertEquals($openingQty, (float)$movement->balance_after);
        $this->assertEquals($this->superAdmin->id, $movement->user_id);
    }

    public function test_read_only_stock_ledger_view(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('stock-movements.index'));
        $response->assertStatus(200);
        $response->assertSee('Stock Ledger & Movement Audit');
    }

    // ==========================================
    // 3. PARTNERS (SUPPLIERS & CUSTOMERS)
    // ==========================================

    public function test_supplier_crud(): void
    {
        $supplierCode = 'SUP-' . uniqid();

        $response = $this->actingAs($this->superAdmin)->post(route('suppliers.store'), [
            'company_name' => 'Allied Drug Wholesalers Ltd',
            'supplier_code' => $supplierCode,
            'contact_person' => 'Mark Vance',
            'phone' => '+1555987654',
            'email' => 'mark@allied-drugs.com',
            'opening_balance' => 500.00,
            'credit_limit' => 10000.00,
            'status' => 'active',
        ]);

        $response->assertRedirect();
        $supplier = Supplier::where('supplier_code', $supplierCode)->firstOrFail();
        $this->assertEquals('Allied Drug Wholesalers Ltd', $supplier->company_name);

        // Show page
        $showResponse = $this->actingAs($this->superAdmin)->get(route('suppliers.show', $supplier));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Allied Drug Wholesalers Ltd');

        // Update
        $this->actingAs($this->superAdmin)->put(route('suppliers.update', $supplier), [
            'company_name' => 'Allied Healthcare Logistics Inc',
            'supplier_code' => $supplierCode,
            'phone' => '+1555987654',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('suppliers', ['company_name' => 'Allied Healthcare Logistics Inc']);

        // Delete
        $this->actingAs($this->superAdmin)->delete(route('suppliers.destroy', $supplier));
        $this->assertSoftDeleted('suppliers', ['id' => $supplier->id]);
    }

    public function test_customer_crud(): void
    {
        $customerCode = 'CUST-' . uniqid();

        $response = $this->actingAs($this->superAdmin)->post(route('customers.store'), [
            'name' => 'Eleanor Vance',
            'customer_code' => $customerCode,
            'phone' => '+1555123987',
            'email' => 'eleanor@patient.com',
            'date_of_birth' => '1988-06-15',
            'gender' => 'female',
            'blood_group' => 'O+',
            'opening_balance' => 0.00,
            'credit_limit' => 200.00,
            'is_loyalty_eligible' => 1,
            'status' => 'active',
        ]);

        $response->assertRedirect();
        $customer = Customer::where('customer_code', $customerCode)->firstOrFail();
        $this->assertEquals('Eleanor Vance', $customer->name);

        // Show page
        $showResponse = $this->actingAs($this->superAdmin)->get(route('customers.show', $customer));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Eleanor Vance');

        // Delete
        $this->actingAs($this->superAdmin)->delete(route('customers.destroy', $customer));
        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
    }

    // ==========================================
    // 4. STAFF MANAGEMENT & RBAC
    // ==========================================

    public function test_staff_creation_and_editing(): void
    {
        $pharmacistRole = Role::where('slug', 'pharmacist')->firstOrFail();
        $dept = Department::firstOrCreate(['code' => 'TEST_DEPT'], ['name' => 'Clinical Pharmacy', 'is_active' => true]);
        $desig = Designation::firstOrCreate(['code' => 'TEST_DESIG'], ['name' => 'Lead Pharmacist', 'is_active' => true]);

        $email = 'pharmacist.' . uniqid() . '@pharmacy.test';
        $empCode = 'EMP-' . uniqid();

        // 1. Create Staff
        $response = $this->actingAs($this->superAdmin)->post(route('staff.store'), [
            'name' => 'Dr. Harrison Wells',
            'email' => $email,
            'phone' => '+1555888999',
            'role_id' => $pharmacistRole->id,
            'status' => 'active',
            'password' => 'SecurePass123!',
            'employee_code' => $empCode,
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'salary' => 6500.00,
        ]);

        $response->assertRedirect(route('staff.index'));
        $staffUser = User::where('email', $email)->firstOrFail();
        $this->assertTrue(Hash::check('SecurePass123!', $staffUser->password));
        $this->assertNotNull($staffUser->staffProfile);
        $this->assertEquals($empCode, $staffUser->staffProfile->employee_code);

        // 2. Edit Staff
        $this->actingAs($this->superAdmin)->put(route('staff.update', $staffUser), [
            'name' => 'Dr. Harrison Wells Senior',
            'email' => $email,
            'role_id' => $pharmacistRole->id,
            'status' => 'active',
            'employee_code' => $empCode,
            'salary' => 7000.00,
        ]);

        $this->assertDatabaseHas('users', ['name' => 'Dr. Harrison Wells Senior']);
        $this->assertDatabaseHas('staff_profiles', ['salary' => 7000.00]);
    }

    public function test_super_admin_cannot_be_deleted_or_locked_out(): void
    {
        // Attempt to delete superadmin
        $response = $this->actingAs($this->superAdmin)->delete(route('staff.destroy', $this->superAdmin));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->superAdmin->id]);
    }

    public function test_roles_permission_matrix_management(): void
    {
        $managerRole = Role::where('slug', 'manager')->firstOrFail();

        $perms = Permission::whereIn('slug', ['medicines.view', 'medicines.create', 'medicines.edit'])
            ->pluck('id')->toArray();

        $response = $this->actingAs($this->superAdmin)->put(route('roles.update', $managerRole), [
            'permissions' => $perms,
        ]);

        $response->assertRedirect(route('roles.index'));
        $this->assertTrue($managerRole->fresh()->hasPermission('medicines.view'));
        $this->assertTrue($managerRole->fresh()->hasPermission('medicines.create'));
    }

    public function test_unauthorized_user_cannot_access_staff_or_role_management(): void
    {
        // Cashier role does NOT have staff.view, staff.create, or settings.edit permissions
        $response = $this->actingAs($this->cashier)->get(route('staff.create'));
        $response->assertStatus(403);

        $response2 = $this->actingAs($this->cashier)->get(route('roles.edit', 1));
        $response2->assertStatus(403);
    }
}
