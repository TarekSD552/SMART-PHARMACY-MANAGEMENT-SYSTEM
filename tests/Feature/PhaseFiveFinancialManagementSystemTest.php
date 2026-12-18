<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\CashRegister;
use App\Models\CashShift;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FundTransfer;
use App\Models\IncomeCategory;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\OtherIncome;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\Unit;
use App\Models\User;
use App\Services\AccountService;
use App\Services\CashShiftService;
use App\Services\CustomerLedgerService;
use App\Services\ExpenseService;
use App\Services\IncomeService;
use App\Services\PosSaleService;
use App\Services\ProfitLossService;
use App\Services\SalesReturnService;
use App\Services\SupplierPaymentService;
use Carbon\Carbon;
use Database\Seeders\PharmacyMasterSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFiveFinancialManagementSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $cashierUser;
    protected User $restrictedUser;
    protected Account $cashAccount;
    protected Account $bankAccount;
    protected Account $bkashAccount;
    protected PaymentMethod $cashMethod;
    protected PaymentMethod $bkashMethod;
    protected PaymentMethod $cardMethod;
    protected CashRegister $register;
    protected ExpenseCategory $rentCategory;
    protected IncomeCategory $consultingCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        // Retrieve seeded users
        $this->adminUser = User::where('email', 'superadmin@pharmacy.test')->firstOrFail();
        $this->cashierUser = User::where('email', 'cashier@pharmacy.test')->first() ?? $this->adminUser;

        // Create or retrieve restricted staff user without profit.view
        $this->restrictedUser = User::where('email', 'pharmacist@pharmacy.test')->firstOrFail();

        // Create Verified Accounts
        $this->cashAccount = Account::create([
            'name' => 'Main Cash Drawer',
            'type' => AccountType::CASH,
            'opening_balance' => 10000.00,
            'current_balance' => 10000.00,
            'is_active' => true,
            'is_default' => true,
            'allow_negative' => false,
        ]);

        AccountTransaction::create([
            'account_id' => $this->cashAccount->id,
            'transaction_type' => TransactionType::CREDIT,
            'amount' => 10000.00,
            'balance_after' => 10000.00,
            'reference_type' => Account::class,
            'reference_id' => $this->cashAccount->id,
            'description' => 'Opening balance initialization',
            'transaction_date' => now(),
            'created_by' => $this->adminUser->id,
        ]);

        $this->bankAccount = Account::create([
            'name' => 'City Bank Corporate A/C',
            'type' => AccountType::BANK,
            'account_number' => '1102938475',
            'bank_name' => 'City Bank',
            'opening_balance' => 50000.00,
            'current_balance' => 50000.00,
            'is_active' => true,
            'is_default' => true,
            'allow_negative' => true,
        ]);

        AccountTransaction::create([
            'account_id' => $this->bankAccount->id,
            'transaction_type' => TransactionType::CREDIT,
            'amount' => 50000.00,
            'balance_after' => 50000.00,
            'reference_type' => Account::class,
            'reference_id' => $this->bankAccount->id,
            'description' => 'Opening balance initialization',
            'transaction_date' => now(),
            'created_by' => $this->adminUser->id,
        ]);

        $this->bkashAccount = Account::create([
            'name' => 'bKash Merchant Wallet',
            'type' => AccountType::MOBILE_BANKING,
            'account_number' => '01711000000',
            'bank_name' => 'bKash Limited',
            'opening_balance' => 5000.00,
            'current_balance' => 5000.00,
            'is_active' => true,
            'is_default' => true,
            'allow_negative' => false,
        ]);

        // Map Payment Methods to Accounts
        $this->cashMethod = PaymentMethod::firstOrCreate(
            ['slug' => 'cash'],
            ['name' => 'Cash', 'code' => 'CASH', 'type' => 'cash', 'account_id' => $this->cashAccount->id, 'is_active' => true]
        );
        $this->cashMethod->update(['account_id' => $this->cashAccount->id]);

        $this->bkashMethod = PaymentMethod::firstOrCreate(
            ['slug' => 'bkash'],
            ['name' => 'bKash', 'code' => 'BKASH', 'type' => 'mobile_banking', 'account_id' => $this->bkashAccount->id, 'is_active' => true]
        );
        $this->bkashMethod->update(['account_id' => $this->bkashAccount->id]);

        $this->cardMethod = PaymentMethod::firstOrCreate(
            ['slug' => 'card'],
            ['name' => 'Card', 'code' => 'CARD', 'type' => 'card', 'account_id' => $this->bankAccount->id, 'is_active' => true]
        );
        $this->cardMethod->update(['account_id' => $this->bankAccount->id]);

        // Register Terminal
        $this->register = CashRegister::create([
            'name' => 'Dispensary Counter 01',
            'register_code' => 'REG-01',
            'is_active' => true,
        ]);

        // Expense & Income Categories
        $this->rentCategory = ExpenseCategory::firstOrCreate(
            ['code' => 'RENT'],
            ['name' => 'Pharmacy Rent', 'is_active' => true]
        );

        $this->consultingCategory = IncomeCategory::firstOrCreate(
            ['code' => 'CONSULT'],
            ['name' => 'Doctor Consultation', 'is_active' => true]
        );
    }

    /**
     * Requirement 92: TEST — ACCOUNT OPENING BALANCE
     */
    public function test_account_creation_creates_traceable_opening_balance_transaction(): void
    {
        $service = app(AccountService::class);

        $account = $service->createAccount([
            'name' => 'Nagad Merchant Wallet',
            'type' => 'mobile_banking',
            'opening_balance' => 12500.00,
            'is_active' => true,
        ], $this->adminUser->id);

        $this->assertEquals(12500.00, (float) $account->current_balance);

        $tx = AccountTransaction::where('account_id', $account->id)
            ->where('transaction_type', TransactionType::CREDIT)
            ->first();

        $this->assertNotNull($tx);
        $this->assertEquals(12500.00, (float) $tx->amount);
        $this->assertEquals(12500.00, (float) $tx->balance_after);
        $this->assertEquals(Account::class, $tx->reference_type);
        $this->assertEquals($account->id, $tx->reference_id);
    }

    /**
     * Requirement 93 & 94: TEST — EXPENSE & UNPAID EXPENSE
     */
    public function test_unpaid_draft_expense_does_not_deduct_balance_and_paid_expense_deducts_balance(): void
    {
        $service = app(ExpenseService::class);

        $initialBalance = (float) $this->cashAccount->current_balance; // 10000.00

        // 1. Unpaid draft/pending expense (Req 94)
        $expense = $service->createExpense([
            'expense_category_id' => $this->rentCategory->id,
            'amount' => 2000.00,
            'account_id' => $this->cashAccount->id,
            'status' => 'pending_approval',
            'description' => 'Monthly Dispensary Shop Rent',
        ], $this->adminUser->id);

        $this->cashAccount->refresh();
        $this->assertEquals($initialBalance, (float) $this->cashAccount->current_balance, 'Unpaid expense must not deduct account balance');
        $this->assertTrue($expense->isPendingApproval());

        // 2. Approve expense
        $service->approveExpense($expense, $this->adminUser->id);
        $expense->refresh();
        $this->assertTrue($expense->isApproved());
        $this->cashAccount->refresh();
        $this->assertEquals($initialBalance, (float) $this->cashAccount->current_balance, 'Approved but unpaid expense must not deduct account balance');

        // 3. Disburse/Pay expense (Req 93)
        $expense = $service->payExpense($expense, ['account_id' => $this->cashAccount->id], $this->adminUser->id);
        $expense->refresh();

        $this->cashAccount->refresh();
        $this->assertEquals(8000.00, (float) $this->cashAccount->current_balance);
        $this->assertTrue($expense->isPaid());

        // Verify account outflow transaction
        $tx = AccountTransaction::where('account_id', $this->cashAccount->id)
            ->where('reference_type', Expense::class)
            ->where('reference_id', $expense->id)
            ->first();

        $this->assertNotNull($tx);
        $this->assertEquals(TransactionType::DEBIT, $tx->transaction_type);
        $this->assertEquals(2000.00, (float) $tx->amount);
        $this->assertEquals(8000.00, (float) $tx->balance_after);
    }

    /**
     * Requirement 95 & 96: TEST — FUND TRANSFER & ATOMICITY ROLLBACK
     */
    public function test_fund_transfer_moves_money_atomically_between_accounts_and_rollbacks_on_failure(): void
    {
        $service = app(AccountService::class);

        // Initial Cash = 10,000, Bank = 50,000
        $transfer = $service->transferFunds([
            'from_account_id' => $this->cashAccount->id,
            'to_account_id' => $this->bankAccount->id,
            'amount' => 3000.00,
            'transfer_fee' => 20.00,
            'reference_no' => 'SLIP-9901',
        ], $this->adminUser->id);

        $this->cashAccount->refresh();
        $this->bankAccount->refresh();

        // Cash was deducted by 3,000 + 20 fee = 6,980
        $this->assertEquals(6980.00, (float) $this->cashAccount->current_balance);
        // Bank received exactly 3,000 = 53,000
        $this->assertEquals(53000.00, (float) $this->bankAccount->current_balance);

        $this->assertInstanceOf(FundTransfer::class, $transfer);
        $this->assertEquals(3000.00, (float) $transfer->amount);
        $this->assertEquals(20.00, (float) $transfer->transfer_fee);

        // Test Rollback / Failure: Transferring from an inactive account or same account must fail atomically
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->transferFunds([
            'from_account_id' => $this->cashAccount->id,
            'to_account_id' => $this->cashAccount->id, // Same account
            'amount' => 1000.00,
        ], $this->adminUser->id);
    }

    /**
     * Requirement 97 & 102: TEST — CUSTOMER RECEIVABLE & REVENUE VS COLLECTION
     */
    public function test_customer_receivable_and_due_collection_with_account_inflow(): void
    {
        $customer = Customer::create([
            'name' => 'Tanvir Ahmed',
            'phone' => '01799887766',
            'customer_code' => 'CUST-0099',
            'opening_balance' => 0.00,
            'status' => 'active',
        ]);

        $sale = Sale::create([
            'invoice_number' => 'INV-TEST-001',
            'customer_id' => $customer->id,
            'cashier_id' => $this->adminUser->id,
            'sale_date' => now(),
            'subtotal' => 1000.00,
            'discount_amount' => 0.00,
            'tax_amount' => 0.00,
            'grand_total' => 1000.00,
            'paid_amount' => 600.00,
            'due_amount' => 400.00,
            'payment_status' => \App\Enums\PaymentStatus::PARTIALLY_PAID,
            'status' => \App\Enums\SaleStatus::COMPLETED,
        ]);

        // Customer receivable is exactly 400 (Req 97 & 102)
        $this->assertEquals(400.00, (float) $customer->outstanding_due);

        // Collect 250 from customer
        $ledgerService = app(CustomerLedgerService::class);
        $cashInitial = (float) $this->cashAccount->current_balance;

        $payment = $ledgerService->recordPayment([
            'customer_id' => $customer->id,
            'amount' => 250.00,
            'payment_method_id' => $this->cashMethod->id,
            'sale_id' => $sale->id,
            'notes' => 'Partial installment',
        ], $this->adminUser->id);

        $customer->refresh();
        $this->cashAccount->refresh();

        $this->assertEquals(150.00, (float) $customer->outstanding_due);
        $this->assertEquals(round($cashInitial + 250.00, 2), (float) $this->cashAccount->current_balance);

        $tx = AccountTransaction::where('reference_type', CustomerPayment::class)
            ->where('reference_id', $payment->id)
            ->first();

        $this->assertNotNull($tx);
        $this->assertEquals(TransactionType::CREDIT, $tx->transaction_type);
        $this->assertEquals(250.00, (float) $tx->amount);
    }

    /**
     * Requirement 98 & 103: TEST — SUPPLIER PAYABLE & PURCHASE VALUE VS PAYMENT
     */
    public function test_supplier_payable_and_supplier_payment_with_account_outflow(): void
    {
        $supplier = Supplier::create([
            'company_name' => 'Square Pharmaceuticals Ltd',
            'supplier_code' => 'SUPP-SQ-01',
            'phone' => '01712345678',
            'opening_balance' => 0.00,
            'status' => 'active',
        ]);

        $purchase = Purchase::create([
            'purchase_number' => 'PUR-TEST-001',
            'supplier_id' => $supplier->id,
            'subtotal' => 10000.00,
            'discount_amount' => 0.00,
            'tax_amount' => 0.00,
            'grand_total' => 10000.00,
            'paid_amount' => 4000.00,
            'due_amount' => 6000.00,
            'purchase_date' => now()->toDateString(),
            'status' => 'received',
            'payment_status' => \App\Enums\PaymentStatus::PARTIALLY_PAID,
            'created_by' => $this->adminUser->id,
        ]);

        SupplierPayment::create([
            'payment_number' => 'SPAY-INIT-01',
            'supplier_id' => $supplier->id,
            'purchase_id' => $purchase->id,
            'payment_method_id' => $this->cardMethod->id,
            'account_id' => $this->bankAccount->id,
            'amount' => 4000.00,
            'payment_date' => now(),
            'paid_by' => $this->adminUser->id,
        ]);

        // Supplier payable is 6000 (Req 98 & 103)
        $this->assertEquals(6000.00, (float) $supplier->outstanding_due);

        // Pay supplier 2000 from Bank Account
        $paymentService = app(SupplierPaymentService::class);
        $bankInitial = (float) $this->bankAccount->current_balance;

        $payment = $paymentService->recordPayment([
            'supplier_id' => $supplier->id,
            'amount' => 2000.00,
            'payment_method_id' => $this->cardMethod->id,
            'account_id' => $this->bankAccount->id,
            'purchase_id' => $purchase->id,
        ], $this->adminUser->id);

        $supplier->refresh();
        $this->bankAccount->refresh();

        $this->assertEquals(4000.00, (float) $supplier->outstanding_due);
        $this->assertEquals(round($bankInitial - 2000.00, 2), (float) $this->bankAccount->current_balance);

        $tx = AccountTransaction::where('reference_type', SupplierPayment::class)
            ->where('reference_id', $payment->id)
            ->first();

        $this->assertNotNull($tx);
        $this->assertEquals(TransactionType::DEBIT, $tx->transaction_type);
        $this->assertEquals(2000.00, (float) $tx->amount);
    }

    /**
     * Requirement 99, 100 & 101: TEST — CASH SHIFT, EXPECTED CASH, VARIANCE & DOUBLE CLOSE PROTECTION
     */
    public function test_cashier_shift_lifecycle_expected_cash_calculation_and_variance(): void
    {
        $shiftService = app(CashShiftService::class);

        // 1. Open Shift with 1000 opening cash (Req 99)
        $shift = $shiftService->openShift([
            'cash_register_id' => $this->register->id,
            'user_id' => $this->cashierUser->id,
            'opening_balance' => 1000.00,
        ], $this->cashierUser->id);

        $this->assertTrue($shift->isOpen());
        $this->assertEquals(1000.00, (float) $shift->opening_balance);

        // 2. Simulate cash transactions in shift:
        // Cash Sale = 5000
        $sale = Sale::create([
            'invoice_number' => 'INV-SHIFT-01',
            'cashier_id' => $this->cashierUser->id,
            'sale_date' => now(),
            'subtotal' => 5000.00,
            'grand_total' => 5000.00,
            'paid_amount' => 5000.00,
            'due_amount' => 0.00,
            'status' => \App\Enums\SaleStatus::COMPLETED,
            'cash_shift_id' => $shift->id,
        ]);
        \App\Models\SalePayment::create([
            'sale_id' => $sale->id,
            'payment_method_id' => $this->cashMethod->id,
            'account_id' => $this->cashAccount->id,
            'amount' => 5000.00,
            'received_by' => $this->cashierUser->id,
            'payment_date' => now(),
        ]);

        // Customer Cash Collection = 1000
        $customer = Customer::create(['name' => 'Walkin Due', 'phone' => '01811223344', 'status' => 'active', 'customer_code' => 'C-W']);
        CustomerPayment::create([
            'payment_number' => 'PAY-SHIFT-01',
            'customer_id' => $customer->id,
            'payment_method_id' => $this->cashMethod->id,
            'account_id' => $this->cashAccount->id,
            'amount' => 1000.00,
            'payment_date' => now(),
            'collected_by' => $this->cashierUser->id,
            'cash_shift_id' => $shift->id,
        ]);

        // Cash Expense = 500
        Expense::create([
            'expense_number' => 'EXP-SHIFT-01',
            'expense_category_id' => $this->rentCategory->id,
            'account_id' => $this->cashAccount->id,
            'payment_method_id' => $this->cashMethod->id,
            'amount' => 500.00,
            'expense_date' => now()->toDateString(),
            'status' => 'paid',
            'paid_at' => now(),
            'created_by' => $this->cashierUser->id,
            'cash_shift_id' => $shift->id,
        ]);

        // Expected Cash = 1000 + 5000 + 1000 - 500 = 6500 (Req 99)
        $financials = $shiftService->calculateShiftFinancials($shift);
        $this->assertEquals(6500.00, $financials['expected_cash']);

        // 3. Close shift with actual 6400 -> Shortage = -100 (Req 100)
        $closedShift = $shiftService->closeShift($shift, [
            'actual_closing_balance' => 6400.00,
            'notes' => 'Small coin deficit',
        ], $this->cashierUser->id);

        $this->assertTrue($closedShift->isClosed());
        $this->assertEquals(6500.00, (float) $closedShift->expected_closing_balance);
        $this->assertEquals(6400.00, (float) $closedShift->actual_closing_balance);
        $this->assertEquals(-100.00, (float) $closedShift->difference);

        // 4. Double close attempt must be blocked (Req 101)
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $shiftService->closeShift($closedShift, [
            'actual_closing_balance' => 6400.00,
        ], $this->cashierUser->id);
    }

    /**
     * Requirement 104, 105 & 106: TEST — COGS, RETURN COGS REVERSAL & P&L
     */
    public function test_profit_and_loss_accurate_historical_cogs_and_sales_return_reversal(): void
    {
        $pnlService = app(ProfitLossService::class);
        $today = Carbon::today();

        $medCat = MedicineCategory::first();
        $unit = Unit::first();

        $medicine = Medicine::create([
            'name' => 'Napa 500mg',
            'slug' => 'napa-500mg-test',
            'generic_name' => 'Paracetamol',
            'sku' => 'NAPA-500',
            'category_id' => $medCat->id,
            'base_unit_id' => $unit->id,
            'selling_price' => 10.00,
            'purchase_price' => 5.00,
            'status' => 'active',
        ]);

        $batch = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'B-HIST-01',
            'purchase_cost' => 5.00, // Historical cost: 5.00 each
            'selling_price' => 10.00,
            'received_quantity' => 100,
            'available_quantity' => 100,
            'expiry_date' => now()->addYear(),
            'status' => 'active',
        ]);

        // Sell 10 units at unit price 10.00, unit cost 5.00 (Historical batch cost)
        $sale = Sale::create([
            'invoice_number' => 'INV-COGS-01',
            'cashier_id' => $this->adminUser->id,
            'sale_date' => now(),
            'subtotal' => 100.00,
            'grand_total' => 100.00,
            'paid_amount' => 100.00,
            'due_amount' => 0.00,
            'status' => \App\Enums\SaleStatus::COMPLETED,
        ]);

        $saleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'unit_id' => $unit->id,
            'quantity' => 10.00,
            'base_quantity' => 10.00,
            'unit_price' => 10.00,
            'unit_cost' => 5.00, // Historical unit cost
            'subtotal' => 100.00,
            'profit_margin' => 50.00,
        ]);

        // Current medicine purchase price rises to 8.00 (Must NOT affect historical COGS!)
        $medicine->update(['purchase_price' => 8.00]);

        // Test COGS = 10 * 5 = 50 (Req 104)
        $pnl = $pnlService->calculateProfitAndLoss($today, $today);
        $this->assertEquals(100.00, $pnl['net_sales']);
        $this->assertEquals(50.00, $pnl['cogs']);
        $this->assertEquals(50.00, $pnl['gross_profit']);

        // Test Return: Return 2 units (Req 105)
        $salesReturn = \App\Models\SalesReturn::create([
            'return_number' => 'RET-COGS-01',
            'sale_id' => $sale->id,
            'return_date' => now(),
            'subtotal' => 20.00,
            'total_refund_amount' => 20.00,
            'refunded_amount' => 20.00,
            'due_adjusted' => 0.00,
            'reason' => 'Customer excess return',
            'status' => 'completed',
            'created_by' => $this->adminUser->id,
        ]);

        \App\Models\SalesReturnItem::create([
            'sales_return_id' => $salesReturn->id,
            'sale_item_id' => $saleItem->id,
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'unit_id' => $unit->id,
            'return_quantity' => 2.00,
            'base_quantity' => 2.00,
            'unit_price' => 10.00,
            'subtotal' => 20.00,
        ]);

        // Expected Net Sales = 100 - 20 = 80
        // Expected Net COGS = 50 - (2 * 5) = 40 (Req 105)
        // Gross Profit = 80 - 40 = 40
        $pnlAfterReturn = $pnlService->calculateProfitAndLoss($today, $today);
        $this->assertEquals(80.00, $pnlAfterReturn['net_sales']);
        $this->assertEquals(40.00, $pnlAfterReturn['cogs']);
        $this->assertEquals(40.00, $pnlAfterReturn['gross_profit']);

        // Add Other Income = 500, Operating Expense = 20 (Req 106)
        OtherIncome::create([
            'income_number' => 'INC-TEST-01',
            'income_category_id' => $this->consultingCategory->id,
            'account_id' => $this->cashAccount->id,
            'amount' => 500.00,
            'income_date' => $today->toDateString(),
            'source' => 'Clinic Consultation',
            'created_by' => $this->adminUser->id,
        ]);

        Expense::create([
            'expense_number' => 'EXP-TEST-01',
            'expense_category_id' => $this->rentCategory->id,
            'account_id' => $this->cashAccount->id,
            'amount' => 20.00,
            'expense_date' => $today->toDateString(),
            'status' => 'paid',
            'paid_at' => now(),
            'created_by' => $this->adminUser->id,
        ]);

        // Net Operating Profit = 40 + 500 - 20 = 520
        $finalPnl = $pnlService->calculateProfitAndLoss($today, $today);
        $this->assertEquals(500.00, $finalPnl['other_income']);
        $this->assertEquals(20.00, $finalPnl['operating_expenses']);
        $this->assertEquals(520.00, $finalPnl['net_profit']);
    }

    /**
     * Requirement 107: TEST — ACCOUNT BALANCE CONSISTENCY
     */
    public function test_account_balance_reconciliation_formula(): void
    {
        $accountService = app(AccountService::class);

        // Verification on cashAccount (Opening 10,000)
        $verification = $accountService->verifyAccountBalance($this->cashAccount);
        $this->assertTrue($verification['is_consistent']);
        $this->assertEquals(0.00, $verification['variance']);
    }

    /**
     * Requirement 110: TEST — NEGATIVE BALANCE PROTECTION
     */
    public function test_negative_balance_is_prohibited_when_not_allowed(): void
    {
        $accountService = app(AccountService::class);

        // cashAccount has 10,000 balance and allow_negative = false
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $accountService->recordCashOut($this->cashAccount, [
            'amount' => 15000.00, // Exceeds balance
            'reason' => 'Emergency Cash Withdrawal',
        ], $this->adminUser->id);
    }

    /**
     * Requirement 112: TEST — PROFIT PRIVACY RBAC (profit.view)
     */
    public function test_profit_routes_and_data_are_denied_without_profit_view_permission(): void
    {
        // 1. Restricted user without profit.view cannot access /finance/pnl
        $response = $this->actingAs($this->restrictedUser)->get(route('finance.pnl'));
        $response->assertStatus(403);

        // 2. Admin with profit.view can access /finance/pnl
        $adminResponse = $this->actingAs($this->adminUser)->get(route('finance.pnl'));
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('Profit &amp; Loss Foundation', false);
    }
}
