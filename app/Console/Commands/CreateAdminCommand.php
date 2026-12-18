<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pharmacy:create-admin
                            {--name= : The name of the Super Admin}
                            {--email= : The email of the Super Admin}
                            {--password= : The password (optional, prompt used if omitted)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Securely create the initial production Super Admin user';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('==================================================');
        $this->info(' SMART PHARMACY — INITIAL SUPER ADMIN SETUP');
        $this->info('==================================================');

        $superAdminRole = Role::firstOrCreate(
            ['slug' => 'super_admin'],
            [
                'name' => 'Super Administrator',
                'description' => 'Full administrative access to all dispensary features, configurations, and audits.',
                'is_system' => true,
            ]
        );

        $name = $this->option('name') ?: $this->ask('Enter Administrator Name');
        $email = $this->option('email') ?: $this->ask('Enter Administrator Work Email');

        // Validate basic inputs
        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        // Check if email already exists
        if (User::where('email', $email)->exists()) {
            $this->error("A user with email [{$email}] already exists. Creation aborted.");
            return self::FAILURE;
        }

        // Secure password prompt (hidden input)
        $password = $this->option('password');
        if (empty($password)) {
            $password = $this->secret('Enter Secure Password (minimum 8 characters)');
            $confirmPassword = $this->secret('Confirm Secure Password');

            if ($password !== $confirmPassword) {
                $this->error('Passwords do not match. Creation aborted.');
                return self::FAILURE;
            }
        }

        if (strlen((string) $password) < 8) {
            $this->error('Password must be at least 8 characters long. Creation aborted.');
            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role_id' => $superAdminRole->id,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->newLine();
        $this->info("✓ Super Admin [{$user->name}] successfully created with email [{$user->email}].");
        $this->info("✓ Assigned Role: Super Administrator (ID: {$superAdminRole->id})");
        $this->info("✓ Account Status: Active");
        $this->newLine();

        return self::SUCCESS;
    }
}
