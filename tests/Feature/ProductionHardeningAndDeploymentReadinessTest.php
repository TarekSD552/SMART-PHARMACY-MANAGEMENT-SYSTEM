<?php

namespace Tests\Feature;

use App\Console\Commands\CreateAdminCommand;
use App\Console\Commands\HealthCheckCommand;
use App\Models\Role;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionHardeningAndDeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test 1: Public /health endpoint returns 200 OK with JSON status.
     */
    public function test_public_health_endpoint_returns_200_ok(): void
    {
        $response = $this->get('/health');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'OK',
        ]);
        $response->assertJsonStructure(['status', 'timestamp']);
    }

    /**
     * Test 2: Standard production security headers are attached to HTTP responses.
     */
    public function test_production_security_headers_are_applied(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    /**
     * Test 3: Artisan health check command executes and outputs OK status.
     */
    public function test_artisan_health_check_command_runs_successfully(): void
    {
        $this->artisan('pharmacy:health')
            ->expectsOutputToContain('OVERALL STATUS: OK')
            ->assertExitCode(0);
    }

    /**
     * Test 4: Custom production error views exist and render cleanly.
     */
    public function test_custom_production_error_views_exist(): void
    {
        $this->assertTrue(view()->exists('errors.403'));
        $this->assertTrue(view()->exists('errors.404'));
        $this->assertTrue(view()->exists('errors.419'));
        $this->assertTrue(view()->exists('errors.429'));
        $this->assertTrue(view()->exists('errors.500'));
        $this->assertTrue(view()->exists('errors.503'));
    }

    /**
     * Test 5: Artisan create-admin command creates a valid Super Admin user.
     */
    public function test_artisan_create_admin_command_creates_super_admin(): void
    {
        Role::firstOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Administrator', 'is_system' => true]
        );

        $uniqueEmail = 'newadmin_' . uniqid() . '@example.com';

        $this->artisan('pharmacy:create-admin', [
            '--name' => 'Dr. Production Setup Admin',
            '--email' => $uniqueEmail,
            '--password' => 'SecurePass2026!#',
        ])->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'email' => $uniqueEmail,
            'name' => 'Dr. Production Setup Admin',
            'status' => 'active',
        ]);

        $created = User::where('email', $uniqueEmail)->first();
        $this->assertNotNull($created);
        $this->assertEquals('super_admin', $created->role->slug);
    }

    /**
     * Test 6: Backup retention cleaner runs safely without errors.
     */
    public function test_backup_retention_cleaner_runs_safely(): void
    {
        $deleted = BackupService::cleanOldBackups(30);
        $this->assertIsInt($deleted);
    }
}
