<?php

namespace Tests\Feature;

use App\Models\Backup;
use App\Models\Customer;
use App\Models\FailedLoginAttempt;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SecurityEvent;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\BackupService;
use App\Services\ImportExportService;
use App\Services\SecurityService;
use App\Services\SystemHealthService;
use Carbon\Carbon;
use Database\Seeders\PharmacyMasterSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseSevenSystemSecurityBackupInvoiceSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $cashier;
    protected Role $adminRole;
    protected Role $cashierRole;
    protected MedicineCategory $category;
    protected Unit $unit;
    protected Supplier $supplier;
    protected Customer $customer;
    protected PaymentMethod $cashMethod;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->superAdmin = User::where('email', 'superadmin@pharmacy.test')->first();
        $this->cashier = User::where('email', 'cashier@pharmacy.test')->first();

        $this->adminRole = Role::where('slug', 'admin')->first();
        $this->cashierRole = Role::where('slug', 'cashier')->first();

        // Ensure super admin has all permissions
        $this->adminRole->permissions()->sync(Permission::all());

        $this->category = MedicineCategory::first() ?? MedicineCategory::create([
            'name' => 'Antibiotics', 'slug' => 'antibiotics', 'is_active' => true,
        ]);

        $this->unit = Unit::first() ?? Unit::create([
            'name' => 'Box', 'slug' => 'box', 'symbol' => 'box', 'allow_decimal' => false, 'is_active' => true,
        ]);

        $this->supplier = Supplier::first() ?? Supplier::create([
            'name' => 'Square Pharmaceuticals', 'supplier_code' => 'SUP-0001', 'phone' => '+8801700000001', 'is_active' => true,
        ]);

        $this->customer = Customer::first() ?? Customer::create([
            'name' => 'Regular Patient', 'customer_code' => 'CUST-0001', 'phone' => '+8801799999999', 'is_active' => true,
        ]);

        $this->cashMethod = PaymentMethod::first() ?? PaymentMethod::create([
            'name' => 'Cash', 'slug' => 'cash', 'type' => 'cash', 'is_active' => true,
        ]);
    }

    /**
     * Requirement 105: TEST — MEDICINE IMPORT
     */
    public function test_105_medicine_import_valid_data(): void
    {
        $this->actingAs($this->superAdmin);

        $csvContent = "Medicine Name,Category,SKU,Barcode,Purchase Price,Selling Price,Strength,Dosage Form\n";
        $csvContent .= "Amoxicillin 500mg,Antibiotics,MED-AMOX-IMPORT-500,890123456789,8.50,12.00,500mg,Capsule\n";
        $csvContent .= "Azithromycin 250mg,Antibiotics,MED-AZITH-250,890123456790,15.00,22.00,250mg,Tablet\n";

        $file = UploadedFile::fake()->createWithContent('medicines.csv', $csvContent);

        // Upload and preview
        $uploadResp = $this->post(route('import.upload'), [
            'type' => 'medicines',
            'duplicate_strategy' => 'skip',
            'file' => $file,
        ]);
        $uploadResp->assertStatus(200);
        $uploadResp->assertViewIs('import-export.preview');

        // Confirm and execute import
        $tmpPath = $uploadResp->viewData('filepath');
        $mapping = [
            'name' => 'Medicine Name',
            'category' => 'Category',
            'sku' => 'SKU',
            'barcode' => 'Barcode',
            'purchase_price' => 'Purchase Price',
            'selling_price' => 'Selling Price',
            'strength' => 'Strength',
            'dosage_form' => 'Dosage Form',
        ];

        $processResp = $this->post(route('import.process'), [
            'type' => 'medicines',
            'filepath' => $tmpPath,
            'duplicate_strategy' => 'skip',
            'mapping' => $mapping,
        ]);

        $processResp->assertStatus(200);
        $processResp->assertViewIs('import-export.result');

        $this->assertDatabaseHas('medicines', [
            'sku' => 'MED-AMOX-IMPORT-500',
            'name' => 'Amoxicillin 500mg',
        ]);
        $this->assertDatabaseHas('medicines', [
            'sku' => 'MED-AZITH-250',
            'name' => 'Azithromycin 250mg',
        ]);
    }

    /**
     * Requirement 106: TEST — INVALID IMPORT
     */
    public function test_106_invalid_import_validation(): void
    {
        $this->actingAs($this->superAdmin);

        // Missing required fields
        $csvContent = "UnknownHeader1,UnknownHeader2\n123,456\n";
        $file = UploadedFile::fake()->createWithContent('invalid.csv', $csvContent);

        $uploadResp = $this->post(route('import.upload'), [
            'type' => 'medicines',
            'duplicate_strategy' => 'skip',
            'file' => $file,
        ]);
        $uploadResp->assertStatus(200);

        // Attempting to process with empty mapping should fail gracefully
        $tmpPath = $uploadResp->viewData('filepath');
        $processResp = $this->post(route('import.process'), [
            'type' => 'medicines',
            'filepath' => $tmpPath,
            'duplicate_strategy' => 'skip',
            'mapping' => ['name' => '', 'sku' => ''],
        ]);

        $processResp->assertStatus(200);
        $result = $processResp->viewData('result');
        $this->assertEquals(0, $result['imported']);
        $this->assertGreaterThan(0, $result['failed']);
    }

    /**
     * Requirement 107: TEST — STOCK IMPORT SAFETY
     */
    public function test_107_stock_import_safety(): void
    {
        $this->actingAs($this->superAdmin);

        $medicine = Medicine::create([
            'name' => 'Paracetamol Safe Stock 500mg',
            'slug' => 'paracetamol-safe-stock-500mg',
            'sku' => 'MED-STOCK-SAFE-001',
            'barcode' => '200000000088',
            'category_id' => $this->category->id,
            'base_unit_id' => $this->unit->id,
            'purchase_price' => 2.00,
            'selling_price' => 3.00,
            'is_active' => true,
        ]);

        $csvContent = "SKU,Batch Number,Quantity,Purchase Cost,Expiry Date\n";
        $csvContent .= "MED-STOCK-SAFE-001,BATCH-TEST-001,100,2.00,2027-12-31\n";

        $file = UploadedFile::fake()->createWithContent('batches.csv', $csvContent);

        $uploadResp = $this->post(route('import.upload'), [
            'type' => 'opening_stock',
            'duplicate_strategy' => 'skip',
            'file' => $file,
        ]);

        $tmpPath = $uploadResp->viewData('filepath');
        $processResp = $this->post(route('import.process'), [
            'type' => 'opening_stock',
            'filepath' => $tmpPath,
            'duplicate_strategy' => 'skip',
            'mapping' => [
                'medicine_sku' => 'SKU',
                'batch_number' => 'Batch Number',
                'quantity' => 'Quantity',
                'purchase_cost' => 'Purchase Cost',
                'expiry_date' => 'Expiry Date',
            ],
        ]);

        $processResp->assertStatus(200);

        // Verify batch was created
        $this->assertDatabaseHas('medicine_batches', [
            'medicine_id' => $medicine->id,
            'batch_number' => 'BATCH-TEST-001',
            'available_quantity' => 100,
        ]);

        // Verify stock movement ledger was created safely
        $this->assertDatabaseHas('stock_movements', [
            'medicine_id' => $medicine->id,
            'movement_type' => 'opening_stock',
            'quantity_in' => 100,
        ]);
    }

    /**
     * Requirement 108: TEST — DUPLICATE IMPORT
     */
    public function test_108_duplicate_import_handling(): void
    {
        $this->actingAs($this->superAdmin);

        $existing = Medicine::create([
            'name' => 'Original Name',
            'slug' => 'original-name',
            'sku' => 'MED-DUP-001',
            'barcode' => '200000000002',
            'category_id' => $this->category->id,
            'base_unit_id' => $this->unit->id,
            'purchase_price' => 10.00,
            'selling_price' => 15.00,
            'is_active' => true,
        ]);

        // Ingest duplicate with 'skip' policy
        $csvContent = "Medicine Name,SKU,Selling Price\nUpdated Name,MED-DUP-001,25.00\n";
        $file = UploadedFile::fake()->createWithContent('dup.csv', $csvContent);

        $uploadResp = $this->post(route('import.upload'), [
            'type' => 'medicines',
            'duplicate_strategy' => 'skip',
            'file' => $file,
        ]);

        $tmpPath = $uploadResp->viewData('filepath');
        $processResp = $this->post(route('import.process'), [
            'type' => 'medicines',
            'filepath' => $tmpPath,
            'duplicate_strategy' => 'skip',
            'mapping' => ['name' => 'Medicine Name', 'sku' => 'SKU', 'selling_price' => 'Selling Price'],
        ]);

        $result = $processResp->viewData('result');
        $this->assertEquals(1, $result['skipped']);
        $this->assertEquals(0, $result['imported']);

        // Verify original record was not changed
        $this->assertEquals('Original Name', $existing->fresh()->name);
    }

    /**
     * Requirement 109: TEST — EXPORT PERMISSION GATE
     */
    public function test_109_export_permission_gate(): void
    {
        // Cashier has no export.view permission
        $this->actingAs($this->cashier);
        $resp = $this->get(route('export.download', 'medicines'));
        $resp->assertStatus(403);

        // Super Admin has export.view permission
        $this->actingAs($this->superAdmin);
        $respAdmin = $this->get(route('export.download', 'medicines'));
        $respAdmin->assertStatus(200);
        $this->assertStringContainsString('text/csv', $respAdmin->headers->get('content-type'));
    }

    /**
     * Requirement 110: TEST — HISTORICAL INVOICE INTEGRITY
     */
    public function test_110_historical_invoice_pricing_integrity(): void
    {
        $medicine = Medicine::create([
            'name' => 'Cefixime 200mg',
            'slug' => 'cefixime-200mg',
            'sku' => 'MED-CEF-200',
            'barcode' => '200000000003',
            'category_id' => $this->category->id,
            'base_unit_id' => $this->unit->id,
            'purchase_price' => 30.00,
            'selling_price' => 45.00,
            'is_active' => true,
        ]);

        $batch = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'B-CEF-01',
            'quantity_in_stock' => 50,
            'purchase_cost' => 30.00,
            'selling_price' => 45.00,
            'expiry_date' => Carbon::now()->addYear(),
        ]);

        // Create sale with historical price 45.00
        $sale = Sale::create([
            'invoice_number' => 'INV-2026-TEST-001',
            'cashier_id' => $this->superAdmin->id,
            'customer_id' => $this->customer->id,
            'sale_date' => Carbon::now(),
            'subtotal' => 90.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 90.00,
            'paid_amount' => 90.00,
            'due_amount' => 0,
            'payment_status' => 'paid',
            'status' => 'completed',
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'unit_id' => $this->unit->id,
            'quantity' => 2,
            'base_quantity' => 2,
            'unit_cost' => 30.00,
            'unit_price' => 45.00,
            'subtotal' => 90.00,
        ]);

        // Later update current medicine selling price to 60.00
        $medicine->update(['selling_price' => 60.00]);

        // Reprint historical thermal and A4 invoice
        $this->actingAs($this->superAdmin);
        $thermalResp = $this->get(route('invoices.thermal', $sale->id));
        $thermalResp->assertStatus(200);
        $thermalResp->assertSee('45.00');
        $thermalResp->assertDontSee('60.00');

        $a4Resp = $this->get(route('invoices.a4', $sale->id));
        $a4Resp->assertStatus(200);
        $a4Resp->assertSee('45.00');
        $a4Resp->assertDontSee('60.00');
    }

    /**
     * Requirement 111: TEST — PUBLIC INVOICE QR VERIFICATION
     */
    public function test_111_public_invoice_qr_verification(): void
    {
        $sale = Sale::create([
            'invoice_number' => 'INV-2026-VERIFY-001',
            'cashier_id' => $this->superAdmin->id,
            'sale_date' => Carbon::now(),
            'subtotal' => 250.00,
            'grand_total' => 250.00,
            'paid_amount' => 250.00,
            'due_amount' => 0,
            'payment_status' => 'paid',
            'status' => 'completed',
        ]);
        $token = $sale->ensureVerificationToken();

        // 1. Valid token accessible without authentication
        $resp = $this->get(route('invoices.verify', $token));
        $resp->assertStatus(200);
        $resp->assertSee('INV-2026-VERIFY-001');
        $resp->assertSee('250.00');
        $resp->assertSee('Authentic Verified Invoice');
        // Ensure sensitive internal profit/costs are NEVER exposed
        $resp->assertDontSee('profit');
        $resp->assertDontSee('purchase_price');

        // 2. Invalid token returns error view
        $invalidResp = $this->get(route('invoices.verify', 'invalid-token-123'));
        $invalidResp->assertStatus(404);
        $invalidResp->assertSee('Invoice Not Found or Unverified');
    }

    /**
     * Requirement 112: TEST — DATABASE BACKUP CREATION
     */
    public function test_112_database_backup_creation(): void
    {
        $this->actingAs($this->superAdmin);

        $backup = BackupService::createDatabaseBackup('Automated test snapshot');

        $this->assertInstanceOf(Backup::class, $backup);
        $this->assertEquals('completed', $backup->status);
        $this->assertGreaterThan(0, $backup->size_bytes);
        $this->assertNotEmpty($backup->checksum);

        // Verify storage file exists outside public/ directory
        $this->assertTrue($backup->existsOnDisk());
        $this->assertStringNotContainsString('public', $backup->path);
    }

    /**
     * Requirement 113: TEST — BACKUP DOWNLOAD SECURITY
     */
    public function test_113_backup_download_security(): void
    {
        $backup = BackupService::createDatabaseBackup('Security test snapshot');

        // Cashier without backup.download permission gets 403
        $this->actingAs($this->cashier);
        $respCashier = $this->get(route('backup.download', $backup->id));
        $respCashier->assertStatus(403);

        // Super Admin downloads safely
        $this->actingAs($this->superAdmin);
        $respAdmin = $this->get(route('backup.download', $backup->id));
        $respAdmin->assertStatus(200);
    }

    /**
     * Requirement 114: TEST — RESTORE PERMISSION RESTRICTION
     */
    public function test_114_restore_permission_restriction(): void
    {
        $backup = BackupService::createDatabaseBackup('Restore test');

        $this->actingAs($this->cashier);
        $resp = $this->post(route('backup.restore', $backup->id), [
            'confirm_text' => 'RESTORE',
        ]);
        $resp->assertStatus(403);
    }

    /**
     * Requirement 115: TEST — RESTORE CONFIRMATION REQUIRED
     */
    public function test_115_restore_confirmation_required(): void
    {
        $backup = BackupService::createDatabaseBackup('Restore test');

        $this->actingAs($this->superAdmin);

        // Submitting with wrong confirmation string must be rejected
        $resp = $this->post(route('backup.restore', $backup->id), [
            'confirm_text' => 'wrong',
        ]);
        $resp->assertRedirect();
        $resp->assertSessionHas('error');
    }

    /**
     * Requirement 116: TEST — SAFE RESTORE
     */
    public function test_116_safe_restore_execution(): void
    {
        $backup = BackupService::createDatabaseBackup('Test restore');

        $this->actingAs($this->superAdmin);
        $resp = $this->post(route('backup.restore', $backup->id), [
            'confirm_text' => 'RESTORE',
        ]);
        $resp->assertRedirect();
        $resp->assertSessionHas('success');
    }

    /**
     * Requirement 117: TEST — FAILED LOGIN TRACKING & RATE LIMITING
     */
    public function test_117_failed_login_tracking(): void
    {
        // Attempt failed login
        $resp = $this->post(route('login.post'), [
            'email' => 'hacker@malicious.com',
            'password' => 'supersecretpass',
        ]);

        // Failed attempt recorded
        $this->assertDatabaseHas('failed_login_attempts', [
            'identifier' => 'hacker@malicious.com',
        ]);

        // Security event recorded
        $this->assertDatabaseHas('security_events', [
            'event_type' => 'login_failed',
        ]);

        // Ensure passwords are NEVER logged in security event details
        $evt = SecurityEvent::where('event_type', 'login_failed')->latest('id')->first();
        $this->assertNotNull($evt);
        $this->assertStringNotContainsString('supersecretpass', json_encode($evt->details));
    }

    /**
     * Requirement 118: TEST — SUSPENDED ACCOUNT LOGIN BLOCKED
     */
    public function test_118_suspended_account_login_blocked(): void
    {
        $suspendedUser = User::create([
            'name' => 'Suspended Staff',
            'email' => 'suspended@pharmacy.test',
            'password' => Hash::make('Secret123!'),
            'role_id' => $this->cashierRole->id,
            'status' => 'suspended',
        ]);

        $resp = $this->post(route('login.post'), [
            'email' => 'suspended@pharmacy.test',
            'password' => 'Secret123!',
        ]);

        $this->assertGuest();
        $resp->assertSessionHasErrors();
    }

    /**
     * Requirement 119: TEST — PASSWORD POLICY
     */
    public function test_119_password_policy_enforcement(): void
    {
        // Test weak password
        $weakResult = SecurityService::validatePasswordPolicy('abc');
        $this->assertFalse($weakResult['valid']);
        $this->assertNotEmpty($weakResult['errors']);

        // Test compliant password
        $strongResult = SecurityService::validatePasswordPolicy('P@ssw0rd2026!');
        $this->assertTrue($strongResult['valid']);
    }

    /**
     * Requirement 120 & 121: TEST — TWO-FACTOR AUTHENTICATION
     */
    public function test_120_two_factor_auth_flow(): void
    {
        $secret = SecurityService::generateTotpSecret();
        $validCode = SecurityService::getTotpCode($secret);

        // Verify valid code passes
        $this->assertTrue(SecurityService::verifyTotpCode($secret, $validCode));

        // Requirement 121: Invalid code rejected
        $this->assertFalse(SecurityService::verifyTotpCode($secret, '000000'));
    }

    /**
     * Requirement 122: TEST — SESSION REVOCATION
     */
    public function test_122_session_revocation(): void
    {
        $this->actingAs($this->superAdmin);

        $resp = $this->post(route('security.sessions.revoke-user', $this->cashier->id));
        $resp->assertRedirect();
        $resp->assertSessionHas('success');

        // Verify security event logged
        $this->assertDatabaseHas('security_events', [
            'event_type' => 'user_sessions_revoked',
        ]);
    }

    /**
     * Requirement 123: TEST — IP RESTRICTION ALLOWLIST
     */
    public function test_123_ip_allowlist_restriction(): void
    {
        // Loopback is always allowed
        $this->assertTrue(SecurityService::isIpAllowed('127.0.0.1'));
        $this->assertTrue(SecurityService::isIpAllowed('::1'));

        // When enabled with specific IPs
        Setting::set('security_ip_allowlist_enabled', '1');
        Setting::set('security_allowed_ips', '192.168.1.50, 10.0.0.1');

        $this->assertTrue(SecurityService::isIpAllowed('192.168.1.50'));
        $this->assertFalse(SecurityService::isIpAllowed('203.0.113.10'));
    }

    /**
     * Requirement 124: TEST — SETTINGS UPDATE & AUDIT
     */
    public function test_124_settings_update_and_audit(): void
    {
        $this->actingAs($this->superAdmin);

        $resp = $this->post(route('settings.update', 'inventory'), [
            'near_expiry_days' => 45,
            'low_stock_threshold' => 15,
            'enforce_fefo' => '1',
        ]);
        $resp->assertRedirect();
        $resp->assertSessionHas('success');

        $this->assertEquals(45, (int) Setting::get('inventory_near_expiry_days'));

        // Audit entry exists
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update',
            'module' => 'system_settings',
        ]);
    }

    /**
     * Requirement 125: TEST — NUMBER PREFIX CHANGE PRESERVES HISTORICAL
     */
    public function test_125_number_prefix_change_preserves_historical(): void
    {
        $oldSale = Sale::create([
            'invoice_number' => 'INV-2026-000001',
            'cashier_id' => $this->superAdmin->id,
            'sale_date' => Carbon::now(),
            'subtotal' => 100,
            'grand_total' => 100,
            'paid_amount' => 100,
            'status' => 'completed',
        ]);

        // Change future prefix
        $this->actingAs($this->superAdmin);
        $this->post(route('settings.update', 'numbering'), [
            'invoice_prefix' => 'SMART-INV',
            'purchase_prefix' => 'PO',
            'return_prefix' => 'RET',
            'expense_prefix' => 'EXP',
            'customer_prefix' => 'CUST',
            'supplier_prefix' => 'SUP',
        ]);

        // Verify setting updated
        $this->assertEquals('SMART-INV', Setting::get('invoice_prefix'));

        // Historical invoice remains unchanged
        $this->assertEquals('INV-2026-000001', $oldSale->fresh()->invoice_number);
    }

    /**
     * Requirement 126: TEST — CURRENCY DISPLAY SAFETY
     */
    public function test_126_currency_display_preserves_historical_amounts(): void
    {
        $sale = Sale::create([
            'invoice_number' => 'INV-HIST-001',
            'cashier_id' => $this->superAdmin->id,
            'sale_date' => Carbon::now(),
            'subtotal' => 1500.00,
            'grand_total' => 1500.00,
            'paid_amount' => 1500.00,
            'status' => 'completed',
        ]);

        // Change currency display from BDT to USD
        $this->actingAs($this->superAdmin);
        $this->post(route('settings.update', 'localization'), [
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'currency_position' => 'before',
            'decimal_places' => 2,
            'timezone' => 'UTC',
            'date_format' => 'Y-m-d',
        ]);

        // Historical numeric value in DB is completely uncorrupted
        $this->assertEquals(1500.00, (float) $sale->fresh()->grand_total);
    }

    /**
     * Requirement 127: TEST — TIMEZONE CONSISTENCY
     */
    public function test_127_timezone_consistency(): void
    {
        $timestamp = Carbon::create(2026, 9, 25, 12, 0, 0, 'UTC');

        $sale = Sale::create([
            'invoice_number' => 'INV-TIME-001',
            'cashier_id' => $this->superAdmin->id,
            'sale_date' => $timestamp,
            'subtotal' => 50,
            'grand_total' => 50,
            'paid_amount' => 50,
            'status' => 'completed',
        ]);

        // Verify historical timestamp is stored accurately
        $this->assertEquals('2026-09-25 12:00:00', $sale->fresh()->sale_date->format('Y-m-d H:i:s'));
    }

    /**
     * Requirement 128: TEST — SYSTEM HEALTH DIAGNOSTICS NO SECRETS
     */
    public function test_128_system_health_diagnostics_no_secrets(): void
    {
        $diagnostics = SystemHealthService::getDiagnostics();

        $this->assertArrayHasKey('php_version', $diagnostics);
        $this->assertArrayHasKey('laravel_version', $diagnostics);
        $this->assertArrayHasKey('database_version', $diagnostics);

        // Assert strictly NO sensitive credentials leaked
        $json = json_encode($diagnostics);
        $this->assertStringNotContainsString(config('app.key'), $json);
        $this->assertArrayNotHasKey('database_password', $diagnostics);
        $this->assertArrayNotHasKey('mail_password', $diagnostics);
    }

    /**
     * Requirement 129: TEST — MAINTENANCE CACHE UTILITIES
     */
    public function test_129_maintenance_cache_utilities(): void
    {
        $this->actingAs($this->superAdmin);

        $resp = $this->post(route('settings.clear-cache'), [
            'type' => 'application',
        ]);
        $resp->assertRedirect();
        $resp->assertSessionHas('success');

        // Application continues functioning normally
        $dashResp = $this->get(route('dashboard'));
        $dashResp->assertStatus(200);
    }
}
