<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseOneFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_is_redirected_to_login_from_root(): void
    {
        $response = $this->get('/');
        $response->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_protected_dashboard(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect(route('login'));
    }

    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Smart Pharmacy');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $inactiveUser = User::where('status', 'inactive')->first();

        $this->assertNotNull($inactiveUser, 'Inactive test user should exist from seeding.');

        $response = $this->post('/login', [
            'email' => $inactiveUser->email,
            'password' => 'Password123!',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_active_super_admin_can_login_and_access_dashboard(): void
    {
        $user = User::where('email', 'superadmin@pharmacy.test')->first();

        $this->assertNotNull($user, 'Super admin user must exist.');

        $loginResponse = $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ]);

        $loginResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $dashboardResponse = $this->actingAs($user)->get('/dashboard');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee("Today's Sales");
        $dashboardResponse->assertSee("Executive Dashboard");
    }

    public function test_user_can_access_profile_page(): void
    {
        $user = User::where('email', 'superadmin@pharmacy.test')->first();

        $response = $this->actingAs($user)->get('/profile');
        $response->assertStatus(200);
        $response->assertSee('Staff Profile');
    }

    public function test_user_can_update_profile_and_password(): void
    {
        $user = User::where('email', 'pharmacist@pharmacy.test')->first();

        $response = $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'Password123!',
            'password' => 'NewPassword999!',
            'password_confirmation' => 'NewPassword999!',
        ]);

        $response->assertSessionHas('success');

        // Verify password was updated
        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword999!', $user->password));
    }

    public function test_module_placeholders_render_without_errors(): void
    {
        $user = User::where('email', 'superadmin@pharmacy.test')->first();

        $modules = ['pos', 'medicines', 'inventory', 'purchases', 'suppliers', 'customers'];

        foreach ($modules as $module) {
            $response = $this->actingAs($user)->get("/{$module}");
            $response->assertStatus(200);
            $response->assertSee('Phase');
        }
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::where('email', 'superadmin@pharmacy.test')->first();

        $response = $this->actingAs($user)->post('/logout');
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_roles_and_permissions_foundation(): void
    {
        $superAdminRole = Role::where('slug', 'super_admin')->first();
        $this->assertNotNull($superAdminRole);
        $this->assertNotEmpty($superAdminRole->permissions);

        $superAdmin = User::where('email', 'superadmin@pharmacy.test')->first();
        $this->assertTrue($superAdmin->hasRole('super_admin'));
        $this->assertTrue($superAdmin->hasPermission('medicines.view'));
    }
}
