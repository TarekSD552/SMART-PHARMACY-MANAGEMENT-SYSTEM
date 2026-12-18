<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\MasterData\DepartmentController;
use App\Http\Controllers\MasterData\DesignationController;
use App\Http\Controllers\MasterData\DosageFormController;
use App\Http\Controllers\MasterData\GenericNameController;
use App\Http\Controllers\MasterData\ManufacturerController;
use App\Http\Controllers\MasterData\MedicineCategoryController;
use App\Http\Controllers\MasterData\UnitController;
use App\Http\Controllers\MedicineBatchController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\MedicineUnitConversionController;
use App\Http\Controllers\ModulePlaceholderController;
use App\Http\Controllers\CustomerPaymentController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ApprovalCenterController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\ReturnsCenterController;
use App\Http\Controllers\SalesReturnController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockCountController;
use App\Http\Controllers\MedicineRecallController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\FinancialDashboardController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\FundTransferController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CashShiftController;
use App\Http\Controllers\ReceivableController;
use App\Http\Controllers\PayableController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\LoyaltyController;
use App\Http\Controllers\NotificationCenterController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\ImportExportController;
use App\Http\Controllers\InvoiceManagementController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\SecurityCenterController;
use App\Http\Controllers\SettingsHubController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\MedicineLookupController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Smart Pharmacy Management System
|--------------------------------------------------------------------------
*/

// Root redirect
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Public Health Check Endpoint (Safe, lightweight ping for load balancers / monitoring)
Route::get('/health', function () {
    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();
        $dbOk = true;
    } catch (\Throwable $e) {
        $dbOk = false;
    }

    if ($dbOk) {
        return response()->json([
            'status' => 'OK',
            'timestamp' => now()->toIso8601String(),
        ], 200);
    }

    return response()->json([
        'status' => 'DEGRADED',
        'timestamp' => now()->toIso8601String(),
    ], 503);
})->name('health.check');

// Public Invoice Verification (Safe, Read-Only, No Auth Required)
Route::get('/verify/invoice/{token}', [InvoiceManagementController::class, 'verify'])->name('invoices.verify');

// Authentication Routes (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');
});

