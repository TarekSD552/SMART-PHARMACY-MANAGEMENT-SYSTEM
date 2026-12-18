<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\PurchaseStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierPaymentService
{
    /**
     * Record a verified supplier payment with account transaction integration and balance locking.
     */
    public function recordPayment(array $data, int $userId): SupplierPayment
    {
        $amount = round((float) $data['amount'], 2);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount must be strictly greater than 0.00.',
            ]);
        }

        return DB::transaction(function () use ($data, $amount, $userId) {
            $supplier = Supplier::where('id', $data['supplier_id'])->lockForUpdate()->firstOrFail();

            $purchase = null;
            if (!empty($data['purchase_id'])) {
                $purchase = Purchase::where('id', $data['purchase_id'])->lockForUpdate()->firstOrFail();

                if ($purchase->supplier_id !== $supplier->id) {
                    throw ValidationException::withMessages([
                        'purchase_id' => 'The selected purchase does not belong to the selected supplier.',
                    ]);
                }

                if (!$purchase->isReceived()) {
                    throw ValidationException::withMessages([
                        'purchase_id' => 'Cannot record payment for a purchase that has not been received/confirmed.',
                    ]);
                }

                // Prevent overpayment on this specific purchase
                if ($amount > (float) $purchase->due_amount) {
                    throw ValidationException::withMessages([
                        'amount' => "Payment amount ($" . number_format($amount, 2) . ") exceeds outstanding purchase due ($" . number_format($purchase->due_amount, 2) . ").",
                    ]);
                }
            } else {
                // If paying against supplier general payable, prevent overpayment beyond outstanding due
                $outstandingDue = $supplier->outstanding_due;
                if ($amount > $outstandingDue) {
                    throw ValidationException::withMessages([
                        'amount' => "Payment amount ($" . number_format($amount, 2) . ") exceeds total outstanding supplier payable ($" . number_format($outstandingDue, 2) . "). Advance payments are not permitted.",
                    ]);
                }
            }

            // Validate payment method
            $paymentMethod = PaymentMethod::findOrFail($data['payment_method_id']);
            $accountId = $data['account_id'] ?? $paymentMethod->account_id;

            $account = null;
            if ($accountId) {
                $account = Account::where('id', $accountId)->lockForUpdate()->first();
            }

            $paymentDate = !empty($data['payment_date']) ? Carbon::parse($data['payment_date']) : now();
            $paymentNumber = SupplierPayment::generatePaymentNumber();

            $activeShift = \App\Models\CashShift::where('user_id', $userId)
                ->where('status', 'open')
                ->latest('opening_time')
                ->first();

            // 1. Create Supplier Payment record
            $payment = SupplierPayment::create([
                'payment_number' => $paymentNumber,
                'supplier_id' => $supplier->id,
                'purchase_id' => $purchase?->id,
                'payment_method_id' => $paymentMethod->id,
                'account_id' => $account?->id,
                'amount' => $amount,
                'payment_date' => $paymentDate,
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'paid_by' => $userId,
                'cash_shift_id' => $activeShift?->id,
            ]);

            // 2. Financial Account Debit Transaction Integration
            if ($account) {
                $balanceAfter = round((float) $account->current_balance - $amount, 2);

                AccountTransaction::create([
                    'account_id' => $account->id,
                    'transaction_type' => TransactionType::DEBIT, // Debit represents outflow
                    'amount' => $amount,
                    'balance_after' => $balanceAfter,
                    'reference_type' => SupplierPayment::class,
                    'reference_id' => $payment->id,
                    'description' => "Supplier payment {$payment->payment_number} to {$supplier->company_name}" . ($purchase ? " for Purchase #{$purchase->purchase_number}" : ""),
                    'transaction_date' => $paymentDate,
                    'created_by' => $userId,
                ]);

                $account->current_balance = $balanceAfter;
                $account->save();
            }

            // 3. Update Purchase financials if linked
            if ($purchase) {
                $newPaid = round((float) $purchase->paid_amount + $amount, 2);
                $newDue = round((float) $purchase->grand_total - $newPaid, 2);

                $purchase->paid_amount = $newPaid;
                $purchase->due_amount = max(0.00, $newDue);
                $purchase->payment_status = $purchase->due_amount <= 0.0001
                    ? PaymentStatus::PAID
                    : PaymentStatus::PARTIALLY_PAID;
                $purchase->save();
            }

            // 4. Audit Log
            AuditService::log('create', 'suppliers', $payment, null, $payment->toArray());

            return $payment;
        });
    }

    /**
     * Build an immutable chronological transaction ledger with running balance for a supplier.
     */
    public function getSupplierLedger(Supplier $supplier): array
    {
        $entries = [];

        // 1. Initial Opening Balance
        $openingBalance = (float) $supplier->opening_balance;
        if ($openingBalance > 0) {
            $entries[] = [
                'date' => $supplier->created_at ? $supplier->created_at->format('Y-m-d') : 'Initial',
                'raw_date' => $supplier->created_at ?? Carbon::create(2000, 1, 1),
                'type' => 'Opening Balance',
                'reference' => 'OPENING-BAL',
                'description' => 'Initial supplier opening payable balance',
                'debit' => 0.00,
                'credit' => $openingBalance,
                'purchase' => null,
                'payment' => null,
            ];
        }

        // 2. Inbound Purchases (Credit: Increases what pharmacy owes to supplier)
        $purchases = $supplier->purchases()
            ->whereIn('status', [PurchaseStatus::RECEIVED, PurchaseStatus::COMPLETED, 'received', 'completed'])
            ->get();

        foreach ($purchases as $p) {
            $entries[] = [
                'date' => $p->purchase_date->format('Y-m-d'),
                'raw_date' => $p->purchase_date->startOfDay(),
                'type' => 'Purchase',
                'reference' => $p->purchase_number,
                'description' => "Inbound stock procurement invoice #{$p->invoice_number}",
                'debit' => 0.00,
                'credit' => (float) $p->grand_total,
                'purchase' => $p,
                'payment' => null,
            ];
        }

        // 3. Supplier Payments (Debit: Decreases what pharmacy owes to supplier)
        $payments = $supplier->payments()->with(['paymentMethod', 'account'])->get();
        foreach ($payments as $pay) {
            $entries[] = [
                'date' => $pay->payment_date->format('Y-m-d'),
                'raw_date' => $pay->payment_date,
                'type' => 'Payment',
                'reference' => $pay->payment_number,
                'description' => "Payment via " . ($pay->paymentMethod->name ?? 'Method') . ($pay->reference_no ? " (Ref: {$pay->reference_no})" : ""),
                'debit' => (float) $pay->amount,
                'credit' => 0.00,
                'purchase' => $pay->purchase,
                'payment' => $pay,
            ];
        }

        // 4. Purchase Returns (Debit: Returns decrease what pharmacy owes to supplier)
        $purchaseReturns = \App\Models\PurchaseReturn::where('supplier_id', $supplier->id)
            ->where('status', 'completed')
            ->with(['refunds.paymentMethod', 'purchase'])
            ->get();

        foreach ($purchaseReturns as $pr) {
            $entries[] = [
                'date' => $pr->return_date->format('Y-m-d'),
                'raw_date' => $pr->return_date->startOfDay(),
                'type' => 'Purchase Return',
                'reference' => $pr->return_number,
                'description' => "Purchase Return #{$pr->return_number}" . ($pr->purchase ? " for Purchase #{$pr->purchase->purchase_number}" : ""),
                'debit' => (float) $pr->total_amount,
                'credit' => 0.00,
                'purchase' => $pr->purchase,
                'payment' => null,
            ];

            // Supplier refunds (Credit: money received back into pharmacy accounts)
            foreach ($pr->refunds as $sRef) {
                $entries[] = [
                    'date' => $sRef->refund_date->format('Y-m-d'),
                    'raw_date' => $sRef->refund_date,
                    'type' => 'Supplier Refund',
                    'reference' => $sRef->refund_number,
                    'description' => "Received refund for Purchase Return #{$pr->return_number} via " . ($sRef->paymentMethod->name ?? 'Cash'),
                    'debit' => 0.00,
                    'credit' => (float) $sRef->amount,
                    'purchase' => $pr->purchase,
                    'payment' => null,
                ];
            }
        }

        // Sort entries by date ascending
        usort($entries, function ($a, $b) {
            return $a['raw_date'] <=> $b['raw_date'];
        });

        // Compute running balance
        $runningBalance = 0.00;
        foreach ($entries as &$entry) {
            $runningBalance += ($entry['credit'] - $entry['debit']);
            $entry['balance'] = round($runningBalance, 2);
        }
        unset($entry);

        return $entries;
    }
}
