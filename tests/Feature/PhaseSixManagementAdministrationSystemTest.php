<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Models\ApplicationNotification;
use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Designation;
use App\Models\LoyaltyTransaction;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\StaffProfile;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\BarcodeService;
use App\Services\LoyaltyService;
use App\Services\NotificationService;
use App\Services\StaffService;
use Carbon\Carbon;
use Database\Seeders\PharmacyMasterSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseSixManagementAdministrationSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $pharmacist;
    protected User $cashier;
    protected Role $adminRole;
    protected Role $pharmacistRole;
    protected Role $cashierRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->superAdmin = User::where('email', 'superadmin@pharmacy.test')->first();
        $this->pharmacist = User::where('email', 'pharmacist@pharmacy.test')->first();
        $this->cashier = User::where('email', 'cashier@pharmacy.test')->first();

        $this->adminRole = Role::where('slug', 'admin')->first();
        $this->pharmacistRole = Role::where('slug', 'pharmacist')->first();
        $this->cashierRole = Role::where('slug', 'cashier')->first();
    }

    /**
     * Requirement 86: Test staff creation, role assignment, and login.
     */
    public function test_staff_creation_and_successful_login(): void
    {
        $designation = Designation::first();

        $response = $this->actingAs($this->superAdmin)->post(route('staff.store'), [
            'name' => 'Alice Walker',
            'email' => 'alice.walker@pharmacy.test',
            'phone' => '+15559876543',
            'role_id' => $this->pharmacistRole->id,
            'designation_id' => $designation?->id,
            'joining_date' => '2026-03-01',
            'status' => 'active',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertRedirect(route('staff.index'));
        $response->assertSessionHas('success');

        $user = User::where('email', 'alice.walker@pharmacy.test')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('SecurePass123!', $user->password));
        $this->assertEquals('active', $user->status);

        $profile = StaffProfile::where('user_id', $user->id)->first();
        $this->assertNotNull($profile);
        $this->assertEquals($designation?->id, $profile->designation_id);
        $this->assertStringStartsWith('STF-', $profile->employee_code);

        // Verify active login works
        Auth::logout();
        $loginResponse = $this->post('/login', [
            'email' => 'alice.walker@pharmacy.test',
            'password' => 'SecurePass123!',
        ]);
        $loginResponse->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Requirement 87: Inactive or suspended staff login is blocked.
     */
    public function test_inactive_and_suspended_staff_login_is_blocked(): void
    {
        // 1. Create Inactive user
        $inactiveUser = User::create([
            'name' => 'Inactive Bob',
            'email' => 'bob.inactive@pharmacy.test',
            'password' => Hash::make('Password123!'),
            'role_id' => $this->cashierRole->id,
            'status' => 'inactive',
        ]);

        $response = $this->post('/login', [
            'email' => 'bob.inactive@pharmacy.test',
            'password' => 'Password123!',
        ]);
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();

        // 2. Create Suspended user
        $suspendedUser = User::create([
            'name' => 'Suspended Charlie',
            'email' => 'charlie.suspended@pharmacy.test',
            'password' => Hash::make('Password123!'),
            'role_id' => $this->cashierRole->id,
            'status' => 'suspended',
        ]);

        $response = $this->post('/login', [
            'email' => 'charlie.suspended@pharmacy.test',
            'password' => 'Password123!',
        ]);
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    /**
     * Requirement 88: Custom role permissions and backend 403 enforcement.
     */
    public function test_custom_role_permissions_and_backend_enforcement(): void
    {
        $permIds = Permission::whereIn('slug', ['medicines.view', 'inventory.view'])->pluck('id')->toArray();

        // Create custom role
        $roleResponse = $this->actingAs($this->superAdmin)->post(route('roles.store'), [
            'name' => 'Inventory Assistant',
            'description' => 'Can view medicines and inventory but no financial access',
            'status' => 'active',
            'permissions' => $permIds,
        ]);
        $roleResponse->assertRedirect(route('roles.index'));

        $customRole = Role::where('slug', 'inventory_assistant')->first();
        $this->assertNotNull($customRole);

        // Assign to user
        $assistant = User::create([
            'name' => 'Assistant Dave',
            'email' => 'dave.assistant@pharmacy.test',
            'password' => Hash::make('Password123!'),
            'role_id' => $customRole->id,
            'status' => 'active',
        ]);

        // Access allowed routes
        $this->actingAs($assistant)->get('/medicines')->assertStatus(200);
        $this->actingAs($assistant)->get('/inventory')->assertStatus(200);

        // Access denied route
        $this->actingAs($assistant)->get('/accounts')->assertStatus(403);
    }

    /**
     * Requirement 89: Permission toggle dynamically updates backend access.
     */
    public function test_permission_matrix_toggle_controls_backend_access(): void
    {
        $role = Role::create([
            'name' => 'Junior Auditor',
            'slug' => 'junior_auditor',
            'status' => 'active',
        ]);

        $user = User::create([
            'name' => 'Auditor Eve',
            'email' => 'eve.auditor@pharmacy.test',
            'password' => Hash::make('Password123!'),
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $auditPermId = Permission::where('slug', 'audit.view')->value('id');

        // Initially no audit.view permission
        $this->actingAs($user)->get(route('audit.index'))->assertStatus(403);

        // Grant audit.view via matrix update
        $this->actingAs($this->superAdmin)->put(route('roles.update', $role), [
            'name' => 'Junior Auditor',
            'status' => 'active',
            'permissions' => [$auditPermId],
        ])->assertRedirect(route('roles.index'));

        // Backend access now allowed
        $this->actingAs($user->fresh())->get(route('audit.index'))->assertStatus(200);

        // Revoke audit.view
        $this->actingAs($this->superAdmin)->put(route('roles.update', $role), [
            'name' => 'Junior Auditor',
            'status' => 'active',
            'permissions' => [],
        ])->assertRedirect(route('roles.index'));

        // Backend access again denied
        $this->actingAs($user->fresh())->get(route('audit.index'))->assertStatus(403);
    }

    /**
     * Requirement 90: Self-protection prevents removing the final active Super Admin.
     */
    public function test_final_super_admin_cannot_be_deactivated_or_deleted(): void
    {
        // Verify only 1 super admin exists
        $superAdminRole = Role::where('slug', 'super_admin')->first();
        $this->assertEquals(1, User::where('role_id', $superAdminRole->id)->where('status', 'active')->count());

        // Attempt deactivating final super admin
        $response = $this->actingAs($this->superAdmin)->put(route('staff.update', $this->superAdmin), [
            'name' => 'Dr. Super Admin',
            'email' => $this->superAdmin->email,
            'status' => 'inactive',
            'role_id' => $superAdminRole->id,
        ]);
        $response->assertSessionHas('error');

        $this->superAdmin->refresh();
        $this->assertEquals('active', $this->superAdmin->status);

        // Attempt deleting final super admin
        $deleteResponse = $this->actingAs($this->superAdmin)->delete(route('staff.destroy', $this->superAdmin));
        $deleteResponse->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $this->superAdmin->id]);
    }

    /**
     * Requirement 91: Approval decision lifecycle records approver and timestamp.
     */
    public function test_approval_decision_workflow_records_approver_and_time(): void
    {
        $request = ApprovalService::createRequest(
            requestType: 'stock_adjustment',
            requestedBy: $this->pharmacist->id,
            amount: 250.00,
            priority: 'high',
            reason: 'Need approval for batch write-off',
            requestedData: ['medicine_id' => 1, 'quantity' => 10, 'reason' => 'Damaged in transit']
        );

        $this->assertEquals(ApprovalStatus::PENDING, $request->status);
        $this->assertNotNull($request->request_number);

        // Super Admin approves request
        $response = $this->actingAs($this->superAdmin)->post(route('approvals.approve', $request), [
            'comments' => 'Verified and approved for adjustment.',
        ]);

        $response->assertRedirect(route('approvals.index'));
        $response->assertSessionHas('success');

        $request->refresh();
        $this->assertEquals(ApprovalStatus::APPROVED, $request->status);
        $this->assertEquals($this->superAdmin->id, $request->approver_id);
    }

    /**
     * Requirement 92: Concurrency protection prevents double approval or decision race.
     */
    public function test_double_approval_attempt_is_prevented(): void
    {
        $request = ApprovalService::createRequest(
            requestType: 'refund',
            requestedBy: $this->cashier->id,
            amount: 500.00,
            requestedData: ['refund_id' => 5]
        );

        // First approval succeeds
        $res1 = ApprovalService::approve($request->id, $this->superAdmin, 'First approval');
        $this->assertEquals(ApprovalStatus::APPROVED, $res1->status);

        // Second approval attempt throws exception / rejected
        $this->expectException(\RuntimeException::class);
        ApprovalService::approve($request->id, $this->superAdmin, 'Duplicate approval attempt');
    }

    /**
     * Requirement 93: Rejection requires a mandatory reason.
     */
    public function test_rejection_requires_mandatory_reason(): void
    {
        $request = ApprovalService::createRequest(
            requestType: 'expense',
            requestedBy: $this->cashier->id,
            amount: 1500.00,
            requestedData: ['category_id' => 1, 'amount' => 1500]
        );

        // Attempt rejection without reason
        $response = $this->actingAs($this->superAdmin)->post(route('approvals.reject', $request), [
            'reason' => '',
        ]);
        $response->assertSessionHasErrors(['reason']);

        // Attempt rejection with valid reason
        $validResponse = $this->actingAs($this->superAdmin)->post(route('approvals.reject', $request), [
            'reason' => 'Exceeds branch petty cash allocation.',
        ]);
        $validResponse->assertRedirect(route('approvals.index'));

        $request->refresh();
        $this->assertEquals(ApprovalStatus::REJECTED, $request->status);
    }

    /**
     * Requirement 94: Self-approval policy restricts requesters from approving own sensitive requests.
     */
    public function test_self_approval_is_restricted_for_requester(): void
    {
        Setting::set('approval_self_approval_allowed', '0', 'boolean', 'Approvals');

        // Create a manager with approvals.action permission
        $managerRole = Role::where('slug', 'manager')->first();
        $managerUser = User::create([
            'name' => 'Manager Frank',
            'email' => 'frank.manager@pharmacy.test',
            'password' => Hash::make('Password123!'),
            'role_id' => $managerRole->id,
            'status' => 'active',
        ]);
        // Ensure manager has approvals.view and approvals.action
        $approvalPerms = Permission::whereIn('slug', ['approvals.view', 'approvals.action'])->pluck('id');
        $managerRole->permissions()->syncWithoutDetaching($approvalPerms);

        $request = ApprovalService::createRequest(
            requestType: 'discount',
            requestedBy: $managerUser->id,
            amount: 350.00,
            requestedData: ['discount_percent' => 25]
        );

        // Manager tries to approve own request
        $response = $this->actingAs($managerUser)->post(route('approvals.approve', $request), [
            'comments' => 'Self approving my discount',
        ]);

        $response->assertSessionHas('error');
        $request->refresh();
        $this->assertEquals(ApprovalStatus::PENDING, $request->status);
    }

    /**
     * Requirement 95 & 96: In-app notifications creation, unread count, and deduplication.
     */
    public function test_notification_creation_unread_counter_and_deduplication(): void
    {
        $initialCount = NotificationService::getUnreadCount();

        // 1. Send low stock alert
        $notif1 = NotificationService::send(
            type: 'low_stock',
            title: 'Low Stock Alert',
            message: 'Napa Extra 500mg is below threshold (4 units remaining).',
            priority: 'high',
            actionUrl: '/inventory',
            data: ['reference_id' => 1]
        );
        $this->assertNotNull($notif1);

        $newCount = NotificationService::getUnreadCount();
        $this->assertEquals($initialCount + 1, $newCount);

        // 2. Duplicate alert with same reference should NOT create a duplicate unread notification
        $initialTotalCount = ApplicationNotification::count();
        $notifDuplicate = NotificationService::send(
            type: 'low_stock',
            title: 'Low Stock Alert Duplicate',
            message: 'Napa Extra 500mg is still below threshold.',
            priority: 'high',
            actionUrl: '/inventory',
            data: ['reference_id' => 1]
        );
        $this->assertEquals($initialTotalCount, ApplicationNotification::count());
        $this->assertEquals($newCount, NotificationService::getUnreadCount());

        // 3. Mark read decrements unread count
        $this->actingAs($this->superAdmin)->post(route('notifications.mark-read', $notif1));
        $this->assertEquals($initialCount, NotificationService::getUnreadCount());
    }

    /**
     * Requirement 97 & 98: Barcode generation, label printing, and duplicate rejection.
     */
    public function test_barcode_generation_uniqueness_and_duplicate_rejection(): void
    {
        $category = MedicineCategory::first();
        $unit = Unit::first();

        // Create medicine without barcode
        $med = Medicine::create([
            'name' => 'Amoxicillin 500mg Capsule',
            'slug' => 'amoxicillin-500mg-capsule',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'base_unit_id' => $unit->id,
            'sku' => 'MED-AMX-500',
            'purchase_price' => 12.00,
            'selling_price' => 15.00,
            'status' => 'active',
        ]);

        $this->assertNull($med->barcode);

        // Generate internal barcode
        $barcode = BarcodeService::generateInternalBarcode($med->id);
        $this->assertNotNull($barcode);
        $this->assertStringStartsWith('200', $barcode);

        $med->update(['barcode' => $barcode]);
        $this->assertEquals($barcode, $med->fresh()->barcode);

        // Verify lookup by barcode works
        $found = Medicine::where('barcode', $barcode)->first();
        $this->assertNotNull($found);
        $this->assertEquals($med->id, $found->id);

        // Attempt assigning an existing duplicate barcode to another medicine fails validation
        $med2 = Medicine::create([
            'name' => 'Paracetamol Syrup 100ml',
            'slug' => 'paracetamol-syrup-100ml',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'base_unit_id' => $unit->id,
            'sku' => 'MED-PCM-100',
            'purchase_price' => 20.00,
            'selling_price' => 25.00,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('barcodes.manual', $med2), [
            'barcode' => $barcode,
        ]);
        $response->assertSessionHasErrors(['barcode']);
    }

    /**
     * Requirement 99, 100, 101, 102: Loyalty point earning, reversal, redemption, and double redemption prevention.
     */
    public function test_loyalty_point_lifecycle_earning_reversal_and_redemption(): void
    {
        Setting::set('loyalty_enabled', '1', 'boolean', 'Loyalty');
        Setting::set('loyalty_spend_per_point', '100', 'number', 'Loyalty');
        Setting::set('loyalty_point_redemption_value', '1.00', 'number', 'Loyalty');
        Setting::set('loyalty_min_redemption_points', '10', 'number', 'Loyalty');

        $customer = Customer::create([
            'customer_code' => 'CUST-00099',
            'name' => 'John Loyalty Doe',
            'phone' => '+15551112233',
            'loyalty_points' => 0,
        ]);

        // 1. Earn points from 1000 spend -> 10 points
        $earned = LoyaltyService::calculatePointsEarned(1000.00);
        $this->assertEquals(10, $earned);

        $customer->update(['loyalty_points' => 10]);

        // 2. Return reversal: Refund 500 spend -> reverse 5 points
        LoyaltyService::reversePointsForReturn($customer->id, 500.00, 101, 'REF-001');
        $customer->refresh();
        $this->assertEquals(5, $customer->loyalty_points);

        // Add 95 more points for redemption test
        $customer->update(['loyalty_points' => 100]);

        // 3. Redeem 30 points -> balance becomes 70
        $result = LoyaltyService::redeemPoints($customer->id, 30, 102);
        $this->assertEquals(30.00, $result['discount_amount']);
        $this->assertEquals(70, $result['new_balance']);

        $customer->refresh();
        $this->assertEquals(70, $customer->loyalty_points);

        // 4. Over-redemption prevention
        $this->expectException(\RuntimeException::class);
        LoyaltyService::redeemPoints($customer->id, 80, 103);
    }

    /**
     * Requirement 103: Coupon validation and expiration enforcement via API.
     */
    public function test_coupon_validation_and_expiration(): void
    {
        $this->actingAs($this->superAdmin);

        $activeCoupon = Coupon::create([
            'code' => 'HEALTH20',
            'discount_type' => 'percentage',
            'discount_value' => 20.00,
            'min_purchase' => 100.00,
            'max_discount' => 50.00,
            'valid_from' => Carbon::yesterday(),
            'valid_until' => Carbon::tomorrow(),
            'is_active' => true,
        ]);

        $expiredCoupon = Coupon::create([
            'code' => 'EXPIRED10',
            'discount_type' => 'fixed',
            'discount_value' => 10.00,
            'min_purchase' => 50.00,
            'valid_from' => Carbon::now()->subDays(10),
            'valid_until' => Carbon::now()->subDays(2),
            'is_active' => true,
        ]);

        // Valid active coupon on $200 cart (20% of 200 = 40, capped at max_discount 50)
        $val1 = $this->postJson(route('coupons.validate'), [
            'code' => 'HEALTH20',
            'subtotal' => 200.00,
        ]);
        $val1->assertStatus(200);
        $val1->assertJson([
            'valid' => true,
            'code' => 'HEALTH20',
            'discount_amount' => 40.00,
        ]);

        // Under min purchase ($50 cart)
        $valUnder = $this->postJson(route('coupons.validate'), [
            'code' => 'HEALTH20',
            'subtotal' => 50.00,
        ]);
        $valUnder->assertStatus(400);
        $valUnder->assertJson([
            'valid' => false,
        ]);

        // Expired coupon fails
        $valExpired = $this->postJson(route('coupons.validate'), [
            'code' => 'EXPIRED10',
            'subtotal' => 150.00,
        ]);
        $valExpired->assertStatus(400);
        $valExpired->assertJson([
            'valid' => false,
            'message' => 'This coupon has expired.',
        ]);
    }

    /**
     * Requirement 104 & 105: Audit logging, role change tracking, and password redaction.
     */
    public function test_audit_logging_and_sensitive_credential_redaction(): void
    {
        // 1. Audit role change
        $targetUser = User::create([
            'name' => 'Target User',
            'email' => 'target.user@pharmacy.test',
            'password' => Hash::make('Secret123!'),
            'role_id' => $this->cashierRole->id,
            'status' => 'active',
        ]);

        $this->actingAs($this->superAdmin)->put(route('staff.update', $targetUser), [
            'name' => 'Target User',
            'email' => 'target.user@pharmacy.test',
            'role_id' => $this->pharmacistRole->id,
            'status' => 'active',
        ]);

        $log = AuditLog::where('user_id', $this->superAdmin->id)
            ->where('record_id', $targetUser->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertEquals('update', $log->action);
        $this->assertArrayHasKey('role_id', $log->new_values);

        // 2. Sensitive fields redaction check
        $this->actingAs($this->pharmacist)->put(route('profile.password'), [
            'current_password' => 'Password123!',
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);

        $securityLog = AuditLog::where('user_id', $this->pharmacist->id)
            ->where('module', 'security')
            ->latest('id')
            ->first();

        $this->assertNotNull($securityLog);
        $logJson = json_encode($securityLog->toArray());
        $this->assertStringNotContainsString('BrandNewPassword123!', $logJson);
        $this->assertStringNotContainsString('Password123!', $logJson);
    }

    /**
     * Requirement 106 & 107: Trash recovery and unique-field conflict prevention.
     */
    public function test_trash_restore_and_conflict_handling(): void
    {
        $category = MedicineCategory::first();
        $unit = Unit::first();

        $med = Medicine::create([
            'name' => 'Omeprazole 20mg Capsule',
            'slug' => 'omeprazole-20mg-capsule',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'base_unit_id' => $unit->id,
            'sku' => 'MED-OMP-20',
            'barcode' => '200123456789',
            'purchase_price' => 5.00,
            'selling_price' => 7.50,
            'status' => 'active',
        ]);

        // Soft delete medicine
        $med->delete();
        $this->assertSoftDeleted('medicines', ['id' => $med->id]);

        // Verify Trash page lists it
        $trashIndex = $this->actingAs($this->superAdmin)->get(route('trash.index'));
        $trashIndex->assertStatus(200);
        $trashIndex->assertSee('Omeprazole 20mg Capsule');

        // Restore medicine successfully
        $restoreRes = $this->actingAs($this->superAdmin)->post(route('trash.restore', ['module' => 'medicines', 'id' => $med->id]));
        $restoreRes->assertSessionHas('success');
        $this->assertNotSoftDeleted('medicines', ['id' => $med->id]);

        // 2. Conflict Handling Test on Customer Restore
        $cust1 = Customer::create([
            'customer_code' => 'CUST-CNF-01',
            'name' => 'Original Customer',
            'phone' => '+15559998888',
        ]);
        $cust1->delete();
        $this->assertSoftDeleted('customers', ['id' => $cust1->id]);

        // Create an active customer with conflicting phone number
        Customer::create([
            'customer_code' => 'CUST-CNF-02',
            'name' => 'Conflicting Active Customer',
            'phone' => '+15559998888',
        ]);

        // Attempt restoring conflicting record
        $conflictRes = $this->actingAs($this->superAdmin)->post(route('trash.restore', ['module' => 'customers', 'id' => $cust1->id]));
        $conflictRes->assertSessionHas('error');
        $this->assertSoftDeleted('customers', ['id' => $cust1->id]);
    }

    /**
     * Requirement 108 & 109: Profile updating, password changing, and verification.
     */
    public function test_profile_update_and_secure_password_change(): void
    {
        $this->actingAs($this->cashier);

        // Update profile name and phone
        $response = $this->put(route('profile.update'), [
            'name' => 'David Kim Updated',
            'email' => $this->cashier->email,
            'phone' => '+15554443322',
        ]);
        $response->assertSessionHas('success');

        $this->cashier->refresh();
        $this->assertEquals('David Kim Updated', $this->cashier->name);
        $this->assertEquals('+15554443322', $this->cashier->phone);

        // Change password: Wrong current password rejected
        $wrongPassRes = $this->put(route('profile.password'), [
            'current_password' => 'WrongCurrentPass!',
            'password' => 'ValidNewPassword123!',
            'password_confirmation' => 'ValidNewPassword123!',
        ]);
        $wrongPassRes->assertSessionHasErrors(['current_password']);

        // Change password: Valid current password succeeded
        $correctPassRes = $this->put(route('profile.password'), [
            'current_password' => 'Password123!',
            'password' => 'ValidNewPassword123!',
            'password_confirmation' => 'ValidNewPassword123!',
        ]);
        $correctPassRes->assertSessionHas('success');

        $this->cashier->refresh();
        $this->assertTrue(Hash::check('ValidNewPassword123!', $this->cashier->password));
    }

    /**
     * Requirement 110: Direct route security returns 403 for unauthorized users.
     */
    public function test_direct_route_security_returns_403_for_unauthorized_users(): void
    {
        // Cashier does not have staff.view, roles.view, approvals.view, audit.view, trash.view
        $this->actingAs($this->cashier);

        $this->get(route('staff.index'))->assertStatus(403);
        $this->get(route('roles.index'))->assertStatus(403);
        $this->get(route('approvals.index'))->assertStatus(403);
        $this->get(route('audit.index'))->assertStatus(403);
        $this->get(route('trash.index'))->assertStatus(403);
    }
}
