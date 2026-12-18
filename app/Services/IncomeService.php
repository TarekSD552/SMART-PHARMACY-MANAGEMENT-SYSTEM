<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\IncomeCategory;
use App\Models\OtherIncome;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IncomeService
{
    /**
     * Record non-sales business income and credit the target account.
     */
    public function recordIncome(array $data, int $userId): OtherIncome
    {
        return DB::transaction(function () use ($data, $userId) {
            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Income amount must be greater than zero.',
                ]);
            }

            $category = IncomeCategory::findOrFail($data['income_category_id']);
            if (!$category->is_active) {
                throw ValidationException::withMessages([
                    'income_category_id' => "Income category '{$category->name}' is inactive.",
                ]);
            }

            $account = Account::where('id', $data['account_id'])->lockForUpdate()->firstOrFail();
            if (!$account->is_active) {
                throw ValidationException::withMessages([
                    'account_id' => "Selected account '{$account->name}' is inactive.",
                ]);
            }

            $incomeNumber = OtherIncome::generateIncomeNumber();
            $incomeDate = $data['income_date'] ?? now()->toDateString();
            $source = trim($data['source'] ?? $category->name);

            $income = OtherIncome::create([
                'income_number' => $incomeNumber,
                'income_category_id' => $category->id,
                'account_id' => $account->id,
                'amount' => $amount,
                'income_date' => $incomeDate,
                'source' => $source,
                'description' => $data['description'] ?? null,
                'created_by' => $userId,
            ]);

            // Update Account Balance & create AccountTransaction (Credit / Inflow)
            $balanceAfter = round((float) $account->current_balance + $amount, 2);
            $account->current_balance = $balanceAfter;
            $account->save();

            AccountTransaction::create([
                'account_id' => $account->id,
                'transaction_type' => TransactionType::CREDIT,
                'amount' => $amount,
                'balance_after' => $balanceAfter,
                'reference_type' => OtherIncome::class,
                'reference_id' => $income->id,
                'description' => "Other income #{$income->income_number} ({$source})",
                'transaction_date' => $incomeDate,
                'created_by' => $userId,
            ]);

            AuditService::log('create', 'other_incomes', $income, null, $income->toArray());

            return $income;
        });
    }
}
