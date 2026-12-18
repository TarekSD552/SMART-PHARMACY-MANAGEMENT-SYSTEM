<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountTransaction;
use App\Services\ProfitLossService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FinancialReportController extends Controller
{
    protected ProfitLossService $pnlService;

    public function __construct(ProfitLossService $pnlService)
    {
        $this->pnlService = $pnlService;
    }

    /**
     * Profit and Loss Statement (Protected strictly by profit.view permission).
     */
    public function pnl(Request $request)
    {
        $range = $request->get('range', 'this_month');

        switch ($range) {
            case 'today':
                $startDate = Carbon::today();
                $endDate = Carbon::today();
                break;
            case 'yesterday':
                $startDate = Carbon::yesterday();
                $endDate = Carbon::yesterday();
                break;
            case 'this_week':
                $startDate = Carbon::now()->startOfWeek();
                $endDate = Carbon::now()->endOfWeek();
                break;
            case 'last_month':
                $startDate = Carbon::now()->subMonth()->startOfMonth();
                $endDate = Carbon::now()->subMonth()->endOfMonth();
                break;
            case 'custom':
                $startDate = $request->filled('start_date') ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
                $endDate = $request->filled('end_date') ? Carbon::parse($request->end_date) : Carbon::now()->endOfMonth();
                break;
            case 'this_month':
            default:
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                $range = 'this_month';
                break;
        }

        $pnl = $this->pnlService->calculateProfitAndLoss($startDate, $endDate);
        $paymentMethods = $this->pnlService->getPaymentMethodSummary($startDate, $endDate);

        return view('finance.reports.pnl', compact('pnl', 'range', 'startDate', 'endDate', 'paymentMethods'));
    }

    /**
     * Daily Financial Summary.
     */
    public function dailySummary(Request $request)
    {
        $date = $request->filled('date') ? Carbon::parse($request->date) : Carbon::today();
        $summary = $this->pnlService->getDailyFinancialSummary($date);

        return view('finance.reports.daily', compact('summary', 'date'));
    }

    /**
     * Master Financial Transactions Ledger.
     */
    public function transactions(Request $request)
    {
        $query = AccountTransaction::with(['account', 'creator', 'reference']);

        if ($request->filled('account_id')) {
            $query->where('account_id', $request->account_id);
        }

        if ($request->filled('transaction_type')) {
            $query->where('transaction_type', $request->transaction_type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('transaction_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('transaction_date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('description', 'like', "%{$s}%")
                  ->orWhere('id', 'like', "%{$s}%");
            });
        }

        $transactions = $query->latest('transaction_date')->latest('id')->paginate(25)->withQueryString();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();

        return view('finance.transactions.index', compact('transactions', 'accounts'));
    }
}