// Protected Authenticated Routes (Requires active account)
Route::middleware(['auth', 'active'])->group(function () {
    // Logout
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile & Password Management
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // ==========================================
    // PHASE 3 REAL MODULES: MASTER DATA & ADMIN
    // ==========================================

    // Master Data Hub & Catalogs
    Route::prefix('master-data')->name('master-data.')->group(function () {
        Route::get('/', [MasterDataController::class, 'index'])->name('index');
        Route::resource('categories', MedicineCategoryController::class)->except(['create', 'show', 'edit']);
        Route::resource('generics', GenericNameController::class)->except(['create', 'show', 'edit']);
        Route::resource('manufacturers', ManufacturerController::class)->except(['create', 'show', 'edit']);
        Route::resource('dosage-forms', DosageFormController::class)->except(['create', 'show', 'edit']);
        Route::resource('units', UnitController::class)->except(['create', 'show', 'edit']);
        Route::resource('departments', DepartmentController::class)->except(['create', 'show', 'edit']);
        Route::resource('designations', DesignationController::class)->except(['create', 'show', 'edit']);
    });

    // Medicines Management
    Route::resource('medicines', MedicineController::class);
    Route::post('medicines/{medicine}/conversions', [MedicineUnitConversionController::class, 'store'])->name('medicines.conversions.store');
    Route::delete('medicines/{medicine}/conversions/{conversion}', [MedicineUnitConversionController::class, 'destroy'])->name('medicines.conversions.destroy');
    Route::post('medicines/{medicine}/batches', [MedicineBatchController::class, 'store'])->name('medicines.batches.store');

    // Stock Movement / Stock Ledger (Read-Only)
    Route::get('inventory/stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');

    // Suppliers Management
    Route::resource('suppliers', SupplierController::class);

    // Customers Management
    Route::resource('customers', CustomerController::class);

    // Staff Management
    Route::middleware('permission:staff.view')->group(function () {
        Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('staff/{staff}', [StaffController::class, 'show'])->name('staff.show');
    });
    Route::middleware('permission:staff.create')->group(function () {
        Route::get('staff-create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
    });
    Route::middleware('permission:staff.edit')->group(function () {
        Route::get('staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
        Route::put('staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
        Route::post('staff/{staff}/reset-password', [StaffController::class, 'resetPassword'])->name('staff.reset-password');
    });
    Route::middleware('permission:staff.delete')->delete('staff/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');

    // Roles & Permissions
    Route::middleware('permission:roles.view')->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    });
    Route::middleware('permission:roles.create')->group(function () {
        Route::get('roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
    });
    Route::middleware('permission:roles.edit')->group(function () {
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    });
    Route::middleware('permission:roles.delete')->delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

    // ==========================================
    // PHASE 4A REAL MODULES: PURCHASES & PAYABLES
    // ==========================================

    // Purchases Management
    Route::middleware('permission:purchases.view')->group(function () {
        Route::get('purchases', [\App\Http\Controllers\PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('purchases/{purchase}', [\App\Http\Controllers\PurchaseController::class, 'show'])->name('purchases.show');
        Route::get('purchases/{purchase}/print', [\App\Http\Controllers\PurchaseController::class, 'print'])->name('purchases.print');
        Route::get('api/medicines/search', [\App\Http\Controllers\PurchaseController::class, 'apiSearchMedicines'])->name('api.medicines.search');
        Route::get('api/medicines/conversion', [\App\Http\Controllers\PurchaseController::class, 'apiGetConversion'])->name('api.medicines.conversion');
    });

    Route::middleware('permission:purchases.create')->group(function () {
        Route::get('purchases-create', [\App\Http\Controllers\PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('purchases', [\App\Http\Controllers\PurchaseController::class, 'store'])->name('purchases.store');
    });

    Route::middleware('permission:purchases.edit')->group(function () {
        Route::get('purchases/{purchase}/edit', [\App\Http\Controllers\PurchaseController::class, 'edit'])->name('purchases.edit');
        Route::put('purchases/{purchase}', [\App\Http\Controllers\PurchaseController::class, 'update'])->name('purchases.update');
    });

    Route::middleware('permission:purchases.receive')->group(function () {
        Route::post('purchases/{purchase}/receive', [\App\Http\Controllers\PurchaseController::class, 'receive'])->name('purchases.receive');
    });

    Route::middleware('permission:purchases.delete')->group(function () {
        Route::delete('purchases/{purchase}', [\App\Http\Controllers\PurchaseController::class, 'destroy'])->name('purchases.destroy');
    });

    // Supplier Payments & Settlements
    Route::middleware('permission:suppliers.payment')->group(function () {
        Route::get('supplier-payments/create', [\App\Http\Controllers\SupplierPaymentController::class, 'create'])->name('supplier-payments.create');
        Route::post('supplier-payments', [\App\Http\Controllers\SupplierPaymentController::class, 'store'])->name('supplier-payments.store');
    });

    // ==========================================
    // PHASE 4B REAL MODULES: POS, SALES & CUSTOMER PAYMENTS
    // ==========================================

    // POS Terminal Routes
    Route::middleware('permission:pos.view')->group(function () {
        Route::get('pos', [PosController::class, 'index'])->name('pos');
        Route::get('pos-terminal', [PosController::class, 'index'])->name('pos.index');
        Route::get('pos/medicines/search', [PosController::class, 'searchMedicines'])->name('pos.medicines.search');
        Route::get('pos/customers/search', [PosController::class, 'searchCustomers'])->name('pos.customers.search');
        Route::post('pos/calculate', [PosController::class, 'calculate'])->name('pos.calculate');
        Route::get('pos/held-sales', [PosController::class, 'heldSales'])->name('pos.held-sales');
    });

    Route::middleware('permission:pos.create')->group(function () {
        Route::post('pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');
        Route::post('pos/customers/quick-add', [PosController::class, 'quickAddCustomer'])->name('pos.customers.quick-add');
        Route::post('pos/held-sales/{sale}/resume', [PosController::class, 'resume'])->name('pos.held-sales.resume');
    });

    Route::middleware('permission:sales.hold')->group(function () {
        Route::post('pos/hold', [PosController::class, 'hold'])->name('pos.hold');
    });

    Route::middleware('permission:sales.cancel-held')->group(function () {
        Route::delete('pos/held-sales/{sale}/cancel', [PosController::class, 'cancelHeld'])->name('pos.held-sales.cancel');
    });

    // Sales Ledger & Invoices
    Route::middleware('permission:sales.view')->group(function () {
        Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
        Route::get('sales/{sale}/invoice/thermal', [SaleController::class, 'invoiceThermal'])->name('sales.invoice.thermal');
        Route::get('sales/{sale}/invoice/a4', [SaleController::class, 'invoiceA4'])->name('sales.invoice.a4');
        Route::get('sales/{sale}/reprint', [SaleController::class, 'show'])->name('sales.reprint');
    });

    // Customer Due Payments & Chronological Ledger
    Route::middleware('permission:customer.payment')->group(function () {
        Route::get('customer-payments', [CustomerPaymentController::class, 'index'])->name('customer-payments.index');
        Route::get('customer-payments/create', [CustomerPaymentController::class, 'create'])->name('customer-payments.create');
        Route::post('customer-payments', [CustomerPaymentController::class, 'store'])->name('customer-payments.store');
    });

    Route::middleware('permission:customer.ledger')->group(function () {
        Route::get('customers/{customer}/ledger', [CustomerPaymentController::class, 'showLedger'])->name('customers.ledger');
    });

    // ==========================================
    // PHASE 4C REAL MODULES: RETURNS & REFUNDS
    // ==========================================

    // Returns & Refunds Hub
    Route::get('returns', [ReturnsCenterController::class, 'index'])->name('returns');

    // Customer Sales Returns & Refunds
    Route::middleware('permission:sales-return.view')->group(function () {
        Route::get('returns/sales', [SalesReturnController::class, 'index'])->name('returns.sales.index');
        Route::get('returns/sales/{salesReturn}', [SalesReturnController::class, 'show'])->name('returns.sales.show');
    });

    Route::middleware('permission:sales-return.create')->group(function () {
        Route::get('returns/sales-create', [SalesReturnController::class, 'create'])->name('returns.sales.create');
        Route::post('returns/sales', [SalesReturnController::class, 'store'])->name('returns.sales.store');
    });

    Route::middleware('permission:sales-return.print')->group(function () {
        Route::get('returns/sales/{salesReturn}/print', [SalesReturnController::class, 'printReceipt'])->name('returns.sales.print');
    });

    // Supplier Purchase Returns & Supplier Refunds
    Route::middleware('permission:purchase-return.view')->group(function () {
        Route::get('returns/purchases', [PurchaseReturnController::class, 'index'])->name('returns.purchases.index');
        Route::get('returns/purchases/{purchaseReturn}', [PurchaseReturnController::class, 'show'])->name('returns.purchases.show');
    });

    Route::middleware('permission:purchase-return.create')->group(function () {
        Route::get('returns/purchases-create', [PurchaseReturnController::class, 'create'])->name('returns.purchases.create');
        Route::post('returns/purchases', [PurchaseReturnController::class, 'store'])->name('returns.purchases.store');
    });

    Route::middleware('permission:purchase-return.supplier-refund')->group(function () {
        Route::post('returns/purchases/{purchaseReturn}/refund', [PurchaseReturnController::class, 'storeSupplierRefund'])->name('returns.purchases.refund');
    });

    // Unified Approval Center
    Route::get('approvals', [ApprovalCenterController::class, 'index'])->name('approvals');
    Route::post('approvals/{approvalRequest}/approve', [ApprovalCenterController::class, 'approve'])->name('approvals.approve');
    Route::post('approvals/{approvalRequest}/reject', [ApprovalCenterController::class, 'reject'])->name('approvals.reject');

    // Named route aliases for backward compatibility
    Route::redirect('modules-redirect/medicines', '/medicines')->name('medicines');
    Route::redirect('modules-redirect/suppliers', '/suppliers')->name('suppliers');
    Route::redirect('modules-redirect/customers', '/customers')->name('customers');
    Route::redirect('modules-redirect/staff', '/staff')->name('staff');
    Route::redirect('modules-redirect/roles', '/roles')->name('roles');
    Route::redirect('modules-redirect/purchases', '/purchases')->name('purchases');
    Route::redirect('modules-redirect/sales', '/sales')->name('sales');
    Route::redirect('invoices', '/sales')->name('invoices');

    // Phase 4D Advanced Inventory Management
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::middleware('permission:inventory.view')->group(function () {
            Route::get('/', [InventoryController::class, 'index'])->name('index');
            Route::get('current-stock', [InventoryController::class, 'currentStock'])->name('current-stock');
            Route::get('batches', [InventoryController::class, 'batches'])->name('batches');
            Route::get('valuation', [InventoryController::class, 'valuation'])->name('valuation');
        });

        Route::middleware('permission:inventory.ledger')->group(function () {
            Route::get('ledger', [InventoryController::class, 'ledger'])->name('ledger');
        });

        Route::middleware('permission:reorder.view')->group(function () {
            Route::get('reorder', [InventoryController::class, 'reorder'])->name('reorder');
        });

        Route::middleware('permission:reorder.manage')->group(function () {
            Route::post('reorder/create-purchase', [InventoryController::class, 'createPurchaseDraft'])->name('reorder.create-purchase');
        });

        Route::middleware('permission:quarantine.view')->group(function () {
            Route::get('quarantine', [InventoryController::class, 'quarantine'])->name('quarantine');
        });

        Route::middleware('permission:quarantine.manage')->group(function () {
            Route::post('quarantine/block', [InventoryController::class, 'blockBatch'])->name('quarantine.block');
            Route::post('quarantine/{batch}/release', [InventoryController::class, 'releaseBatch'])->name('quarantine.release');
        });

        Route::middleware('permission:damaged.view')->group(function () {
            Route::get('damaged', [InventoryController::class, 'damaged'])->name('damaged');
        });

        Route::middleware('permission:damaged.manage')->group(function () {
            Route::post('damaged', [InventoryController::class, 'storeDamaged'])->name('damaged.store');
        });

        Route::middleware('permission:expiry.view')->group(function () {
            Route::get('expiry', [InventoryController::class, 'expiry'])->name('expiry');
        });

        Route::middleware('permission:expiry.process')->group(function () {
            Route::post('expiry/{batch}/dispose', [InventoryController::class, 'disposeExpired'])->name('expiry.dispose');
        });

        // Stock Adjustments
        Route::middleware('permission:inventory.adjustment.view')->group(function () {
            Route::get('adjustments', [StockAdjustmentController::class, 'index'])->name('adjustments.index');
            Route::get('adjustments/{adjustment}', [StockAdjustmentController::class, 'show'])->name('adjustments.show');
        });

        Route::middleware('permission:inventory.adjustment.create')->group(function () {
            Route::get('adjustments/create', [StockAdjustmentController::class, 'create'])->name('adjustments.create');
            Route::post('adjustments', [StockAdjustmentController::class, 'store'])->name('adjustments.store');
            Route::post('adjustments/{adjustment}/submit', [StockAdjustmentController::class, 'submit'])->name('adjustments.submit');
        });

        Route::middleware('permission:inventory.adjustment.approve')->group(function () {
            Route::post('adjustments/{adjustment}/approve', [StockAdjustmentController::class, 'approve'])->name('adjustments.approve');
            Route::post('adjustments/{adjustment}/reject', [StockAdjustmentController::class, 'reject'])->name('adjustments.reject');
        });

        Route::middleware('permission:inventory.adjustment.apply')->group(function () {
            Route::post('adjustments/{adjustment}/apply', [StockAdjustmentController::class, 'apply'])->name('adjustments.apply');
        });

        // Stock Counts / Physical Stocktaking
        Route::middleware('permission:stock-count.view')->group(function () {
            Route::get('stock-counts', [StockCountController::class, 'index'])->name('stock-counts.index');
            Route::get('stock-counts/{stock_count}', [StockCountController::class, 'show'])->name('stock-counts.show');
        });

        Route::middleware('permission:stock-count.create')->group(function () {
            Route::get('stock-counts/create', [StockCountController::class, 'create'])->name('stock-counts.create');
            Route::post('stock-counts', [StockCountController::class, 'store'])->name('stock-counts.store');
        });

        Route::middleware('permission:stock-count.submit')->group(function () {
            Route::post('stock-counts/{stock_count}/items', [StockCountController::class, 'updateItems'])->name('stock-counts.items.update');
            Route::post('stock-counts/{stock_count}/submit', [StockCountController::class, 'submit'])->name('stock-counts.submit');
        });

        Route::middleware('permission:stock-count.approve')->group(function () {
            Route::post('stock-counts/{stock_count}/approve', [StockCountController::class, 'approve'])->name('stock-counts.approve');
        });

        Route::middleware('permission:stock-count.apply')->group(function () {
            Route::post('stock-counts/{stock_count}/apply', [StockCountController::class, 'apply'])->name('stock-counts.apply');
        });

        // Medicine Recalls
        Route::middleware('permission:recall.view')->group(function () {
            Route::get('recalls', [MedicineRecallController::class, 'index'])->name('recalls.index');
            Route::get('recalls/{recall}', [MedicineRecallController::class, 'show'])->name('recalls.show');
        });

        Route::middleware('permission:recall.create')->group(function () {
            Route::get('recalls/create', [MedicineRecallController::class, 'create'])->name('recalls.create');
            Route::post('recalls', [MedicineRecallController::class, 'store'])->name('recalls.store');
        });

        Route::middleware('permission:recall.activate')->group(function () {
            Route::post('recalls/{recall}/activate', [MedicineRecallController::class, 'activate'])->name('recalls.activate');
        });

        Route::middleware('permission:recall.resolve')->group(function () {
            Route::post('recalls/{recall}/resolve', [MedicineRecallController::class, 'resolve'])->name('recalls.resolve');
        });
    });

    // Sidebar Named Route Aliases for Phase 4D
    Route::get('inventory', [InventoryController::class, 'index'])->name('inventory');
    Route::redirect('stocktaking', '/inventory/stock-counts')->name('stocktaking');
    Route::redirect('recall', '/inventory/recalls')->name('recall');
    Route::redirect('recalls', '/inventory/recalls')->name('recalls');
    Route::redirect('recalls-index', '/inventory/recalls')->name('recalls.index');

    // ==========================================
    // PHASE 5: ACCOUNTS & FINANCIAL MANAGEMENT
    // ==========================================

    // Accounts Dashboard & Sidebar Aliases
    Route::middleware('permission:accounts.view')->group(function () {
        Route::get('finance/dashboard', [FinancialDashboardController::class, 'index'])->name('finance.dashboard');
        Route::get('accounts', [FinancialDashboardController::class, 'index'])->name('accounts');

        // Accounts CRUD & Transactions
        Route::get('finance/accounts', [AccountController::class, 'index'])->name('finance.accounts.index');
        Route::get('finance/accounts/create', [AccountController::class, 'create'])->name('finance.accounts.create')->middleware('permission:accounts.create');
        Route::post('finance/accounts', [AccountController::class, 'store'])->name('finance.accounts.store')->middleware('permission:accounts.create');
        Route::get('finance/accounts/{account}', [AccountController::class, 'show'])->name('finance.accounts.show');
        Route::get('finance/accounts/{account}/edit', [AccountController::class, 'edit'])->name('finance.accounts.edit')->middleware('permission:accounts.edit');
        Route::put('finance/accounts/{account}', [AccountController::class, 'update'])->name('finance.accounts.update')->middleware('permission:accounts.edit');

        // Cash In & Cash Out
        Route::post('finance/accounts/{account}/cash-in', [AccountController::class, 'cashIn'])->name('finance.accounts.cash-in')->middleware('permission:cash-in.create');
        Route::post('finance/accounts/{account}/cash-out', [AccountController::class, 'cashOut'])->name('finance.accounts.cash-out')->middleware('permission:cash-out.create');

        // Master Financial Transactions
        Route::get('finance/transactions', [FinancialReportController::class, 'transactions'])->name('finance.transactions.index')->middleware('permission:accounts.transaction-view');

        // Daily Summary
        Route::get('finance/daily-summary', [FinancialReportController::class, 'dailySummary'])->name('finance.daily-summary');
    });

    // Fund Transfers
    Route::middleware('permission:transfer.view')->group(function () {
        Route::get('finance/transfers', [FundTransferController::class, 'index'])->name('finance.transfers.index');
        Route::get('finance/transfers/create', [FundTransferController::class, 'create'])->name('finance.transfers.create')->middleware('permission:transfer.create');
        Route::post('finance/transfers', [FundTransferController::class, 'store'])->name('finance.transfers.store')->middleware('permission:transfer.create');
        Route::get('finance/transfers/{transfer}', [FundTransferController::class, 'show'])->name('finance.transfers.show');
    });

    // Expenses Module
    Route::middleware('permission:expense.view')->group(function () {
        Route::get('finance/expenses', [ExpenseController::class, 'index'])->name('finance.expenses.index');
        Route::get('finance/expenses/create', [ExpenseController::class, 'create'])->name('finance.expenses.create')->middleware('permission:expense.create');
        Route::post('finance/expenses', [ExpenseController::class, 'store'])->name('finance.expenses.store')->middleware('permission:expense.create');
        Route::get('finance/expenses/{expense}', [ExpenseController::class, 'show'])->name('finance.expenses.show');
        Route::get('finance/expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('finance.expenses.edit')->middleware('permission:expense.edit');
        Route::put('finance/expenses/{expense}', [ExpenseController::class, 'update'])->name('finance.expenses.update')->middleware('permission:expense.edit');
        Route::post('finance/expenses/{expense}/approve', [ExpenseController::class, 'approve'])->name('finance.expenses.approve')->middleware('permission:expense.approve');
        Route::post('finance/expenses/{expense}/pay', [ExpenseController::class, 'pay'])->name('finance.expenses.pay')->middleware('permission:expense.pay');
        Route::delete('finance/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('finance.expenses.destroy')->middleware('permission:expense.edit');
    });

    // Other Income Module
    Route::middleware('permission:income.view')->group(function () {
        Route::get('finance/income', [IncomeController::class, 'index'])->name('finance.income.index');
        Route::get('finance/income/create', [IncomeController::class, 'create'])->name('finance.income.create')->middleware('permission:income.create');
        Route::post('finance/income', [IncomeController::class, 'store'])->name('finance.income.store')->middleware('permission:income.create');
        Route::get('finance/income/{income}', [IncomeController::class, 'show'])->name('finance.income.show');
    });

    // Customer Receivables
    Route::middleware('permission:receivable.view')->group(function () {
        Route::get('finance/receivables', [ReceivableController::class, 'index'])->name('finance.receivables.index');
        Route::get('finance/receivables/{customer}', [ReceivableController::class, 'show'])->name('finance.receivables.show');
    });
    Route::redirect('receivables', '/finance/receivables')->name('receivables');

    // Supplier Payables
    Route::middleware('permission:payable.view')->group(function () {
        Route::get('finance/payables', [PayableController::class, 'index'])->name('finance.payables.index');
        Route::get('finance/payables/{supplier}', [PayableController::class, 'show'])->name('finance.payables.show');
    });
    Route::redirect('payables', '/finance/payables')->name('payables');

    // Cash Register & Shifts
    Route::middleware('permission:cash-register.view')->group(function () {
        Route::get('finance/registers', [CashRegisterController::class, 'index'])->name('finance.registers.index');
        Route::get('shifts', [CashRegisterController::class, 'index'])->name('shifts');
        Route::get('finance/registers/create', [CashRegisterController::class, 'create'])->name('finance.registers.create')->middleware('permission:cash-register.manage');
        Route::post('finance/registers', [CashRegisterController::class, 'store'])->name('finance.registers.store')->middleware('permission:cash-register.manage');

        // Shift Operations
        Route::get('finance/shifts', [CashShiftController::class, 'index'])->name('finance.shifts.index');
        Route::get('finance/shifts/open', [CashShiftController::class, 'create'])->name('finance.shifts.create')->middleware('permission:cash-shift.open');
        Route::post('finance/shifts', [CashShiftController::class, 'store'])->name('finance.shifts.store')->middleware('permission:cash-shift.open');
        Route::get('finance/shifts/{shift}', [CashShiftController::class, 'show'])->name('finance.shifts.show');
        Route::get('finance/shifts/{shift}/close', [CashShiftController::class, 'closeForm'])->name('finance.shifts.close-form')->middleware('permission:cash-shift.close');
        Route::post('finance/shifts/{shift}/close', [CashShiftController::class, 'close'])->name('finance.shifts.close')->middleware('permission:cash-shift.close');
        Route::post('finance/shifts/{shift}/transactions', [CashShiftController::class, 'addTransaction'])->name('finance.shifts.transactions.store')->middleware('permission:cash-shift.open');
    });

    // Profit & Loss Foundation (Guarded strictly by profit.view permission)
    Route::middleware(['permission:profit.view'])->group(function () {
        Route::get('finance/pnl', [FinancialReportController::class, 'pnl'])->name('finance.pnl');
    });

    // ==========================================
    // PHASE 6 REAL MODULES: MANAGEMENT, ADMINISTRATION & CONTROL
    // ==========================================

    // Approval Center
    Route::middleware('permission:approvals.view')->group(function () {
        Route::get('approvals', [ApprovalCenterController::class, 'index'])->name('approvals');
        Route::get('approvals/index', [ApprovalCenterController::class, 'index'])->name('approvals.index');
        Route::get('approvals/{approvalRequest}', [ApprovalCenterController::class, 'show'])->name('approvals.show');
    });
    Route::middleware('permission:approvals.action')->group(function () {
        Route::post('approvals/{approvalRequest}/approve', [ApprovalCenterController::class, 'approve'])->name('approvals.approve');
        Route::post('approvals/{approvalRequest}/reject', [ApprovalCenterController::class, 'reject'])->name('approvals.reject');
    });

    // Notifications Center & Notification Rules
    Route::middleware('permission:notifications.view')->group(function () {
        Route::get('notifications', [NotificationCenterController::class, 'index'])->name('notifications');
        Route::get('notifications/index', [NotificationCenterController::class, 'index'])->name('notifications.index');
        Route::post('notifications/{notification}/read', [NotificationCenterController::class, 'markAsRead'])->name('notifications.mark-read');
        Route::post('notifications/read-all', [NotificationCenterController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
        Route::delete('notifications/{notification}', [NotificationCenterController::class, 'destroy'])->name('notifications.destroy');
    });
    Route::middleware('permission:notifications.manage')->group(function () {
        Route::get('notifications-rules', [NotificationCenterController::class, 'rules'])->name('notifications.rules');
        Route::post('notifications-rules', [NotificationCenterController::class, 'updateRules'])->name('notifications.rules.update');
    });

    // Barcode & Labels
    Route::middleware('permission:barcodes.view')->group(function () {
        Route::get('barcodes', [BarcodeController::class, 'index'])->name('barcodes');
        Route::get('barcodes/index', [BarcodeController::class, 'index'])->name('barcodes.index');
    });
    Route::middleware('permission:barcodes.generate')->group(function () {
        Route::post('barcodes/{medicine}/generate', [BarcodeController::class, 'generate'])->name('barcodes.generate');
        Route::post('barcodes/{medicine}/manual', [BarcodeController::class, 'assignManual'])->name('barcodes.manual');
    });
    Route::middleware('permission:barcodes.print')->group(function () {
        Route::get('barcodes/print', [BarcodeController::class, 'print'])->name('barcodes.print');
    });

    // Loyalty & Discounts
    Route::middleware('permission:loyalty.view')->group(function () {
        Route::get('loyalty', [LoyaltyController::class, 'index'])->name('loyalty');
        Route::get('loyalty/index', [LoyaltyController::class, 'index'])->name('loyalty.index');
        Route::get('loyalty/customers/{customer}', [LoyaltyController::class, 'customerLedger'])->name('loyalty.customer');
    });
    Route::middleware('permission:loyalty.manage')->group(function () {
        Route::post('loyalty/settings', [LoyaltyController::class, 'updateSettings'])->name('loyalty.settings.update');
        Route::post('loyalty/customers/{customer}/adjust', [LoyaltyController::class, 'adjustPoints'])->name('loyalty.adjust');
    });
    Route::middleware('permission:coupons.view')->group(function () {
        Route::get('coupons', [CouponController::class, 'index'])->name('coupons.index');
    });
    Route::middleware('permission:coupons.manage')->group(function () {
        Route::post('coupons', [CouponController::class, 'store'])->name('coupons.store');
        Route::put('coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
        Route::delete('coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');
    });
    Route::match(['get', 'post'], 'api/coupons/validate', [CouponController::class, 'apiValidate'])->name('api.coupons.validate');
    Route::match(['get', 'post'], 'coupons/validate', [CouponController::class, 'apiValidate'])->name('coupons.validate');

    // Audit Logs
    Route::middleware('permission:audit.view')->group(function () {
        Route::get('audit', [AuditLogController::class, 'index'])->name('audit');
        Route::get('audit/index', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('audit/{auditLog}', [AuditLogController::class, 'show'])->name('audit.show');
    });

    // Trash & Recovery
    Route::middleware('permission:trash.view')->group(function () {
        Route::get('trash', [TrashController::class, 'index'])->name('trash');
        Route::get('trash/index', [TrashController::class, 'index'])->name('trash.index');
    });
    Route::middleware('permission:trash.restore')->group(function () {
        Route::post('trash/{module}/{id}/restore', [TrashController::class, 'restore'])->name('trash.restore');
    });
    Route::middleware('permission:trash.purge')->group(function () {
        Route::delete('trash/{module}/{id}/purge', [TrashController::class, 'forceDelete'])->name('trash.purge');
    });

    // My Profile & Sessions
    Route::middleware('permission:profile.view')->group(function () {
        Route::get('profile', [ProfileController::class, 'index'])->name('profile.index');
    });
    Route::middleware('permission:profile.edit')->group(function () {
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
        Route::post('profile/sessions/logout-others', [ProfileController::class, 'logoutOtherSessions'])->name('profile.sessions.logout-others');
    });

    // ==========================================
    // PHASE 7 REAL MODULES: SYSTEM TOOLS, SECURITY, BACKUP, INVOICE & CONFIGURATION
    // ==========================================

    // Invoice Management & Settings
    Route::middleware('permission:invoice.view')->group(function () {
        Route::get('invoices', [InvoiceManagementController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{sale}', [InvoiceManagementController::class, 'show'])->name('invoices.show');
        Route::get('invoices/{sale}/thermal', [InvoiceManagementController::class, 'thermal'])->name('invoices.thermal');
        Route::get('invoices/{sale}/a4', [InvoiceManagementController::class, 'a4'])->name('invoices.a4');
    });
    Route::middleware('permission:invoice.settings')->group(function () {
        Route::get('invoices-settings', [InvoiceManagementController::class, 'settings'])->name('invoices.settings');
        Route::post('invoices-settings', [InvoiceManagementController::class, 'updateSettings'])->name('invoices.settings.update');
    });

    // Import & Export Module
    Route::middleware('permission:import.view')->group(function () {
        Route::get('import-export', [ImportExportController::class, 'index'])->name('import-export');
        Route::get('import-export/sample/{type}', [ImportExportController::class, 'sampleTemplate'])->name('import.sample');
    });
    Route::middleware('permission:import.execute')->group(function () {
        Route::post('import/upload', [ImportExportController::class, 'upload'])->name('import.upload');
        Route::post('import/process', [ImportExportController::class, 'process'])->name('import.process');
    });
    Route::middleware('permission:export.view')->group(function () {
        Route::get('export/{type}', [ImportExportController::class, 'export'])->name('export.download');
    });

    // Backup & Disaster Recovery
    Route::middleware('permission:backup.view')->group(function () {
        Route::get('backup', [BackupController::class, 'index'])->name('backup');
        Route::get('backup/download/{backup}', [BackupController::class, 'download'])->name('backup.download');
    });
    Route::middleware('permission:backup.create')->group(function () {
        Route::post('backup/create', [BackupController::class, 'create'])->name('backup.create');
    });
    Route::middleware('permission:backup.restore')->group(function () {
        Route::post('backup/{backup}/restore', [BackupController::class, 'restore'])->name('backup.restore');
    });
    Route::middleware('permission:backup.delete')->group(function () {
        Route::delete('backup/{backup}', [BackupController::class, 'destroy'])->name('backup.destroy');
    });
    Route::middleware('permission:backup.settings')->group(function () {
        Route::post('backup/settings', [BackupController::class, 'updateSettings'])->name('backup.settings.update');
    });

    // Security Center & Hardening
    Route::middleware('permission:security.view')->group(function () {
        Route::get('security', [SecurityCenterController::class, 'index'])->name('security');
        Route::get('security/events', [SecurityCenterController::class, 'events'])->name('security.events');
        Route::get('security/failed-logins', [SecurityCenterController::class, 'failedLogins'])->name('security.failed-logins');
        
        // 2FA self-service routes
        Route::get('security/2fa/setup', [SecurityCenterController::class, 'setup2fa'])->name('security.2fa.setup');
        Route::post('security/2fa/confirm', [SecurityCenterController::class, 'confirm2fa'])->name('security.2fa.confirm');
        Route::post('security/2fa/disable', [SecurityCenterController::class, 'disable2fa'])->name('security.2fa.disable');
    });
    Route::middleware('permission:security.settings')->group(function () {
        Route::post('security/password-policy', [SecurityCenterController::class, 'updatePasswordPolicy'])->name('security.password-policy.update');
        Route::post('security/login-throttling', [SecurityCenterController::class, 'updateLoginThrottling'])->name('security.login-throttling.update');
        Route::post('security/ip-allowlist', [SecurityCenterController::class, 'updateIpAllowlist'])->name('security.ip-allowlist.update');
    });
    Route::middleware('permission:security.session-revoke')->group(function () {
        Route::post('security/sessions/revoke-all', [SecurityCenterController::class, 'revokeAllSessions'])->name('security.sessions.revoke-all');
        Route::post('security/sessions/revoke-user/{user}', [SecurityCenterController::class, 'revokeUserSessions'])->name('security.sessions.revoke-user');
    });
    Route::middleware('permission:security.2fa-reset')->group(function () {
        Route::post('security/users/{user}/reset-2fa', [SecurityCenterController::class, 'adminReset2fa'])->name('security.users.reset-2fa');
    });

    // Master Settings Hub & System Health
    Route::middleware('permission:settings.view')->group(function () {
        Route::get('settings', [SettingsHubController::class, 'index'])->name('settings');
        Route::post('settings/{section}', [SettingsHubController::class, 'updateSection'])->name('settings.update');
        Route::post('settings-maintenance/clear-cache', [SettingsHubController::class, 'clearCache'])->name('settings.clear-cache');
        Route::post('settings-maintenance/toggle', [SettingsHubController::class, 'toggleMaintenanceMode'])->name('settings.maintenance.toggle');
    });

    // Future Module Placeholders
    Route::prefix('modules')->name('modules.')->group(function () {
        Route::get('/{module}', [ModulePlaceholderController::class, 'show'])->name('show');
    });

    // Phase 8: Reports Center & Specialized Reports
    Route::prefix('reports')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('reports');
        Route::get('/sales', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('/purchases', [ReportController::class, 'purchases'])->name('reports.purchases');
        Route::get('/profit', [ReportController::class, 'profit'])->name('reports.profit');
        Route::get('/pnl', [ReportController::class, 'pnl'])->name('reports.pnl');
        Route::get('/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');
        Route::get('/stock-movements', [ReportController::class, 'stockMovements'])->name('reports.stock-movements');
        Route::get('/expiry', [ReportController::class, 'expiry'])->name('reports.expiry');
        Route::get('/low-stock', [ReportController::class, 'lowStock'])->name('reports.low-stock');
        Route::get('/customers', [ReportController::class, 'customers'])->name('reports.customers');
        Route::get('/suppliers', [ReportController::class, 'suppliers'])->name('reports.suppliers');
        Route::get('/expenses', [ReportController::class, 'expenses'])->name('reports.expenses');
        Route::get('/shifts', [ReportController::class, 'shifts'])->name('reports.shifts');
        Route::get('/staff', [ReportController::class, 'staff'])->name('reports.staff');
        Route::get('/medicines', [ReportController::class, 'medicines'])->name('reports.medicines');
        Route::get('/custom-builder', [ReportController::class, 'customBuilder'])->name('reports.custom');
    });

    // Phase 8: Smart Analytics & Decision Support
    Route::prefix('analytics')->group(function () {
        Route::get('/', [AnalyticsController::class, 'index'])->name('analytics');
        Route::get('/data/trends', [AnalyticsController::class, 'trendsData'])->name('analytics.trends.data');
        Route::get('/data/profitability', [AnalyticsController::class, 'profitabilityData'])->name('analytics.profitability.data');
        Route::get('/data/forecast', [AnalyticsController::class, 'forecastData'])->name('analytics.forecast.data');
        Route::get('/data/suppliers', [AnalyticsController::class, 'supplierComparisonData'])->name('analytics.suppliers.data');
    });

    // Phase 8: Prescriptions Management
    Route::prefix('prescriptions')->group(function () {
        Route::get('/', [PrescriptionController::class, 'index'])->name('prescriptions');
        Route::get('/list', [PrescriptionController::class, 'index'])->name('prescriptions.index');
        Route::get('/create', [PrescriptionController::class, 'create'])->name('prescriptions.create');
        Route::post('/', [PrescriptionController::class, 'store'])->name('prescriptions.store');
        Route::get('/{prescription}', [PrescriptionController::class, 'show'])->name('prescriptions.show');
        Route::patch('/{prescription}/status', [PrescriptionController::class, 'updateStatus'])->name('prescriptions.status');
    });

    // Phase 8: Medicine Lookup Catalog
    Route::prefix('lookup')->group(function () {
        Route::get('/', [MedicineLookupController::class, 'index'])->name('lookup');
        Route::get('/search', [MedicineLookupController::class, 'search'])->name('lookup.search');
    });
});
