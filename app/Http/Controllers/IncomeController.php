<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\IncomeCategory;
use App\Models\OtherIncome;
use App\Services\IncomeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IncomeController extends Controller
{
    protected IncomeService $incomeService;

    public function __construct(IncomeService $incomeService)
    {
        $this->incomeService = $incomeService;
    }

    public function index(Request $request)
    {
        $query = OtherIncome::with(['category', 'account', 'creator']);

        if ($request->filled('category_id')) {
            $query->where('income_category_id', $request->category_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('income_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('income_date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('income_number', 'like', "%{$s}%")
                  ->orWhere('source', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%");
            });
        }

        $incomes = $query->latest('income_date')->latest('id')->paginate(15)->withQueryString();
        $categories = IncomeCategory::where('is_active', true)->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();

        return view('finance.income.index', compact('incomes', 'categories', 'accounts'));
    }

    public function create()
    {
        $categories = IncomeCategory::where('is_active', true)->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();

        return view('finance.income.create', compact('categories', 'accounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'income_category_id' => 'required|exists:income_categories,id',
            'account_id' => 'required|exists:accounts,id',
            'amount' => 'required|numeric|min:0.01',
            'income_date' => 'nullable|date',
            'source' => 'nullable|string|max:150',
            'description' => 'nullable|string|max:500',
        ]);

        $income = $this->incomeService->recordIncome($validated, Auth::id());

        return redirect()->route('finance.income.show', $income)
            ->with('success', "Income {$income->income_number} recorded successfully.");
    }

    public function show(OtherIncome $income)
    {
        $income->load(['category', 'account', 'creator']);
        return view('finance.income.show', compact('income'));
    }
}
