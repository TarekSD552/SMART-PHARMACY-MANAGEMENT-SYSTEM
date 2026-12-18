<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Development / Test demo users only (never populated in production)
        if (!app()->environment(['local', 'testing'])) {
            return;
        }

        $password = Hash::make('Password123!');

        $superAdminRole = Role::where('slug', 'super_admin')->first();
        $adminRole = Role::where('slug', 'admin')->first();
        $managerRole = Role::where('slug', 'manager')->first();
        $pharmacistRole = Role::where('slug', 'pharmacist')->first();
        $cashierRole = Role::where('slug', 'cashier')->first();
        $inventoryRole = Role::where('slug', 'inventory_staff')->first();

        $users = [
            [
                'name' => 'Dr. Alexander Vance (Super Admin)',
                'email' => 'superadmin@pharmacy.test',
                'phone' => '+1 (555) 019-2831',
                'password' => $password,
                'role_id' => $superAdminRole?->id,
                'status' => 'active',
            ],
            [
                'name' => 'Sarah Connor (Pharmacy Admin)',
                'email' => 'admin@pharmacy.test',
                'phone' => '+1 (555) 014-9921',
                'password' => $password,
                'role_id' => $adminRole?->id,
                'status' => 'active',
            ],
            [
                'name' => 'Marcus Sterling (Operations Manager)',
                'email' => 'manager@pharmacy.test',
                'phone' => '+1 (555) 018-4432',
                'password' => $password,
                'role_id' => $managerRole?->id,
                'status' => 'active',
            ],
            [
                'name' => 'Dr. Elena Rostova (Lead Pharmacist)',
                'email' => 'pharmacist@pharmacy.test',
                'phone' => '+1 (555) 012-7788',
                'password' => $password,
                'role_id' => $pharmacistRole?->id,
                'status' => 'active',
            ],
            [
                'name' => 'David Kim (POS Cashier)',
                'email' => 'cashier@pharmacy.test',
                'phone' => '+1 (555) 016-5544',
                'password' => $password,
                'role_id' => $cashierRole?->id,
                'status' => 'active',
            ],
            [
                'name' => 'James Miller (Inventory Specialist)',
                'email' => 'inventory@pharmacy.test',
                'phone' => '+1 (555) 017-3311',
                'password' => $password,
                'role_id' => $inventoryRole?->id,
                'status' => 'active',
            ],
            [
                'name' => 'Deactivated User (Test Inactive)',
                'email' => 'inactive@pharmacy.test',
                'phone' => '+1 (555) 019-0000',
                'password' => $password,
                'role_id' => $cashierRole?->id,
                'status' => 'inactive',
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }
    }
}
