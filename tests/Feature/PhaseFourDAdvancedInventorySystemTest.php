<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineRecall;
use App\Models\MedicineUnitConversion;
use App\Models\StockAdjustment;
use App\Models\StockCount;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\DamagedStockService;
use App\Services\ExpiryManagementService;
use App\Services\FefoAllocationService;
use App\Services\InventoryService;
use App\Services\MedicineRecallService;
use App\Services\QuarantineService;
use App\Services\StockAdjustmentService;
use App\Services\StockCountService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFourDAdvancedInventorySystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $staffUser;
    protected Unit $tabletUnit;
    protected Unit $boxUnit;
    protected Medicine $medicine;
    protected MedicineBatch $batchA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->adminUser = User::where('email', 'superadmin@pharmacy.test')->firstOrFail();
        $this->staffUser = User::where('email', 'pharmacist@pharmacy.test')->firstOrFail();

        $category = MedicineCategory::firstOrCreate(
            ['slug' => 'antibiotics'],
            [
                'name' => 'Antibiotics',
                'code' => 'ANTI',
                'is_active' => true,
            ]
        );

        $this->tabletUnit = Unit::firstOrCreate(
            ['name' => 'Tablet'],
            [
                'short_name' => 'tab',
                'is_active' => true,
            ]
        );

        $this->boxUnit = Unit::firstOrCreate(
            ['name' => 'Box'],
            [
                'short_name' => 'box',
                'is_active' => true,
            ]
        );

        $uid = uniqid();
        $this->medicine = Medicine::create([
            'name' => 'Amoxicillin 500mg ' . $uid,
            'slug' => 'amoxicillin-500mg-' . $uid,
            'sku' => 'SKU-' . $uid,
            'category_id' => $category->id,
            'base_unit_id' => $this->tabletUnit->id,
            'purchase_price' => 2.00,
            'selling_price' => 3.50,
            'reorder_level' => 100,
            'preferred_reorder_quantity' => 200,
            'status' => 'active',
        ]);

        MedicineUnitConversion::create([
            'medicine_id' => $this->medicine->id,
            'unit_id' => $this->boxUnit->id,
            'conversion_factor' => 100, // 1 Box = 100 Tablets
            'is_sale_unit' => true,
            'is_purchase_unit' => true,
        ]);

        $this->batchA = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-TEST-A',
            'expiry_date' => Carbon::now()->addMonths(12),
            'purchase_cost' => 2.00,
            'selling_price' => 3.50,
            'mrp' => 4.00,
            'available_quantity' => 100,
            'is_active' => true,
            'is_blocked' => false,
            'is_recalled' => false,
        ]);
    }

    /**
     * Requirement 78: Test Stock Adjustment IN
     */
    public function test_stock_adjustment_in_increases_stock_and_creates_movement(): void
    {
        $service = app(StockAdjustmentService::class);

        $adjustment = $service->createAdjustment([
            'adjustment_type' => 'INCREASE',
            'batch_id' => $this->batchA->id,
            'quantity' => 20,
            'reason' => 'Found Stock',
        ], $this->adminUser->id);

        $this->assertEquals('draft', $adjustment->status);
        $this->assertEquals(20, $adjustment->items->first()->base_quantity);

        $service->submitAdjustment($adjustment, $this->adminUser->id);
        $service->approveAdjustment($adjustment, $this->adminUser->id);
        $applied = $service->applyAdjustment($adjustment, $this->adminUser->id);

        $this->assertEquals('applied', $applied->status);
        $this->batchA->refresh();
        $this->assertEquals(120, $this->batchA->available_quantity);

        $movement = StockMovement::where('batch_id', $this->batchA->id)
            ->where('movement_type', StockMovementType::ADJUSTMENT_INCREASE)
            ->first();

        $this->assertNotNull($movement);
        $this->assertEquals(20, $movement->base_quantity);
    }

    /**
     * Requirement 79: Test Stock Adjustment OUT
     */
    public function test_stock_adjustment_out_decreases_stock_and_creates_movement(): void
    {
        $service = app(StockAdjustmentService::class);

        $adjustment = $service->createAdjustment([
            'adjustment_type' => 'DECREASE',
            'batch_id' => $this->batchA->id,
            'quantity' => 30,
            'reason' => 'Theft/Loss',
        ], $this->adminUser->id);

        $service->submitAdjustment($adjustment, $this->adminUser->id);
        $service->approveAdjustment($adjustment, $this->adminUser->id);
        $service->applyAdjustment($adjustment, $this->adminUser->id);

        $this->batchA->refresh();
        $this->assertEquals(70, $this->batchA->available_quantity);

        $movement = StockMovement::where('batch_id', $this->batchA->id)
            ->where('movement_type', StockMovementType::ADJUSTMENT_DECREASE)
            ->first();

        $this->assertNotNull($movement);
        $this->assertEquals(-30, $movement->base_quantity);
    }

    /**
     * Requirement 80: Test Over-Adjustment Rejection (No negative stock)
     */
    public function test_over_adjustment_out_is_rejected(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $service = app(StockAdjustmentService::class);

        // Batch has 100 available, attempting 120
        $service->createAdjustment([
            'adjustment_type' => 'DECREASE',
            'batch_id' => $this->batchA->id,
            'quantity' => 120,
            'reason' => 'Damaged',
        ], $this->adminUser->id);
    }

    /**
     * Requirement 81: Test Double Apply Idempotency
     */
    public function test_adjustment_cannot_be_applied_twice(): void
    {
        $service = app(StockAdjustmentService::class);

        $adjustment = $service->createAdjustment([
            'adjustment_type' => 'INCREASE',
            'batch_id' => $this->batchA->id,
            'quantity' => 10,
            'reason' => 'Found Stock',
        ], $this->adminUser->id);

        $service->submitAdjustment($adjustment, $this->adminUser->id);
        $service->approveAdjustment($adjustment, $this->adminUser->id);
        $service->applyAdjustment($adjustment, $this->adminUser->id);

        $this->batchA->refresh();
        $this->assertEquals(110, $this->batchA->available_quantity);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->applyAdjustment($adjustment, $this->adminUser->id);
    }

    /**
     * Requirement 82: Test Unit Conversion Adjustment
     */
    public function test_unit_conversion_adjustment_multiplies_to_base_quantity(): void
    {
        $service = app(StockAdjustmentService::class);

        // 1 Box = 100 Tablets. Adjusting 1 Box out should equal -100 Tablets
        $adjustment = $service->createAdjustment([
            'adjustment_type' => 'DECREASE',
            'batch_id' => $this->batchA->id,
            'quantity' => 1,
            'unit_id' => $this->boxUnit->id,
            'reason' => 'Broken',
        ], $this->adminUser->id);

        $this->assertEquals(100, $adjustment->items->first()->base_quantity);

        $service->submitAdjustment($adjustment, $this->adminUser->id);
        $service->approveAdjustment($adjustment, $this->adminUser->id);
        $service->applyAdjustment($adjustment, $this->adminUser->id);

        $this->batchA->refresh();
        $this->assertEquals(0, $this->batchA->available_quantity);
    }

    /**
     * Requirement 83 & 84 & 85: Physical Stock Taking (Gain, Loss, Double Apply)
     */
    public function test_stock_count_gain_and_loss_movements_and_double_apply_prevention(): void
    {
        $batchB = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-TEST-B',
            'expiry_date' => Carbon::now()->addMonths(12),
            'purchase_cost' => 2.00,
            'selling_price' => 3.50,
            'available_quantity' => 100,
            'is_active' => true,
        ]);

        $service = app(StockCountService::class);

        $session = $service->startCountSession([
            'scope' => 'selected',
            'medicine_ids' => [$this->medicine->id],
            'notes' => 'EOM Audit',
        ], $this->adminUser->id);

        $this->assertCount(2, $session->items);

        $itemA = $session->items->where('batch_id', $this->batchA->id)->first();
        $itemB = $session->items->where('batch_id', $batchB->id)->first();

        // Batch A: physical 105 (Gain +5)
        // Batch B: physical 96 (Loss -4)
        $service->updatePhysicalCounts($session, [
            $itemA->id => ['physical_quantity' => 105, 'notes' => 'Surplus found'],
            $itemB->id => ['physical_quantity' => 96, 'notes' => 'Shortage'],
        ]);

        $service->submitCount($session, $this->adminUser->id);
        $service->approveCount($session, $this->adminUser->id);
        $service->applyVariance($session, $this->adminUser->id);

        $this->batchA->refresh();
        $batchB->refresh();

        $this->assertEquals(105, $this->batchA->available_quantity);
        $this->assertEquals(96, $batchB->available_quantity);

        $gainMovement = StockMovement::where('batch_id', $this->batchA->id)
            ->where('movement_type', StockMovementType::STOCK_COUNT_GAIN)
            ->first();
        $this->assertNotNull($gainMovement);
        $this->assertEquals(5, $gainMovement->base_quantity);

        $lossMovement = StockMovement::where('batch_id', $batchB->id)
            ->where('movement_type', StockMovementType::STOCK_COUNT_LOSS)
            ->first();
        $this->assertNotNull($lossMovement);
        $this->assertEquals(-4, $lossMovement->base_quantity);

        // Double apply test
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->applyVariance($session, $this->adminUser->id);
    }

    /**
     * Requirement 86: Test Damaged Stock deduction
     */
    public function test_damaged_stock_immediately_deducts_sellable_quantity(): void
    {
        $damagedService = app(DamagedStockService::class);

        $damagedService->recordDamagedStock([
            'batch_id' => $this->batchA->id,
            'quantity' => 10,
            'reason' => 'Leakage / Spillage',
        ], $this->adminUser->id);

        $this->batchA->refresh();
        $this->assertEquals(90, $this->batchA->available_quantity);

        $movement = StockMovement::where('batch_id', $this->batchA->id)
            ->where('movement_type', StockMovementType::DAMAGED)
            ->first();
        $this->assertNotNull($movement);
        $this->assertEquals(-10, $movement->base_quantity);
    }

    /**
     * Requirement 87: Test Expired Stock is excluded from POS
     */
    public function test_expired_batches_are_excluded_from_pos_fefo(): void
    {
        $expiredBatch = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'EXPIRED-BATCH',
            'expiry_date' => Carbon::now()->subDays(5),
            'purchase_cost' => 2.00,
            'selling_price' => 3.50,
            'available_quantity' => 50,
            'is_active' => true,
        ]);

        $fefo = app(FefoAllocationService::class);
        $batches = $fefo->getAvailableBatches($this->medicine->id);

        $this->assertFalse($batches->contains('id', $expiredBatch->id));
        $this->assertTrue($batches->contains('id', $this->batchA->id));
    }

    /**
     * Requirement 88 & 89: Quarantine and Safe Release
     */
    public function test_quarantine_blocks_pos_and_release_restores_sellable_status(): void
    {
        $qService = app(QuarantineService::class);
        $fefo = app(FefoAllocationService::class);

        // Place in quarantine
        $qService->quarantineBatch($this->batchA, 'Quality inspection', $this->adminUser->id);
        $this->batchA->refresh();
        $this->assertTrue($this->batchA->is_blocked);
        $this->assertTrue($this->batchA->isQuarantined());

        // POS FEFO must exclude quarantined batch
        $available = $fefo->getAvailableBatches($this->medicine->id);
        $this->assertFalse($available->contains('id', $this->batchA->id));

        // Release quarantine
        $qService->releaseBatch($this->batchA, 'Passed quality test', $this->adminUser->id);
        $this->batchA->refresh();
        $this->assertFalse($this->batchA->is_blocked);

        // Batch is sellable again
        $availableAfter = $fefo->getAvailableBatches($this->medicine->id);
        $this->assertTrue($availableAfter->contains('id', $this->batchA->id));
    }

    /**
     * Requirement 90 & 91: Medicine Recall, POS blocking, and Traceability
     */
    public function test_recall_blocks_batch_from_pos_and_traces_past_sales(): void
    {
        $batchRecalled = MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'RECALLED-BATCH-001',
            'expiry_date' => Carbon::now()->addMonths(10),
            'purchase_cost' => 2.00,
            'selling_price' => 3.50,
            'available_quantity' => 50,
            'is_active' => true,
            'is_blocked' => false,
            'is_recalled' => false,
        ]);

        $recallService = app(MedicineRecallService::class);
        $fefo = app(FefoAllocationService::class);

        $recall = $recallService->createRecall([
            'medicine_id' => $this->medicine->id,
            'batch_id' => $batchRecalled->id,
            'reason' => 'Packaging particulate',
            'severity' => 'CRITICAL',
        ], $this->adminUser->id);

        // Activate recall
        $recallService->activateRecall($recall, $this->adminUser->id);

        $batchRecalled->refresh();
        $this->assertTrue($batchRecalled->is_recalled);
        $this->assertTrue($batchRecalled->is_blocked);

        // Recalled batch blocked from POS, while batchA remains sellable
        $this->batchA->refresh();
        $availableBatches = $fefo->getAvailableBatches($this->medicine->id);
        $this->assertFalse($availableBatches->contains('id', $batchRecalled->id));
        $this->assertTrue($this->batchA->isSellable());

        // Traceability
        $traceability = $recallService->getRecallTraceability($recall);
        $this->assertIsArray($traceability);
    }

    /**
     * Requirement 92, 93, 94: Low Stock, Out of Stock, and Non-sellable exclusion
     */
    public function test_low_stock_and_non_sellable_stock_exclusion(): void
    {
        // Medicine has reorder level 100. BatchA has 100 available.
        $this->assertEquals(100, $this->medicine->sellable_stock);
        // Initially available = 100, reorder_level = 100. If sellable <= reorder_level, is_low_stock is true.
        // If batchA is updated to 120, it is not low stock.
        $this->batchA->update(['available_quantity' => 120]);
        $this->medicine->refresh();
        $this->assertFalse($this->medicine->is_low_stock);

        // Deduct 90 units -> 30 units remaining
        $this->batchA->update(['available_quantity' => 30]);
        $this->medicine->refresh();
        $this->assertEquals(30, $this->medicine->sellable_stock);
        $this->assertTrue($this->medicine->is_low_stock);
        $this->assertEquals('low_stock', $this->medicine->stock_status);

        // Add 50 expired units and 20 quarantined units
        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'EXPIRED-STOCK-99',
            'expiry_date' => Carbon::now()->subMonths(1),
            'purchase_cost' => 2.00,
            'selling_price' => 3.50,
            'available_quantity' => 50,
            'is_active' => true,
        ]);

        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'QUARANTINE-STOCK-99',
            'expiry_date' => Carbon::now()->addMonths(6),
            'purchase_cost' => 2.00,
            'selling_price' => 3.50,
            'available_quantity' => 20,
            'is_active' => true,
            'is_blocked' => true,
        ]);

        $this->medicine->refresh();
        // Physical stock = 30 + 50 + 20 = 100
        $this->assertEquals(100, $this->medicine->physical_stock);
        // Sellable stock must remain strictly 30!
        $this->assertEquals(30, $this->medicine->sellable_stock);

        // When batchA reaches 0, status is OUT_OF_STOCK
        $this->batchA->update(['available_quantity' => 0]);
        $this->medicine->refresh();
        $this->assertEquals(0, $this->medicine->sellable_stock);
        $this->assertTrue($this->medicine->is_out_of_stock);
        $this->assertEquals('out_of_stock', $this->medicine->stock_status);
    }

    /**
     * Requirement 95: Inventory Valuation
     */
    public function test_inventory_valuation_calculation(): void
    {
        // Calculate initial cost of any seeded batches + batchA
        $inventoryService = app(InventoryService::class);
        $initial = $inventoryService->getValuationSummary();

        // Create an additional batch with 50 units * $3.00 = $150
        MedicineBatch::create([
            'medicine_id' => $this->medicine->id,
            'batch_number' => 'BATCH-TEST-VAL',
            'expiry_date' => Carbon::now()->addMonths(12),
            'purchase_cost' => 3.00,
            'selling_price' => 4.50,
            'available_quantity' => 50,
            'is_active' => true,
        ]);

        $after = $inventoryService->getValuationSummary();

        $this->assertEquals(round($initial['total_cost'] + 150.00, 2), $after['total_cost']);
        $this->assertEquals(round($initial['sellable_cost'] + 150.00, 2), $after['sellable_cost']);
    }

    /**
     * Requirement 97: RBAC Backend Protection
     */
    public function test_unauthorized_user_cannot_apply_stock_adjustment(): void
    {
        $adjustmentService = app(StockAdjustmentService::class);
        $adjustment = $adjustmentService->createAdjustment([
            'adjustment_type' => 'INCREASE',
            'batch_id' => $this->batchA->id,
            'quantity' => 10,
            'reason' => 'Test RBAC',
        ], $this->adminUser->id);

        $adjustmentService->submitAdjustment($adjustment, $this->adminUser->id);
        $adjustmentService->approveAdjustment($adjustment, $this->adminUser->id);

        // Create non-privileged user without inventory.adjustment.apply permission
        $guestRole = \App\Models\Role::firstOrCreate(['slug' => 'guest_user'], ['name' => 'Guest User', 'is_system' => false]);
        $unauthorized = User::factory()->create([
            'role_id' => $guestRole->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($unauthorized)
            ->post(route('inventory.adjustments.apply', $adjustment));

        $response->assertForbidden();
    }
}
