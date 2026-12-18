<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\FundTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountService
{
    /**
     * Create an account with traceable OPENING_BALANCE transaction.
     */
    public function createAccount(array $data, int $userId): Account
    {
        return DB::transaction(function () use ($data, $userId) {
            $openingBalance = round((float) ($data['opening_balance'] ?? 0), 2);

            if (!empty($data['is_default'])) {
                Account::where('type', $data['type'])->update(['is_default' => false]);
            }

            $account = Account::create([
                'name' => trim($data['name']),
                'account_number' => $data['account_number'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'branch' => $data['branch'] ?? null,
                'type' => $data['type'],
                'opening_balance' => $openingBalance,
                'current_balance' => $openingBalance,
                'is_active' => $data['is_active'] ?? true,
                'is_default' => $data['is_default'] ?? false,
                'allow_negative' => $data['allow_negative'] ?? false,
                'description' => $data['description'] ?? null,
            ]);

            // Traceable OPENING_BALANCE transaction entry if opening balance > 0
            if ($openingBalance > 0) {
                AccountTransaction::create([
                    'account_id' => $account->id,
                    'transaction_type' => TransactionType::CREDIT,
                    'amount' => $openingBalance,
                    'balance_after' => $openingBalance,
                    'reference_type' => Account::class,
                    'reference_id' => $account->id,
                    'description' => 'Opening balance initialization',
                    'transaction_date' => now(),
                    'created_by' => $userId,
                ]);
            }

            AuditService::log('create', 'accounts', $account, null, $account->toArray());

            return $account;
        });
    }

    /**
     * Update an account's metadata. Protect opening balance from casual editing if transactions exist.
     */
    public function updateAccount(Account $account, array $data, int $userId): Account
    {
        return DB::transaction(function () use ($account, $data, $userId) {
            $lockedAccount = Account::where('id', $account->id)->lockForUpdate()->firstOrFail();
            $oldData = $lockedAccount->toArray();

            // Check if opening balance was altered
            if (isset($data['opening_balance'])) {
                $newOpening = round((float) $data['opening_balance'], 2);
                $oldOpening = round((float) $lockedAccount->opening_balance, 2);

                if ($newOpening !== $oldOpening) {
                    $hasActivity = AccountTransaction::where('account_id', $lockedAccount->id)
                        ->where(function ($q) use ($lockedAccount) {
                            $q->where('reference_type', '!=', Account::class)
                              ->orWhere('reference_id', '!=', $lockedAccount->id);
                        })->exists();

                    if ($hasActivity) {
                        throw ValidationException::withMessages([
                            'opening_balance' => 'Cannot modify opening balance directly because this account already has transactional activity. Use a controlled adjustment instead.',
                        ]);
                    }

                    // No outside activity: adjust current_balance delta
                    $diff = round($newOpening - $oldOpening, 2);
                    $lockedAccount->current_balance = round((float) $lockedAccount->current_balance + $diff, 2);
                    $lockedAccount->opening_balance = $newOpening;

                    // Update or create initial opening transaction
                    $openingTx = AccountTransaction::where('account_id', $lockedAccount->id)
                        ->where('reference_type', Account::class)
                        ->where('reference_id', $lockedAccount->id)
                        ->first();

                    if ($openingTx) {
                        $openingTx->update([
                            'amount' => $newOpening,
                            'balance_after' => $newOpening,
                        ]);
                    } elseif ($newOpening > 0) {
                        AccountTransaction::create([
                            'account_id' => $lockedAccount->id,
                            'transaction_type' => TransactionType::CREDIT,
                            'amount' => $newOpening,
                            'balance_after' => $newOpening,
                            'reference_type' => Account::class,
                            'reference_id' => $lockedAccount->id,
                            'description' => 'Opening balance initialization',
                            'transaction_date' => now(),
                            'created_by' => $userId,
                        ]);
                    }
                }
            }

            if (!empty($data['is_default']) && !$lockedAccount->is_default) {
                Account::where('type', $data['type'] ?? $lockedAccount->type)->update(['is_default' => false]);
            }

            $lockedAccount->update([
                'name' => trim($data['name'] ?? $lockedAccount->name),
                'account_number' => $data['account_number'] ?? $lockedAccount->account_number,
                'bank_name' => $data['bank_name'] ?? $lockedAccount->bank_name,
                'branch' => $data['branch'] ?? $lockedAccount->branch,
                'type' => $data['type'] ?? $lockedAccount->type,
                'is_active' => $data['is_active'] ?? $lockedAccount->is_active,
                'is_default' => $data['is_default'] ?? $lockedAccount->is_default,
                'allow_negative' => $data['allow_negative'] ?? $lockedAccount->allow_negative,
                'description' => $data['description'] ?? $lockedAccount->description,
            ]);

            AuditService::log('update', 'accounts', $lockedAccount, $oldData, $lockedAccount->toArray());

            return $lockedAccount;
        });
    }

    /**
     * Record controlled Cash In / Owner Capital Injection.
     */
    public function recordCashIn(Account $account, array $data, int $userId): AccountTransaction
    {
        return DB::transaction(function () use ($account, $data, $userId) {
            $lockedAccount = Account::where('id', $account->id)->lockForUpdate()->firstOrFail();

            if (!$lockedAccount->is_active) {
                throw ValidationException::withMessages([
                    'account_id' => "Account '{$lockedAccount->name}' is inactive.",
                ]);
            }

            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Amount must be greater than zero.',
                ]);
            }

            $newBalance = round((float) $lockedAccount->current_balance + $amount, 2);
            $lockedAccount->current_balance = $newBalance;
            $lockedAccount->save();

            $date = !empty($data['date']) ? $data['date'] : now();
            $reason = trim($data['reason'] ?? 'Cash In / Capital Injection');
            $ref = $data['reference'] ?? null;
            $notes = $data['notes'] ?? null;
            $desc = $reason . ($ref ? " (Ref: {$ref})" : '') . ($notes ? " - {$notes}" : '');

            $tx = AccountTransaction::create([
                'account_id' => $lockedAccount->id,
                'transaction_type' => TransactionType::CREDIT,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'reference_type' => Account::class,
                'reference_id' => $lockedAccount->id,
                'description' => $desc,
                'transaction_date' => $date,
                'created_by' => $userId,
            ]);

            AuditService::log('cash_in', 'accounts', $tx, null, [
                'account_id' => $lockedAccount->id,
                'amount' => $amount,
                'reason' => $reason,
            ]);

            return $tx;
        });
    }

    /**
     * Record controlled Cash Out / Owner Withdrawal with concurrency lock & negative balance guard.
     */
    public function recordCashOut(Account $account, array $data, int $userId): AccountTransaction
    {
        return DB::transaction(function () use ($account, $data, $userId) {
            $lockedAccount = Account::where('id', $account->id)->lockForUpdate()->firstOrFail();

            if (!$lockedAccount->is_active) {
                throw ValidationException::withMessages([
                    'account_id' => "Account '{$lockedAccount->name}' is inactive.",
                ]);
            }

            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Amount must be greater than zero.',
                ]);
            }

            $currentBal = (float) $lockedAccount->current_balance;
            if (!$lockedAccount->allow_negative && ($currentBal - $amount) < -0.0001) {
                throw ValidationException::withMessages([
                    'amount' => "Insufficient account balance! Available: " . number_format($currentBal, 2) . ", Requested: " . number_format($amount, 2) . ". Negative balance is prohibited for this account.",
                ]);
            }

            $newBalance = round($currentBal - $amount, 2);
            $lockedAccount->current_balance = $newBalance;
            $lockedAccount->save();

            $date = !empty($data['date']) ? $data['date'] : now();
            $reason = trim($data['reason'] ?? 'Cash Out / Owner Withdrawal');
            $ref = $data['reference'] ?? null;
            $notes = $data['notes'] ?? null;
            $desc = $reason . ($ref ? " (Ref: {$ref})" : '') . ($notes ? " - {$notes}" : '');

            $tx = AccountTransaction::create([
                'account_id' => $lockedAccount->id,
                'transaction_type' => TransactionType::DEBIT,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'reference_type' => Account::class,
                'reference_id' => $lockedAccount->id,
                'description' => $desc,
                'transaction_date' => $date,
                'created_by' => $userId,
            ]);

            AuditService::log('cash_out', 'accounts', $tx, null, [
                'account_id' => $lockedAccount->id,
                'amount' => $amount,
                'reason' => $reason,
            ]);

            return $tx;
        });
    }

    /**
     * Inter-account Fund Transfer (Atomic dual transaction with optional fee).
     */
    public function transferFunds(array $data, int $userId): FundTransfer
    {
        return DB::transaction(function () use ($data, $userId) {
            $fromAccountId = (int) $data['from_account_id'];
            $toAccountId = (int) $data['to_account_id'];

            if ($fromAccountId === $toAccountId) {
                throw ValidationException::withMessages([
                    'to_account_id' => 'Destination account must be different from source account.',
                ]);
            }

            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Transfer amount must be greater than zero.',
                ]);
            }

            $fee = round((float) ($data['transfer_fee'] ?? 0), 2);
            if ($fee < 0) {
                $fee = 0.00;
            }

            $totalSourceDeduction = round($amount + $fee, 2);

            // Row locking in ordered IDs to avoid deadlocks
            $firstId = min($fromAccountId, $toAccountId);
            $secondId = max($fromAccountId, $toAccountId);

            Account::where('id', $firstId)->lockForUpdate()->firstOrFail();
            Account::where('id', $secondId)->lockForUpdate()->firstOrFail();

            $fromAccount = Account::findOrFail($fromAccountId);
            $toAccount = Account::findOrFail($toAccountId);

            if (!$fromAccount->is_active) {
                throw ValidationException::withMessages([
                    'from_account_id' => "Source account '{$fromAccount->name}' is inactive.",
                ]);
            }
            if (!$toAccount->is_active) {
                throw ValidationException::withMessages([
                    'to_account_id' => "Destination account '{$toAccount->name}' is inactive.",
                ]);
            }

            $fromBal = (float) $fromAccount->current_balance;
            if (!$fromAccount->allow_negative && ($fromBal - $totalSourceDeduction) < -0.0001) {
                throw ValidationException::withMessages([
                    'amount' => "Insufficient balance in '{$fromAccount->name}'. Available: " . number_format($fromBal, 2) . ", Required (Amount + Fee): " . number_format($totalSourceDeduction, 2) . ".",
                ]);
            }

            // Create FundTransfer master record
            $transferNumber = FundTransfer::generateTransferNumber();
            $transferDate = !empty($data['transfer_date']) ? $data['transfer_date'] : now()->toDateString();

            $transfer = FundTransfer::create([
                'transfer_number' => $transferNumber,
                'from_account_id' => $fromAccount->id,
                'to_account_id' => $toAccount->id,
                'amount' => $amount,
                'transfer_fee' => $fee,
                'transfer_date' => $transferDate,
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            // 1. Debit Source Account (Outflow)
            $fromNewBal = round($fromBal - $totalSourceDeduction, 2);
            $fromAccount->current_balance = $fromNewBal;
            $fromAccount->save();

            AccountTransaction::create([
                'account_id' => $fromAccount->id,
                'transaction_type' => TransactionType::DEBIT,
                'amount' => $amount,
                'balance_after' => round($fromBal - $amount, 2),
                'reference_type' => FundTransfer::class,
                'reference_id' => $transfer->id,
                'description' => "Transfer to {$toAccount->name} (Ref: {$transfer->transfer_number})",
                'transaction_date' => $transferDate,
                'created_by' => $userId,
            ]);

            if ($fee > 0) {
                AccountTransaction::create([
                    'account_id' => $fromAccount->id,
                    'transaction_type' => TransactionType::DEBIT,
                    'amount' => $fee,
                    'balance_after' => $fromNewBal,
                    'reference_type' => FundTransfer::class,
                    'reference_id' => $transfer->id,
                    'description' => "Transfer fee for {$transfer->transfer_number}",
                    'transaction_date' => $transferDate,
                    'created_by' => $userId,
                ]);
            }

            // 2. Credit Destination Account (Inflow)
            $toBal = (float) $toAccount->current_balance;
            $toNewBal = round($toBal + $amount, 2);
            $toAccount->current_balance = $toNewBal;
            $toAccount->save();

            AccountTransaction::create([
                'account_id' => $toAccount->id,
                'transaction_type' => TransactionType::CREDIT,
                'amount' => $amount,
                'balance_after' => $toNewBal,
                'reference_type' => FundTransfer::class,
                'reference_id' => $transfer->id,
                'description' => "Transfer from {$fromAccount->name} (Ref: {$transfer->transfer_number})",
                'transaction_date' => $transferDate,
                'created_by' => $userId,
            ]);

            AuditService::log('transfer', 'fund_transfers', $transfer, null, $transfer->toArray());

            return $transfer;
        });
    }

    /**
     * Account balance reconciliation checker (Requirement 60, 107).
     * Formula: Opening Balance + Total Credits (Inflow) - Total Debits (Outflow) = Expected Balance
     */
    public function verifyAccountBalance(Account $account): array
    {
        $opening = (float) $account->opening_balance;

        // Sum non-opening credits and debits to avoid double counting opening balance
        $credits = (float) AccountTransaction::where('account_id', $account->id)
            ->where('transaction_type', TransactionType::CREDIT)
            ->where(function ($q) use ($account) {
                $q->where('reference_type', '!=', Account::class)
                  ->orWhere('reference_id', '!=', $account->id);
            })->sum('amount');

        $debits = (float) AccountTransaction::where('account_id', $account->id)
            ->where('transaction_type', TransactionType::DEBIT)
            ->sum('amount');

        $expected = round($opening + $credits - $debits, 2);
        $actual = round((float) $account->current_balance, 2);
        $variance = round($actual - $expected, 2);

        return [
            'account' => $account,
            'opening_balance' => $opening,
            'total_inflow' => $credits,
            'total_outflow' => $debits,
            'expected_balance' => $expected,
            'actual_balance' => $actual,
            'variance' => $variance,
            'is_consistent' => abs($variance) < 0.005,
        ];
    }
}
