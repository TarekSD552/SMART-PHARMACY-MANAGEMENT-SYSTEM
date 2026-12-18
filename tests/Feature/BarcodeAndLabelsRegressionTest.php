<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarcodeAndLabelsRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected MedicineCategory $category;
    protected Unit $unit;
    protected Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Administrator', 'is_system' => true]
        );

        $this->superAdmin = User::factory()->create([
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->category = MedicineCategory::create([
            'name' => 'Antibiotics',
            'slug' => 'antibiotics',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'name' => 'Tablet',
            'short_name' => 'tab',
            'status' => 'active',
        ]);

        $this->supplier = Supplier::create([
            'supplier_code' => 'SUP-APEX-01',
            'company_name' => 'Apex Pharma Ltd',
            'email' => 'contact@apexpharma.com',
            'phone' => '+15551234567',
            'status' => 'active',
        ]);
    }

    /**
     * Test: /barcodes index renders successfully with HTTP 200 without 'quantity' column QueryException.
     */
    public function test_barcodes_index_loads_with_batches_and_does_not_query_nonexistent_quantity_column(): void
    {
        $med = Medicine::create([
            'name' => 'Amoxicillin 500mg',
            'slug' => 'amoxicillin-500mg',
            'category_id' => $this->category->id,
            'base_unit_id' => $this->unit->id,
            'sku' => 'AMX-500',
            'barcode' => '890123456789',
            'purchase_price' => 5.00,
            'selling_price' => 8.50,
            'status' => 'active',
        ]);

        MedicineBatch::create([
            'medicine_id' => $med->id,
            'supplier_id' => $this->supplier->id,
            'batch_number' => 'BATCH-AMX-001',
            'manufacturing_date' => now()->subMonths(2)->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'purchase_cost' => 5.00,
            'selling_price' => 8.50,
            'received_quantity' => 100,
            'available_quantity' => 85,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('barcodes.index'));

        $response->assertStatus(200);
        $response->assertSee('Amoxicillin 500mg');
        $response->assertSee('890123456789');
        $response->assertSee('AMX-500');
        $response->assertSee('1 Batches in stock');
    }

    /**
     * Test: Search by medicine name, generic name, SKU, and barcode.
     */
    public function test_barcodes_search_filtering(): void
    {
        $med1 = Medicine::create([
            'name' => 'Paracetamol 500mg',
            'generic_name' => 'Acetaminophen',
            'slug' => 'paracetamol-500mg',
            'category_id' => $this->category->id,
            'base_unit_id' => $this->unit->id,
            'sku' => 'PARA-500',
            'barcode' => '789000111222',
            'status' => 'active',
        ]);

        $med2 = Medicine::create([
            'name' => 'Ciprofloxacin 250mg',
            'generic_name' => 'Ciprofloxacin HCl',
            'slug' => 'ciprofloxacin-250mg',
            'category_id' => $this->category->id,
            'base_unit_id' => $this->unit->id,
            'sku' => 'CIPRO-250',
            'barcode' => '789000333444',
            'status' => 'active',
        ]);

        // Search by name
        $res = $this->actingAs($this->superAdmin)->get(route('barcodes.index', ['search' => 'Paracetamol']));
        $res->assertStatus(200);
        $res->assertSee('Paracetamol 500mg');
        $res->assertDontSee('Ciprofloxacin 250mg');

        // Search by SKU
        $res = $this->actingAs($this->superAdmin)->get(route('barcodes.index', ['search' => 'CIPRO-250']));
        $res->assertStatus(200);
        $res->assertSee('Ciprofloxacin 250mg');
        $res->assertDontSee('Paracetamol 500mg');

        // Search by Barcode
        $res = $this->actingAs($this->superAdmin)->get(route('barcodes.index', ['search' => '789000111222']));
        $res->assertStatus(200);
        $res->assertSee('Paracetamol 500mg');
    }

    /**
     * Test: Filter by Category and Barcode Status.
     */
    public function test_barcodes_category_and_status_filtering(): void
    {
        $otherCat = MedicineCategory::create([
            'name' => 'Cardiovascular',
            'slug' => 'cardiovascular',
            'status' => 'active',
        ]);

        $withBarcode = Medicine::create([
            'name' => 'Atorvastatin 20mg',
            'slug' => 'atorvastatin-20mg',
            'sku' => 'SKU-ATV-20',
            'category_id' => $otherCat->id,
            'base_unit_id' => $this->unit->id,
            'barcode' => '112233445566',
            'status' => 'active',
        ]);

        $missingBarcode = Medicine::create([
            'name' => 'Amlodipine 5mg',
            'slug' => 'amlodipine-5mg',
            'sku' => 'SKU-AML-5',
            'category_id' => $otherCat->id,
            'base_unit_id' => $this->unit->id,
            'barcode' => null,
            'status' => 'active',
        ]);

        // Category filter
        $res = $this->actingAs($this->superAdmin)->get(route('barcodes.index', ['category_id' => $otherCat->id]));
        $res->assertStatus(200);
        $res->assertSee('Atorvastatin 20mg');
        $res->assertSee('Amlodipine 5mg');

        // Missing barcode filter
        $res = $this->actingAs($this->superAdmin)->get(route('barcodes.index', ['barcode_status' => 'missing_barcode']));
        $res->assertStatus(200);
        $res->assertSee('Amlodipine 5mg');
        $res->assertDontSee('Atorvastatin 20mg');
    }

    /**
     * Test: Auto-generating barcode for a medicine.
     */
    public function test_barcode_auto_generation(): void
    {
        $med = Medicine::create([
            'name' => 'Metformin 500mg',
            'slug' => 'metformin-500mg',
            'sku' => 'SKU-MET-500',
            'category_id' => $this->category->id,
            'base_unit_id' => $this->unit->id,
            'barcode' => null,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('barcodes.generate', $med));
        $response->assertRedirect();

        $med->refresh();
        $this->assertNotEmpty($med->barcode);
        $this->assertEquals(12, strlen($med->barcode));
    }

    /**
     * Test: Manual barcode assignment.
     */
    public function test_barcode_manual_assignment(): void
    {
        $med = Medicine::create([
            'name' => 'Azithromycin 500mg',
            'slug' => 'azithromycin-500mg',
            'sku' => 'SKU-AZI-500',
            'category_id' => $this->category->id,
            'base_unit_id' => $this->unit->id,
            'barcode' => null,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('barcodes.manual', $med), [
            'barcode' => '890123999888',
        ]);
        $response->assertRedirect();

        $med->refresh();
        $this->assertEquals('890123999888', $med->barcode);
    }

    /**
     * Test: Print labels does not fail with SQLSTATE[42S22] and uses available_quantity.
     */
    public function test_barcode_print_uses_available_quantity_and_renders_successfully(): void
    {
        $med = Medicine::create([
            'name' => 'Ibuprofen 400mg',
            'slug' => 'ibuprofen-400mg',
            'sku' => 'SKU-IBU-400',
            'category_id' => $this->category->id,
            'base_unit_id' => $this->unit->id,
            'barcode' => '501234567890',
            'purchase_price' => 3.00,
            'selling_price' => 5.50,
            'status' => 'active',
        ]);

        $batch = MedicineBatch::create([
            'medicine_id' => $med->id,
            'supplier_id' => $this->supplier->id,
            'batch_number' => 'IBU-B01',
            'manufacturing_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addMonths(18)->toDateString(),
            'purchase_cost' => 3.00,
            'selling_price' => 5.50,
            'received_quantity' => 50,
            'available_quantity' => 45,
            'status' => 'active',
        ]);

        // Print with auto batch selection
        $response = $this->actingAs($this->superAdmin)->get(route('barcodes.print', [
            'medicine_id' => $med->id,
            'template' => 'medium',
            'quantity' => 4,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Ibuprofen 400mg');
        $response->assertSee('IBU-B01');
        $response->assertSee('501234567890');

        // Print with specific batch
        $responseBatch = $this->actingAs($this->superAdmin)->get(route('barcodes.print', [
            'medicine_id' => $med->id,
            'batch_id' => $batch->id,
            'template' => 'large',
            'quantity' => 2,
        ]));

        $responseBatch->assertStatus(200);
        $responseBatch->assertSee('IBU-B01');
    }

    /**
     * Test: Out of stock medicines or medicines with zero available quantity can still render print view safely.
     */
    public function test_barcode_print_handles_out_of_stock_medicines_safely(): void
    {
        $med = Medicine::create([
            'name' => 'Omeprazole 20mg',
            'slug' => 'omeprazole-20mg',
            'sku' => 'SKU-OME-20',
            'category_id' => $this->category->id,
            'base_unit_id' => $this->unit->id,
            'barcode' => '509876543210',
            'purchase_price' => 4.00,
            'selling_price' => 7.00,
            'status' => 'active',
        ]);

        // Batch with 0 available quantity
        MedicineBatch::create([
            'medicine_id' => $med->id,
            'supplier_id' => $this->supplier->id,
            'batch_number' => 'OME-DEPLETED',
            'manufacturing_date' => now()->subMonths(6)->toDateString(),
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'purchase_cost' => 4.00,
            'selling_price' => 7.00,
            'received_quantity' => 20,
            'available_quantity' => 0,
            'status' => 'depleted',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('barcodes.print', [
            'medicine_id' => $med->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Omeprazole 20mg');
        $response->assertSee('509876543210');
    }

    /**
     * Test: Live routes return 200 OK and stock values remain consistent with available_quantity.
     */
    public function test_regression_live_routes_return_200_ok_and_stock_values_consistent(): void
    {
        $med = Medicine::create([
            'name' => 'Cephalexin 500mg',
            'slug' => 'cephalexin-500mg',
            'sku' => 'SKU-CEP-500',
            'category_id' => $this->category->id,
            'base_unit_id' => $this->unit->id,
            'barcode' => '778899001122',
            'purchase_price' => 6.00,
            'selling_price' => 10.00,
            'status' => 'active',
        ]);

        $batch = MedicineBatch::create([
            'medicine_id' => $med->id,
            'supplier_id' => $this->supplier->id,
            'batch_number' => 'CEP-001',
            'manufacturing_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'purchase_cost' => 6.00,
            'selling_price' => 10.00,
            'received_quantity' => 100,
            'available_quantity' => 75,
            'status' => 'active',
        ]);

        // Verify stock calculations
        $this->assertEquals(75.0, (float) $batch->available_quantity);
        $this->assertEquals(75.0, (float) $batch->quantity);
        $this->assertEquals(75.0, (float) $med->sellable_stock);
        $this->assertEquals(75.0, (float) $med->physical_stock);

        // Verify all 6 live routes return 200 OK
        $routes = [
            '/dashboard',
            '/medicines',
            '/inventory',
            '/purchases',
            '/pos',
            '/barcodes',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($this->superAdmin)->get($route);
            $response->assertStatus(200);
        }
    }
}
