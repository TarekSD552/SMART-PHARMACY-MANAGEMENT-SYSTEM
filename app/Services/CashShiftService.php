<?php

namespace App\Services;

use App\Models\CashRegister;
use App\Models\CashShift;
use App\Models\CashShiftTransaction;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\SalePayment;
use App\Models\SupplierPayment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashShiftService
{
    /**
     * Open a new cash shift for a cashier and register.
     */
    public function openShift(array $data, int $userId): CashShift
    {
        return DB::transaction(function () use ($data, $userId) {
            $registerId = (int) $data['cash_register_id'];
            $cashierId = (int) ($data['user_id'] ?? $userId);
            $openingBalance = round((float) ($data['opening_balance'] ?? 0), 2);

            $register = CashRegister::findOrFail($registerId);
            if (!$register->is_active) {
                throw ValidationException::withMessages([
                    'cash_register_id' => "Cash register '{$register->name}' is inactive.",
                ]);
            }

            // Check if register already has an open shift
            $existingRegisterShift = CashShift::where('cash_register_id', $registerId)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if ($existingRegisterShift) {
                throw ValidationException::withMessages([
                    'cash_register_id' => "Cash register '{$register->name}' already has an active shift (#{$existingRegisterShift->id}) opened by {$existingRegisterShift->cashier->name}.",
                ]);
            }

            // Check if cashier already has an open shift anywhere
            $existingCashierShift = CashShift::where('user_id', $cashierId)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if ($existingCashierShift) {
                throw ValidationException::withMessages([
                    'user_id' => "Cashier already has an active shift (#{$existingCashierShift->id}) on register '{$existingCashierShift->register->name}'. Please close it first.",
                ]);
            }

            $shift = CashShift::create([
                'cash_register_id' => $registerId,
                'user_id' => $cashierId,
                'opening_balance' => $openingBalance,
                'opening_time' => now(),
                'status' => 'open',
                'notes' => $data['notes'] ?? null,
            ]);

            AuditService::log('shift_open', 'cash_shifts', $shift, null, $shift->toArray());

            return $shift;
        });
    }

    /**
     * Compute real-time shift expected cash breakdown from physical cash transactions ONLY.
     * Digital payments (bKash, Nagad, Card, Bank) are excluded from the physical cash drawer.
     */
    public function calculateShiftFinancials(CashShift $shift): array
    {
        $openingCash = (float) $shift->opening_balance;
        $openTime = $shift->opening_time;
        $closeTime = $shift->closing_time ?: now();

        // Find cash payment method IDs
        $cashMethodIds = PaymentMethod::where('type', 'cash')
            ->orWhere('slug', 'cash')
            ->pluck('id')
            ->toArray();

        // 1. Cash Sales collections linked to this shift OR within shift window for this cashier
        $cashSales = (float) SalePayment::whereIn('payment_method_id', $cashMethodIds)
            ->where(function ($q) use ($shift, $openTime, $closeTime) {
                $q->whereHas('sale', function ($sq) use ($shift) {
                    $sq->where('cash_shift_id', $shift->id);
                })->orWhere(function ($oq) use ($shift, $openTime, $closeTime) {
                    $oq->where('received_by', $shift->user_id)
                       ->whereBetween('payment_date', [$openTime, $closeTime])
                       ->whereHas('sale', function ($sq) {
                           $sq->whereNull('cash_shift_id');
                       });
                });
            })->sum('amount');

        // 2. Customer Cash Collections
        $cashCustomerCollections = (float) CustomerPayment::whereIn('payment_method_id', $cashMethodIds)
            ->where(function ($q) use ($shift, $openTime, $closeTime) {
                $q->where('cash_shift_id', $shift->id)
                  ->orWhere(function ($oq) use ($shift, $openTime, $closeTime) {
                      $oq->where('collected_by', $shift->user_id)
                         ->whereNull('cash_shift_id')
                         ->whereBetween('payment_date', [$openTime, $closeTime]);
                  });
            })->sum('amount');

        // 3. Shift Drawer Cash In (Safe drops / manual adjustments)
        $shiftCashIn = (float) CashShiftTransaction::where('cash_shift_id', $shift->id)
            ->where('type', 'cash_in')
            ->sum('amount');

        // 4. Cash Refunds (Customer return payouts)
        $cashRefunds = (float) Refund::whereIn('payment_method_id', $cashMethodIds)
            ->where(function ($q) use ($shift, $openTime, $closeTime) {
                $q->where('cash_shift_id', $shift->id)
                  ->orWhere(function ($oq) use ($shift, $openTime, $closeTime) {
                      $oq->where('processed_by', $shift->user_id)
                         ->whereNull('cash_shift_id')
                         ->whereBetween('refund_date', [$openTime, $closeTime]);
                  });
            })->sum('amount');

        // 5. Cash Expenses (Petty cash / cash paid out from drawer)
        $cashExpenses = (float) Expense::whereNotNull('paid_at')
            ->where(function ($q) use ($shift, $openTime, $closeTime, $cashMethodIds) {
                $q->where('cash_shift_id', $shift->id)
                  ->orWhere(function ($oq) use ($shift, $openTime, $closeTime) {
                      $oq->where('created_by', $shift->user_id)
                         ->whereNull('cash_shift_id')
                         ->whereBetween('paid_at', [$openTime, $closeTime]);
                  });
            })
            ->where(function ($q) use ($cashMethodIds) {
                $q->whereIn('payment_method_id', $cashMethodIds)
                  ->orWhereNull('payment_method_id');
            })
            ->sum('amount');

        // 6. Supplier Cash Payments from drawer
        $cashSupplierPayments = (float) SupplierPayment::whereIn('payment_method_id', $cashMethodIds)
            ->where(function ($q) use ($shift, $openTime, $closeTime) {
                $q->where('cash_shift_id', $shift->id)
                  ->orWhere(function ($oq) use ($shift, $openTime, $closeTime) {
                      $oq->where('paid_by', $shift->user_id)
                         ->whereNull('cash_shift_id')
                         ->whereBetween('payment_date', [$openTime, $closeTime]);
                  });
            })->sum('amount');

        // 7. Shift Drawer Cash Out
        $shiftCashOut = (float) CashShiftTransaction::where('cash_shift_id', $shift->id)
            ->where('type', 'cash_out')
            ->sum('amount');

        $totalCashInflow = round($cashSales + $cashCustomerCollections + $shiftCashIn, 2);
        $totalCashOutflow = round($cashRefunds + $cashExpenses + $cashSupplierPayments + $shiftCashOut, 2);

        $expectedCash = round($openingCash + $totalCashInflow - $totalCashOutflow, 2);

        return [
            'shift' => $shift,
            'opening_cash' => $openingCash,
            'cash_sales' => $cashSales,
            'customer_collections' => $cashCustomerCollections,
            'drawer_cash_in' => $shiftCashIn,
            'total_inflow' => $totalCashInflow,
            'cash_refunds' => $cashRefunds,
            'cash_expenses' => $cashExpenses,
            'supplier_payments' => $cashSupplierPayments,
            'drawer_cash_out' => $shiftCashOut,
            'total_outflow' => $totalCashOutflow,
            'expected_cash' => $expectedCash,
        ];
    }

    /**
     * Record Cash In / Cash Out directly to the shift drawer.
     */
    public function recordShiftTransaction(CashShift $shift, string $type, float $amount, string $reason, int $userId): CashShiftTransaction
    {
        return DB::transaction(function () use ($shift, $type, $amount, $reason, $userId) {
            $lockedShift = CashShift::where('id', $shift->id)->lockForUpdate()->firstOrFail();

            if (!$lockedShift->isOpen()) {
                throw ValidationException::withMessages([
                    'shift' => 'Cannot record drawer transactions on a closed shift.',
                ]);
            }

            if (!in_array($type, ['cash_in', 'cash_out'])) {
                throw ValidationException::withMessages([
                    'type' => 'Invalid shift transaction type.',
                ]);
            }

            $amount = round($amount, 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Amount must be greater than zero.',
                ]);
            }

            $tx = CashShiftTransaction::create([
                'cash_shift_id' => $lockedShift->id,
                'type' => $type,
                'amount' => $amount,
                'reason' => trim($reason),
                'created_by' => $userId,
                'created_at' => now(),
            ]);

            AuditService::log('shift_' . $type, 'cash_shift_transactions', $tx, null, $tx->toArray());

            return $tx;
        });
    }

    /**
     * Close a cash shift idempotently: calculate variance (shortage/excess) and mark shift closed.
     */
    public function closeShift(CashShift $shift, array $data, int $userId): CashShift
    {
        return DB::transaction(function () use ($shift, $data, $userId) {
            $lockedShift = CashShift::where('id', $shift->id)->lockForUpdate()->firstOrFail();

            // Double close protection (Requirement 43, 101)
            if ($lockedShift->isClosed()) {
                throw ValidationException::withMessages([
                    'status' => 'This shift has already been closed. Double-closing is strictly prohibited.',
                ]);
            }

            $actualCounted = round((float) ($data['actual_closing_balance'] ?? 0), 2);
            if ($actualCounted < 0) {
                throw ValidationException::withMessages([
                    'actual_closing_balance' => 'Actual cash counted cannot be negative.',
                ]);
            }

            $financials = $this->calculateShiftFinancials($lockedShift);
            $expectedCash = $financials['expected_cash'];

            // Variance: positive = excess, negative = shortage (Requirements 40, 41, 100)
            $difference = round($actualCounted - $expectedCash, 2);

            $lockedShift->update([
                'closing_time' => now(),
                'expected_closing_balance' => $expectedCash,
                'actual_closing_balance' => $actualCounted,
                'difference' => $difference,
                'status' => 'closed',
                'notes' => trim(($lockedShift->notes ? $lockedShift->notes . "\n" : '') . ($data['notes'] ?? '')),
            ]);

            AuditService::log('shift_close', 'cash_shifts', $lockedShift, null, [
                'shift_id' => $lockedShift->id,
                'expected' => $expectedCash,
                'actual' => $actualCounted,
                'variance' => $difference,
                'closed_by' => $userId,
            ]);

            return $lockedShift;
        });
    }
}
