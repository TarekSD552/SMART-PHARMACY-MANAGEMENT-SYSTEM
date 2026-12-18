<?php

namespace App\Http\Controllers;

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\FundTransfer;
use App\Services\AccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountController extends Controller
{
    protected AccountService $accountService;

    public function __construct(AccountService $accountService)
    {
        $this->accountService = $accountService;
    }

    /**
     * Account list with type filter, status filter, and search.
     */
    public function index(Request $request)
    {
        $query = Account::query();

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('account_number', 'like', "%{$s}%")
                  ->orWhere('bank_name', 'like', "%{$s}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $accounts = $query->withCount('transactions')->orderBy('name')->paginate(15)->withQueryString();

        return view('finance.accounts.index', compact('accounts'));
    }

    public function create()
    {
        return view('finance.accounts.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|string|in:cash,bank,mobile_banking,other',
            'account_number' => 'nullable|string|max:100',
            'bank_name' => 'nullable|string|max:100',
            'branch' => 'nullable|string|max:100',
            'opening_balance' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'allow_negative' => 'nullable|boolean',
            'description' => 'nullable|string|max:500',
        ]);

        $account = $this->accountService->createAccount($validated, Auth::id());

        return redirect()->route('finance.accounts.show', $account)
            ->with('success', "Account '{$account->name}' created successfully with traceable opening balance.");
    }

    public function show(Account $account, Request $request)
    {
        $txQuery = AccountTransaction::where('account_id', $account->id)
            ->with(['creator', 'reference']);

        if ($request->filled('type')) {
            $txQuery->where('transaction_type', $request->type);
        }

        if ($request->filled('date_from')) {
            $txQuery->whereDate('transaction_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $txQuery->whereDate('transaction_date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $txQuery->where('description', 'like', "%{$s}%");
        }

        $transactions = $txQuery->latest('transaction_date')->latest('id')->paginate(20)->withQueryString();

        $verification = $this->accountService->verifyAccountBalance($account);

        return view('finance.accounts.show', compact('account', 'transactions', 'verification'));
    }

    public function edit(Account $account)
    {
        return view('finance.accounts.edit', compact('account'));
    }

    public function update(Request $request, Account $account)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|string|in:cash,bank,mobile_banking,other',
            'account_number' => 'nullable|string|max:100',
            'bank_name' => 'nullable|string|max:100',
            'branch' => 'nullable|string|max:100',
            'opening_balance' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'allow_negative' => 'nullable|boolean',
            'description' => 'nullable|string|max:500',
        ]);

        $this->accountService->updateAccount($account, $validated, Auth::id());

        return redirect()->route('finance.accounts.show', $account)
            ->with('success', "Account '{$account->name}' updated successfully.");
    }

    public function cashIn(Request $request, Account $account)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'date' => 'nullable|date',
            'reason' => 'required|string|max:150',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $this->accountService->recordCashIn($account, $validated, Auth::id());

        return redirect()->route('finance.accounts.show', $account)
            ->with('success', "Cash In of " . number_format($validated['amount'], 2) . " posted successfully.");
    }

    public function cashOut(Request $request, Account $account)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'date' => 'nullable|date',
            'reason' => 'required|string|max:150',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $this->accountService->recordCashOut($account, $validated, Auth::id());

        return redirect()->route('finance.accounts.show', $account)
            ->with('success', "Cash Out of " . number_format($validated['amount'], 2) . " recorded successfully.");
    }
}
