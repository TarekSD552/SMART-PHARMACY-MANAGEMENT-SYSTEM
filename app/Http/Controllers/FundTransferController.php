<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\FundTransfer;
use App\Services\AccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FundTransferController extends Controller
{
    protected AccountService $accountService;

    public function __construct(AccountService $accountService)
    {
        $this->accountService = $accountService;
    }

    public function index(Request $request)
    {
        $query = FundTransfer::with(['fromAccount', 'toAccount', 'creator']);

        if ($request->filled('date_from')) {
            $query->whereDate('transfer_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('transfer_date', '<=', $request->date_to);
        }

        if ($request->filled('account_id')) {
            $accId = (int) $request->account_id;
            $query->where(function ($q) use ($accId) {
                $q->where('from_account_id', $accId)->orWhere('to_account_id', $accId);
            });
        }

        $transfers = $query->latest('transfer_date')->latest('id')->paginate(15)->withQueryString();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();

        return view('finance.transfers.index', compact('transfers', 'accounts'));
    }

    public function create()
    {
        $accounts = Account::where('is_active', true)->orderBy('name')->get();
        return view('finance.transfers.create', compact('accounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'from_account_id' => 'required|exists:accounts,id|different:to_account_id',
            'to_account_id' => 'required|exists:accounts,id',
            'amount' => 'required|numeric|min:0.01',
            'transfer_fee' => 'nullable|numeric|min:0',
            'transfer_date' => 'nullable|date',
            'reference_no' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $transfer = $this->accountService->transferFunds($validated, Auth::id());

        return redirect()->route('finance.transfers.index')
            ->with('success', "Fund transfer {$transfer->transfer_number} of " . number_format($transfer->amount, 2) . " completed atomically.");
    }

    public function show(FundTransfer $transfer)
    {
        $transfer->load(['fromAccount', 'toAccount', 'creator']);
        return view('finance.transfers.show', compact('transfer'));
    }
}
