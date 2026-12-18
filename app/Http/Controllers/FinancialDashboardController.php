<?php

namespace App\Http\Controllers;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\OtherIncome;
use App\Models\SalePayment;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\AccountService;
use App\Services\ProfitLossService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FinancialDashboardController extends Controller
{
    protected AccountService $accountService;
    protected ProfitLossService $pnlService;

    public function __construct(AccountService $accountService, ProfitLossService $pnlService)
    {
        $this->accountService = $accountService;
        $this->pnlService = $pnlService;
    }

    /**
     * Accounts Dashboard: Real transactional KPI cards, balances, charts, recent activities.
     */
    public function index(Request $request)
    {
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        // 1. Account Balances
        $accounts = Account::where('is_active', true)->get();
        $totalAccountBalance = round((float) $accounts->sum('current_balance'), 2);
        $cashBalance = round((float) $accounts->where('type', AccountType::CASH)->sum('current_balance'), 2);
        $bankBalance = round((float) $accounts->where('type', AccountType::BANK)->sum('current_balance'), 2);
        $digitalWalletBalance = round((float) $accounts->where('type', AccountType::MOBILE_BANKING)->sum('current_balance'), 2);

        // 2. Today's Movements
        $dailySummary = $this->pnlService->getDailyFinancialSummary($today);
        $todayIncome = $dailySummary['other_income'];
        $todayExpense = $dailySummary['operating_expenses'];
        $todaySalesCollection = $dailySummary['sales_collection'];
        $todaySupplierPayment = $dailySummary['supplier_payments'];
        $todayNetCashFlow = $dailySummary['net_cash_flow'];

        // 3. Receivables & Payables
        $totalReceivable = 0.00;
        foreach (Customer::where('status', 'active')->get() as $cust) {
            $totalReceivable += $cust->outstanding_due;
        }
        $totalReceivable = round($totalReceivable, 2);

        $totalPayable = 0.00;
        foreach (Supplier::where('status', 'active')->get() as $supp) {
            $totalPayable += $supp->outstanding_due;
        }
        $totalPayable = round($totalPayable, 2);

        // 4. This Month Profit/Loss (Protected by profit.view)
        $monthPnl = null;
        $canViewProfit = Auth::user()->can('profit.view') || Auth::user()->hasRole('super_admin') || Auth::user()->hasRole('admin');
        if ($canViewProfit) {
            $monthPnl = $this->pnlService->calculateProfitAndLoss($startOfMonth, $endOfMonth);
        }

        // 5. Recent Financial Activity
        $recentTransactions = AccountTransaction::with(['account', 'creator'])
            ->latest('transaction_date')
            ->latest('id')
            ->limit(10)
            ->get();

        return view('finance.dashboard', compact(
            'totalAccountBalance',
            'cashBalance',
            'bankBalance',
            'digitalWalletBalance',
            'todayIncome',
            'todayExpense',
            'todaySalesCollection',
            'todaySupplierPayment',
            'todayNetCashFlow',
            'totalReceivable',
            'totalPayable',
            'monthPnl',
            'canViewProfit',
            'recentTransactions',
            'dailySummary'
        ));
    }
}
