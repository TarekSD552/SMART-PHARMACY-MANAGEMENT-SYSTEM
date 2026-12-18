<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Services\ExpenseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    protected ExpenseService $expenseService;

    public function __construct(ExpenseService $expenseService)
    {
        $this->expenseService = $expenseService;
    }

    public function index(Request $request)
    {
        $query = Expense::with(['category', 'account', 'creator', 'approver', 'paymentMethod']);

        if ($request->filled('status')) {
            if ($request->status === 'paid') {
                $query->whereNotNull('paid_at');
            } elseif ($request->status === 'approved') {
                $query->where('status', 'approved')->whereNull('paid_at');
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('category_id')) {
            $query->where('expense_category_id', $request->category_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('expense_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('expense_date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('expense_number', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%")
                  ->orWhere('reference_no', 'like', "%{$s}%");
            });
        }

        $expenses = $query->latest('expense_date')->latest('id')->paginate(15)->withQueryString();
        $categories = ExpenseCategory::where('is_active', true)->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('finance.expenses.index', compact('expenses', 'categories', 'accounts', 'paymentMethods'));
    }

    public function create()
    {
        $categories = ExpenseCategory::where('is_active', true)->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('finance.expenses.create', compact('categories', 'accounts', 'paymentMethods'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'nullable|date',
            'account_id' => 'nullable|exists:accounts,id',
            'payment_method_id' => 'nullable|exists:payment_methods,id',
            'reference_no' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:500',
            'status' => 'nullable|string|in:pending_approval,approved,paid',
        ]);

        $expense = $this->expenseService->createExpense($validated, Auth::id());

        return redirect()->route('finance.expenses.show', $expense)
            ->with('success', "Expense {$expense->expense_number} recorded successfully.");
    }

    public function show(Expense $expense)
    {
        $expense->load(['category', 'account', 'creator', 'approver', 'paymentMethod', 'shift']);
        $accounts = Account::where('is_active', true)->orderBy('name')->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('finance.expenses.show', compact('expense', 'accounts', 'paymentMethods'));
    }

    public function edit(Expense $expense)
    {
        if ($expense->isPaid()) {
            return redirect()->route('finance.expenses.show', $expense)
                ->with('error', 'Paid expenses cannot be edited.');
        }

        $categories = ExpenseCategory::where('is_active', true)->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('finance.expenses.edit', compact('expense', 'categories', 'accounts', 'paymentMethods'));
    }

    public function update(Request $request, Expense $expense)
    {
        $validated = $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'nullable|date',
            'account_id' => 'nullable|exists:accounts,id',
            'payment_method_id' => 'nullable|exists:payment_methods,id',
            'reference_no' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:500',
        ]);

        $this->expenseService->updateExpense($expense, $validated, Auth::id());

        return redirect()->route('finance.expenses.show', $expense)
            ->with('success', "Expense {$expense->expense_number} updated successfully.");
    }

    public function approve(Expense $expense)
    {
        $this->expenseService->approveExpense($expense, Auth::id());

        return redirect()->route('finance.expenses.show', $expense)
            ->with('success', "Expense {$expense->expense_number} approved successfully.");
    }

    public function pay(Request $request, Expense $expense)
    {
        $validated = $request->validate([
            'account_id' => 'nullable|exists:accounts,id',
            'payment_method_id' => 'nullable|exists:payment_methods,id',
        ]);

        $this->expenseService->payExpense($expense, $validated, Auth::id());

        return redirect()->route('finance.expenses.show', $expense)
            ->with('success', "Expense {$expense->expense_number} paid successfully with account outflow.");
    }

    public function destroy(Expense $expense)
    {
        $this->expenseService->deleteExpense($expense, Auth::id());

        return redirect()->route('finance.expenses.index')
            ->with('success', 'Expense deleted successfully.');
    }
}
