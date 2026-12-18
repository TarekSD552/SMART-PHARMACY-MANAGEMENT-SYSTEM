<?php

namespace Database\Seeders;

use App\Enums\AccountType;
use App\Enums\BatchStatus;
use App\Models\Account;
use App\Models\CashRegister;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Designation;
use App\Models\DosageForm;
use App\Models\ExpenseCategory;
use App\Models\GenericName;
use App\Models\IncomeCategory;
use App\Models\InvoiceSetting;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineUnitConversion;
use App\Models\PaymentMethod;
use App\Models\Pharmacy;
use App\Models\Setting;
use App\Models\StaffProfile;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PharmacyMasterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Business Profile
        Pharmacy::firstOrCreate(
            ['code' => 'PHARM-001'],
            [
                'name' => 'Smart Pharmacy & Dispensary Central',
                'email' => 'contact@smartpharmacy.test',
                'phone' => '+1 (555) 019-8800',
                'address' => '742 Evergreen Terrace, Medical District',
                'city' => 'Springfield',
                'state' => 'OR',
                'postal_code' => '97477',
                'country' => 'USA',
                'license_number' => 'RX-LIC-2026-9921A',
                'tax_number' => 'US-EIN-8829102-01',
                'currency' => 'USD',
                'currency_symbol' => '$',
                'timezone' => 'America/New_York',
                'invoice_footer' => 'Thank you for choosing Smart Pharmacy. Wishing you good health!',
                'status' => 'active',
            ]
        );

        // 2. Departments
        $deptDispensary = Department::firstOrCreate(['code' => 'DISP'], ['name' => 'Dispensary Counter', 'description' => 'Prescription and OTC dispensing']);
        $deptClinical = Department::firstOrCreate(['code' => 'CLIN'], ['name' => 'Clinical Pharmacy', 'description' => 'Medication review and patient counseling']);
        $deptInventory = Department::firstOrCreate(['code' => 'INVT'], ['name' => 'Inventory & Procurement', 'description' => 'Supplier orders and stock management']);
        $deptAccounts = Department::firstOrCreate(['code' => 'ACCT'], ['name' => 'Accounts & Finance', 'description' => 'Cash registers and financial ledgers']);

        // 3. Designations
        $desigChief = Designation::firstOrCreate(['code' => 'CHIEF_PHARM'], ['name' => 'Chief Pharmacist']);
        $desigLead = Designation::firstOrCreate(['code' => 'LEAD_PHARM'], ['name' => 'Lead Pharmacist']);
        $desigCashier = Designation::firstOrCreate(['code' => 'CASHIER'], ['name' => 'Dispensary Cashier']);
        $desigOfficer = Designation::firstOrCreate(['code' => 'INVT_OFFICER'], ['name' => 'Inventory Controller']);

        // 4. Attach Staff Profiles to existing Phase 1 Users
        $users = User::all();
        foreach ($users as $user) {
            if (!$user->staffProfile) {
                $code = 'EMP-' . str_pad($user->id, 4, '0', STR_PAD_LEFT);
                $deptId = match($user->role?->slug) {
                    'pharmacist' => $deptClinical->id,
                    'cashier' => $deptDispensary->id,
                    'inventory_staff' => $deptInventory->id,
                    default => $deptDispensary->id,
                };
                $desigId = match($user->role?->slug) {
                    'super_admin' => $desigChief->id,
                    'pharmacist' => $desigLead->id,
                    'cashier' => $desigCashier->id,
                    'inventory_staff' => $desigOfficer->id,
                    default => $desigChief->id,
                };

                StaffProfile::create([
                    'user_id' => $user->id,
                    'department_id' => $deptId,
                    'designation_id' => $desigId,
                    'employee_code' => $code,
                    'joining_date' => now()->subMonths(6),
                    'emergency_contact' => '+1 (555) 019-9988',
                    'salary' => 4500.00,
                ]);
            }
        }

        // 5. Medicine Categories
        $categories = [
            'Antibiotics' => 'Medications for bacterial infections',
            'Analgesics & Pain Relief' => 'Painkillers and anti-inflammatory drugs',
            'Antihypertensives' => 'Cardiovascular and blood pressure management',
            'Antidiabetics' => 'Insulin and blood glucose regulators',
            'Antihistamines' => 'Allergy and cold relief medications',
            'Gastrointestinal' => 'Acid reflux, antacids and ulcer protection',
            'Vitamins & Supplements' => 'Nutritional and mineral supplements',
        ];
        $catModels = [];
        foreach ($categories as $name => $desc) {
            $catModels[$name] = MedicineCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $desc, 'is_active' => true]
            );
        }

        // 6. Generic Names
        $generics = [
            'Amoxicillin' => 'Broad-spectrum beta-lactam antibiotic',
            'Paracetamol' => 'Analgesic and antipyretic pain reliever',
            'Omeprazole' => 'Proton-pump inhibitor for acid suppression',
            'Metformin Hydrochloride' => 'Biguanide antihyperglycemic for Type 2 diabetes',
            'Amlodipine Besylate' => 'Calcium channel blocker for hypertension',
            'Cetirizine Dihydrochloride' => 'Second-generation antihistamine for allergies',
        ];
        $genModels = [];
        foreach ($generics as $name => $desc) {
            $genModels[$name] = GenericName::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $desc, 'is_active' => true]
            );
        }

        // 7. Manufacturers
        $manufacturers = [
            'Pfizer Pharmaceuticals' => '+1 (555) 011-2200',
            'Novartis Healthcare' => '+1 (555) 011-3300',
            'AstraZeneca BioSciences' => '+1 (555) 011-4400',
            'GlaxoSmithKline (GSK)' => '+1 (555) 011-5500',
        ];
        $mfgModels = [];
        foreach ($manufacturers as $name => $phone) {
            $mfgModels[$name] = Manufacturer::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'phone' => $phone, 'is_active' => true]
            );
        }

        // 8. Dosage Forms
        $dosageForms = ['Tablet', 'Capsule', 'Syrup', 'Suspension', 'Injection', 'Ointment', 'Eye Drops'];
        $formModels = [];
        foreach ($dosageForms as $form) {
            $formModels[$form] = DosageForm::firstOrCreate(
                ['slug' => Str::slug($form)],
                ['name' => $form, 'is_active' => true]
            );
        }

        // 9. Units (Base & Packaging)
        $units = [
            'Piece' => 'pcs',
            'Tablet' => 'tab',
            'Capsule' => 'cap',
            'Strip' => 'strip',
            'Box' => 'box',
            'Bottle' => 'btl',
            'Tube' => 'tube',
            'Vial' => 'vial',
        ];
        $unitModels = [];
        foreach ($units as $name => $sym) {
            $unitModels[$name] = Unit::firstOrCreate(
                ['name' => $name],
                ['symbol' => $sym, 'is_active' => true]
            );
        }

        // 10. Suppliers
        $sup1 = Supplier::firstOrCreate(
            ['supplier_code' => 'SUP-001'],
            [
                'company_name' => 'Apex Healthcare Logistics',
                'contact_person' => 'Robert Jenkins',
                'phone' => '+1 (555) 014-4411',
                'email' => 'orders@apexlogistics.test',
                'address' => '400 Industrial Parkway, Springfield',
                'status' => 'active',
            ]
        );
        $sup2 = Supplier::firstOrCreate(
            ['supplier_code' => 'SUP-002'],
            [
                'company_name' => 'Metro Pharmaceutical Wholesalers',
                'contact_person' => 'Claire Hughes',
                'phone' => '+1 (555) 014-5522',
                'email' => 'sales@metropharma.test',
                'address' => '120 Logistics Boulevard, Springfield',
                'status' => 'active',
            ]
        );

        // 11. Chart of Accounts
        $accCash = Account::firstOrCreate(
            ['name' => 'Main POS Cash Drawer #01'],
            [
                'type' => AccountType::CASH,
                'opening_balance' => 500.00,
                'current_balance' => 500.00,
                'is_active' => true,
            ]
        );
        $accBank = Account::firstOrCreate(
            ['name' => 'First National Commercial Checking'],
            [
                'account_number' => '4091-2831-9921',
                'bank_name' => 'First National Bank',
                'type' => AccountType::BANK,
                'opening_balance' => 25000.00,
                'current_balance' => 25000.00,
                'is_active' => true,
            ]
        );

        // 12. Payment Methods
        PaymentMethod::firstOrCreate(
            ['code' => 'cash'],
            [
                'name' => 'Cash Payment',
                'slug' => 'cash',
                'type' => 'cash',
                'account_id' => $accCash->id,
                'is_active' => true,
            ]
        );
        PaymentMethod::firstOrCreate(
            ['code' => 'card'],
            [
                'name' => 'Credit / Debit Card',
                'slug' => 'card',
                'type' => 'card',
                'account_id' => $accBank->id,
                'is_active' => true,
            ]
        );
        PaymentMethod::firstOrCreate(
            ['code' => 'mobile_banking'],
            [
                'name' => 'Mobile Financial Service (MFS)',
                'slug' => 'mobile-banking',
                'type' => 'mobile_banking',
                'account_id' => $accBank->id,
                'is_active' => true,
            ]
        );

        // 13. Expense Categories
        ExpenseCategory::firstOrCreate(['code' => 'UTIL'], ['name' => 'Store Utilities & Power', 'is_active' => true]);
        ExpenseCategory::firstOrCreate(['code' => 'RENT'], ['name' => 'Commercial Store Rent', 'is_active' => true]);
        ExpenseCategory::firstOrCreate(['code' => 'PACK'], ['name' => 'Dispensing Packaging & Bags', 'is_active' => true]);
        ExpenseCategory::firstOrCreate(['code' => 'MAINT'], ['name' => 'Cold Chain & Equipment Maintenance', 'is_active' => true]);

        // 14. Income Categories
        IncomeCategory::firstOrCreate(['code' => 'REBATE'], ['name' => 'Manufacturer Volume Rebate', 'is_active' => true]);
        IncomeCategory::firstOrCreate(['code' => 'CONSULT'], ['name' => 'Patient Consultation Fee', 'is_active' => true]);

        // 15. Sample Seed Medicines & Customers (Local/Testing Environment Only)
        if (app()->environment(['local', 'testing'])) {
            $medAmox = Medicine::firstOrCreate(
                ['sku' => 'MED-AMOX-500'],
                [
                    'category_id' => $catModels['Antibiotics']->id,
                    'generic_id' => $genModels['Amoxicillin']->id,
                    'manufacturer_id' => $mfgModels['GlaxoSmithKline (GSK)']->id,
                    'dosage_form_id' => $formModels['Capsule']->id,
                    'base_unit_id' => $unitModels['Capsule']->id,
                    'name' => 'Amoxil 500mg Capsule',
                    'slug' => 'amoxil-500mg-capsule',
                    'barcode' => '890102030401',
                    'strength' => '500mg',
                    'shelf_location' => 'Rack A-01',
                    'reorder_level' => 50,
                    'min_stock' => 20,
                    'purchase_price' => 0.40, // Base unit (per capsule)
                    'selling_price' => 0.75,  // Base unit (per capsule)
                    'mrp' => 0.80,
                    'tax_rate' => 5.00,
                    'is_prescription_required' => true,
                    'status' => 'active',
                ]
            );

            // Unit conversions for Amoxil: 1 Strip = 10 Capsules, 1 Box = 100 Capsules (10 Strips)
            MedicineUnitConversion::firstOrCreate(
                ['medicine_id' => $medAmox->id, 'unit_id' => $unitModels['Strip']->id],
                [
                    'conversion_factor' => 10.0000,
                    'is_purchase_unit' => false,
                    'is_sale_unit' => true,
                    'unit_barcode' => '890102030402',
                    'selling_price' => 7.20,
                ]
            );
            MedicineUnitConversion::firstOrCreate(
                ['medicine_id' => $medAmox->id, 'unit_id' => $unitModels['Box']->id],
                [
                    'conversion_factor' => 100.0000,
                    'is_purchase_unit' => true,
                    'is_sale_unit' => true,
                    'unit_barcode' => '890102030403',
                    'selling_price' => 70.00,
                ]
            );

            // Batches for Amoxil (Batch 1: Active In Stock; Batch 2: Near Expiry)
            MedicineBatch::firstOrCreate(
                ['medicine_id' => $medAmox->id, 'batch_number' => 'AMX-2026-B1'],
                [
                    'supplier_id' => $sup1->id,
                    'manufacturing_date' => now()->subMonths(3),
                    'expiry_date' => now()->addMonths(18),
                    'purchase_cost' => 0.40,
                    'selling_price' => 0.75,
                    'mrp' => 0.80,
                    'received_quantity' => 1000, // 10 boxes (1000 capsules)
                    'available_quantity' => 840,
                    'status' => BatchStatus::ACTIVE,
                ]
            );

            MedicineBatch::firstOrCreate(
                ['medicine_id' => $medAmox->id, 'batch_number' => 'AMX-2025-OLD'],
                [
                    'supplier_id' => $sup1->id,
                    'manufacturing_date' => now()->subMonths(18),
                    'expiry_date' => now()->addDays(45), // Near expiry demo batch (< 60 days)
                    'purchase_cost' => 0.38,
                    'selling_price' => 0.70,
                    'mrp' => 0.80,
                    'received_quantity' => 200,
                    'available_quantity' => 30,
                    'status' => BatchStatus::NEAR_EXPIRY,
                ]
            );

            // Medicine 2: Paracetamol 500mg
            $medPara = Medicine::firstOrCreate(
                ['sku' => 'MED-PARA-500'],
                [
                    'category_id' => $catModels['Analgesics & Pain Relief']->id,
                    'generic_id' => $genModels['Paracetamol']->id,
                    'manufacturer_id' => $mfgModels['Novartis Healthcare']->id,
                    'dosage_form_id' => $formModels['Tablet']->id,
                    'base_unit_id' => $unitModels['Tablet']->id,
                    'name' => 'Panadol 500mg Fast Relief',
                    'slug' => 'panadol-500mg-fast-relief',
                    'barcode' => '890203040501',
                    'strength' => '500mg',
                    'shelf_location' => 'Rack B-04',
                    'reorder_level' => 100,
                    'min_stock' => 50,
                    'purchase_price' => 0.10,
                    'selling_price' => 0.25,
                    'mrp' => 0.30,
                    'tax_rate' => 0.00,
                    'is_prescription_required' => false,
                    'status' => 'active',
                ]
            );

            MedicineUnitConversion::firstOrCreate(
                ['medicine_id' => $medPara->id, 'unit_id' => $unitModels['Strip']->id],
                [
                    'conversion_factor' => 10.0000,
                    'is_purchase_unit' => false,
                    'is_sale_unit' => true,
                    'selling_price' => 2.40,
                ]
            );

            MedicineBatch::firstOrCreate(
                ['medicine_id' => $medPara->id, 'batch_number' => 'PAN-9921-A'],
                [
                    'supplier_id' => $sup2->id,
                    'manufacturing_date' => now()->subMonths(2),
                    'expiry_date' => now()->addMonths(24),
                    'purchase_cost' => 0.10,
                    'selling_price' => 0.25,
                    'mrp' => 0.30,
                    'received_quantity' => 3000,
                    'available_quantity' => 2450,
                    'status' => BatchStatus::ACTIVE,
                ]
            );

            // Sample Customer
            Customer::firstOrCreate(
                ['customer_code' => 'CUST-0001'],
                [
                    'name' => 'Eleanor Vance (Chronic Care Patient)',
                    'phone' => '+1 (555) 017-3388',
                    'email' => 'eleanor.vance@example.test',
                    'address' => '12 Maple Avenue, Springfield',
                    'opening_balance' => 0.00,
                    'credit_limit' => 200.00,
                    'loyalty_points' => 140,
                    'is_loyalty_eligible' => true,
                    'status' => 'active',
                ]
            );
        }

        // 17. Cash Register
        CashRegister::firstOrCreate(
            ['register_code' => 'POS-REG-01'],
            [
                'name' => 'Dispensary Counter Terminal 01',
                'is_active' => true,
            ]
        );

        // 18. Invoice Settings
        InvoiceSetting::firstOrCreate(
            ['id' => 1],
            [
                'invoice_prefix' => 'INV-',
                'purchase_prefix' => 'PO-',
                'return_prefix' => 'RET-',
                'paper_size' => 'thermal_80mm',
                'header_text' => 'Smart Pharmacy & Dispensary Central - License #RX-LIC-2026-9921A',
                'footer_text' => 'Goods once sold can be returned within 3 days with prescription & original receipt.',
                'show_logo' => true,
                'show_tax_number' => true,
                'show_barcode' => true,
                'show_qr_code' => true,
            ]
        );

        // 19. Chart of Accounts Foundation
        $mainCash = Account::firstOrCreate(
            ['name' => 'Main Cash Drawer'],
            [
                'account_number' => 'ACC-CASH-001',
                'type' => AccountType::CASH,
                'opening_balance' => 10000.00,
                'current_balance' => 10000.00,
                'is_active' => true,
                'description' => 'Primary cash drawer at main dispensary counter.',
            ]
        );

        $bankAccount = Account::firstOrCreate(
            ['name' => 'Commercial Operating Bank'],
            [
                'account_number' => 'ACC-BANK-9901',
                'bank_name' => 'First Health Commercial Bank',
                'branch' => 'Medical Center Branch',
                'type' => AccountType::BANK,
                'opening_balance' => 50000.00,
                'current_balance' => 50000.00,
                'is_active' => true,
                'description' => 'Main operating checking account for supplier wire transfers.',
            ]
        );

        $mobileBanking = Account::firstOrCreate(
            ['name' => 'bKash Merchant Account'],
            [
                'account_number' => '01700000000',
                'type' => AccountType::MOBILE_BANKING,
                'opening_balance' => 15000.00,
                'current_balance' => 15000.00,
                'is_active' => true,
                'description' => 'Direct digital wallet settlement account.',
            ]
        );

        // 20. Payment Methods Foundation
        PaymentMethod::firstOrCreate(
            ['code' => 'cash'],
            [
                'name' => 'Cash',
                'slug' => 'cash',
                'type' => 'cash',
                'account_id' => $mainCash->id,
                'is_active' => true,
                'instructions' => 'Physical currency transaction',
            ]
        );

        PaymentMethod::firstOrCreate(
            ['code' => 'bank_transfer'],
            [
                'name' => 'Bank Transfer',
                'slug' => 'bank-transfer',
                'type' => 'bank',
                'account_id' => $bankAccount->id,
                'is_active' => true,
                'instructions' => 'Direct ACH / EFT / Wire bank transfer',
            ]
        );

        PaymentMethod::firstOrCreate(
            ['code' => 'bkash'],
            [
                'name' => 'bKash',
                'slug' => 'bkash',
                'type' => 'mobile_banking',
                'account_id' => $mobileBanking->id,
                'is_active' => true,
                'instructions' => 'bKash digital merchant payment',
            ]
        );

        PaymentMethod::firstOrCreate(
            ['code' => 'nagad'],
            [
                'name' => 'Nagad',
                'slug' => 'nagad',
                'type' => 'mobile_banking',
                'account_id' => $mobileBanking->id,
                'is_active' => true,
                'instructions' => 'Nagad digital wallet transfer',
            ]
        );

        // 21. System Settings
        $settings = [
            ['group' => 'general', 'key' => 'app_name', 'value' => 'Smart Pharmacy Management System', 'type' => 'string'],
            ['group' => 'general', 'key' => 'company_currency', 'value' => 'USD', 'type' => 'string'],
            ['group' => 'expiry', 'key' => 'near_expiry_alert_days', 'value' => '90', 'type' => 'integer'],
            ['group' => 'inventory', 'key' => 'low_stock_global_threshold', 'value' => '15', 'type' => 'integer'],
            ['group' => 'pos', 'key' => 'enable_fefo_auto_suggest', 'value' => '1', 'type' => 'boolean'],
            ['group' => 'pos', 'key' => 'allow_negative_inventory_sale', 'value' => '0', 'type' => 'boolean'],
            ['group' => 'pos', 'key' => 'default_customer_code', 'value' => 'WALK-IN', 'type' => 'string'],
        ];
        foreach ($settings as $setting) {
            Setting::firstOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
