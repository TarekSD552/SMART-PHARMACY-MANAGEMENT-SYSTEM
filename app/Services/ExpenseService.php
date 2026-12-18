<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ApprovalRequest;
use App\Models\CashShift;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpenseService
{
    /**
     * Create an expense. Can be draft, pending_approval, or immediately paid depending on permissions & input.
     */
    public function createExpense(array $data, int $userId): Expense
    {
        return DB::transaction(function () use ($data, $userId) {
            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Expense amount must be greater than zero.',
                ]);
            }

            $category = ExpenseCategory::findOrFail($data['expense_category_id']);
            if (!$category->is_active) {
                throw ValidationException::withMessages([
                    'expense_category_id' => "Expense category '{$category->name}' is inactive.",
                ]);
            }

            $expenseNumber = Expense::generateExpenseNumber();
            $status = $data['status'] ?? 'pending_approval';

            // Find linked shift if any
            $shiftId = $data['cash_shift_id'] ?? null;
            if (!$shiftId) {
                $activeShift = CashShift::where('user_id', $userId)
                    ->where('status', 'open')
                    ->latest('opening_time')
                    ->first();
                $shiftId = $activeShift?->id;
            }

            $expense = Expense::create([
                'expense_number' => $expenseNumber,
                'expense_category_id' => $category->id,
                'account_id' => $data['account_id'] ?? null,
                'payment_method_id' => $data['payment_method_id'] ?? null,
                'amount' => $amount,
                'expense_date' => $data['expense_date'] ?? now()->toDateString(),
                'reference_no' => $data['reference_no'] ?? null,
                'attachment' => $data['attachment'] ?? null,
                'description' => $data['description'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => $status === 'paid' ? 'approved' : $status, // If paid, must be approved first
                'created_by' => $userId,
                'approved_by' => in_array($status, ['approved', 'paid']) ? $userId : null,
                'cash_shift_id' => $shiftId,
            ]);

            // If pending approval, integrate with ApprovalRequest center
            if ($expense->status === 'pending_approval') {
                ApprovalRequest::create([
                    'request_type' => 'expense_approval',
                    'reference_type' => Expense::class,
                    'reference_id' => $expense->id,
                    'requested_by' => $userId,
                    'status' => ApprovalStatus::PENDING,
                    'reason' => "Expense #{$expense->expense_number} - {$category->name} - Amount: " . number_format($amount, 2),
                    'requested_data' => $expense->toArray(),
                ]);
            }

            // If immediate payment was requested and allowed
            if ($status === 'paid') {
                $this->payExpense($expense, [
                    'account_id' => $data['account_id'] ?? null,
                    'payment_method_id' => $data['payment_method_id'] ?? null,
                ], $userId);
            }

            AuditService::log('create', 'expenses', $expense, null, $expense->toArray());

            return $expense->fresh();
        });
    }

    /**
     * Approve a pending expense.
     */
    public function approveExpense(Expense $expense, int $userId): Expense
    {
        return DB::transaction(function () use ($expense, $userId) {
            $lockedExpense = Expense::where('id', $expense->id)->lockForUpdate()->firstOrFail();

            if ($lockedExpense->isPaid()) {
                throw ValidationException::withMessages([
                    'status' => 'Expense is already paid and completed.',
                ]);
            }

            $lockedExpense->status = 'approved';
            $lockedExpense->approved_by = $userId;
            $lockedExpense->save();

            // Resolve ApprovalRequest if exists
            $req = ApprovalRequest::where('reference_type', Expense::class)
                ->where('reference_id', $lockedExpense->id)
                ->where('status', ApprovalStatus::PENDING)
                ->first();

            if ($req) {
                $req->update([
                    'status' => ApprovalStatus::APPROVED,
                    'approver_id' => $userId,
                ]);
            }

            AuditService::log('approve', 'expenses', $lockedExpense, null, ['status' => 'approved']);

            return $lockedExpense;
        });
    }

    /**
     * Pay an approved expense: Atomic account outflow with negative balance check & shift linkage.
     */
    public function payExpense(Expense $expense, array $data, int $userId): Expense
    {
        return DB::transaction(function () use ($expense, $data, $userId) {
            $lockedExpense = Expense::where('id', $expense->id)->lockForUpdate()->firstOrFail();

            if ($lockedExpense->isPaid()) {
                throw ValidationException::withMessages([
                    'status' => 'This expense has already been paid. Duplicate payment blocked.',
                ]);
            }

            $accountId = $data['account_id'] ?? $lockedExpense->account_id;
            if (!$accountId) {
                // If payment method provided, fall back to method's account
                $paymentMethodId = $data['payment_method_id'] ?? $lockedExpense->payment_method_id;
                if ($paymentMethodId) {
                    $pm = PaymentMethod::find($paymentMethodId);
                    $accountId = $pm?->account_id;
                }
            }

            if (!$accountId) {
                throw ValidationException::withMessages([
                    'account_id' => 'Please select a valid payment account for this expense disbursement.',
                ]);
            }

            $account = Account::where('id', $accountId)->lockForUpdate()->firstOrFail();
            if (!$account->is_active) {
                throw ValidationException::withMessages([
                    'account_id' => "Selected account '{$account->name}' is inactive.",
                ]);
            }

            $amount = (float) $lockedExpense->amount;
            $currentBal = (float) $account->current_balance;

            if (!$account->allow_negative && ($currentBal - $amount) < -0.0001) {
                throw ValidationException::withMessages([
                    'account_id' => "Insufficient balance in '{$account->name}'. Available: " . number_format($currentBal, 2) . ", Required: " . number_format($amount, 2) . ". Negative balance is prohibited.",
                ]);
            }

            $balanceAfter = round($currentBal - $amount, 2);
            $account->current_balance = $balanceAfter;
            $account->save();

            // Link payment method if provided
            $paymentMethodId = $data['payment_method_id'] ?? $lockedExpense->payment_method_id;

            // Link shift if cashier has an open shift
            $shiftId = $lockedExpense->cash_shift_id;
            if (!$shiftId) {
                $activeShift = CashShift::where('user_id', $userId)
                    ->where('status', 'open')
                    ->latest('opening_time')
                    ->first();
                $shiftId = $activeShift?->id;
            }

            $lockedExpense->account_id = $account->id;
            $lockedExpense->payment_method_id = $paymentMethodId;
            $lockedExpense->cash_shift_id = $shiftId;
            $lockedExpense->status = 'approved'; // Remains approved, marked paid by paid_at
            $lockedExpense->paid_at = now();
            $lockedExpense->approved_by = $lockedExpense->approved_by ?: $userId;
            $lockedExpense->save();

            // Record Account Outflow (Debit)
            AccountTransaction::create([
                'account_id' => $account->id,
                'transaction_type' => TransactionType::DEBIT,
                'amount' => $amount,
                'balance_after' => $balanceAfter,
                'reference_type' => Expense::class,
                'reference_id' => $lockedExpense->id,
                'description' => "Expense payment #{$lockedExpense->expense_number} - {$lockedExpense->category->name}",
                'transaction_date' => now(),
                'created_by' => $userId,
            ]);

            AuditService::log('payment', 'expenses', $lockedExpense, null, [
                'expense_id' => $lockedExpense->id,
                'account_id' => $account->id,
                'amount' => $amount,
                'balance_after' => $balanceAfter,
            ]);

            return $lockedExpense;
        });
    }

    /**
     * Update an expense (Only allowed if not yet paid).
     */
    public function updateExpense(Expense $expense, array $data, int $userId): Expense
    {
        return DB::transaction(function () use ($expense, $data, $userId) {
            $lockedExpense = Expense::where('id', $expense->id)->lockForUpdate()->firstOrFail();

            if ($lockedExpense->isPaid()) {
                throw ValidationException::withMessages([
                    'expense' => 'Paid expenses cannot be edited. Controlled financial history must remain intact.',
                ]);
            }

            $oldData = $lockedExpense->toArray();

            $amount = isset($data['amount']) ? round((float) $data['amount'], 2) : (float) $lockedExpense->amount;
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Expense amount must be greater than zero.',
                ]);
            }

            $lockedExpense->update([
                'expense_category_id' => $data['expense_category_id'] ?? $lockedExpense->expense_category_id,
                'account_id' => $data['account_id'] ?? $lockedExpense->account_id,
                'payment_method_id' => $data['payment_method_id'] ?? $lockedExpense->payment_method_id,
                'amount' => $amount,
                'expense_date' => $data['expense_date'] ?? $lockedExpense->expense_date,
                'reference_no' => $data['reference_no'] ?? $lockedExpense->reference_no,
                'description' => $data['description'] ?? $lockedExpense->description,
                'notes' => $data['notes'] ?? $lockedExpense->notes,
            ]);

            AuditService::log('update', 'expenses', $lockedExpense, $oldData, $lockedExpense->toArray());

            return $lockedExpense;
        });
    }

    /**
     * Delete expense (Only allowed if unpaid/draft).
     */
    public function deleteExpense(Expense $expense, int $userId): void
    {
        DB::transaction(function () use ($expense, $userId) {
            $lockedExpense = Expense::where('id', $expense->id)->lockForUpdate()->firstOrFail();

            if ($lockedExpense->isPaid()) {
                throw ValidationException::withMessages([
                    'expense' => 'Paid expenses cannot be deleted. Traceable financial records must be preserved.',
                ]);
            }

            // Remove pending approval request if any
            ApprovalRequest::where('reference_type', Expense::class)
                ->where('reference_id', $lockedExpense->id)
                ->delete();

            AuditService::log('delete', 'expenses', $lockedExpense, $lockedExpense->toArray(), null);

            $lockedExpense->delete();
        });
    }
}
