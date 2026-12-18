<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\PaymentMethod;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerLedgerService
{
    /**
     * Record a customer receivable / due collection payment.
     */
    public function recordPayment(array $data, int $userId): CustomerPayment
    {
        $amount = round((float) $data['amount'], 2);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount must be strictly greater than 0.00.',
            ]);
        }

        return DB::transaction(function () use ($data, $amount, $userId) {
            $customer = Customer::where('id', $data['customer_id'])->lockForUpdate()->firstOrFail();

            if ($customer->status !== 'active') {
                throw ValidationException::withMessages([
                    'customer_id' => "Customer '{$customer->name}' is inactive. Cannot record payments.",
                ]);
            }

            $sale = null;
            if (!empty($data['sale_id'])) {
                $sale = Sale::where('id', $data['sale_id'])->lockForUpdate()->firstOrFail();

                if ($sale->customer_id !== $customer->id) {
                    throw ValidationException::withMessages([
                        'sale_id' => 'The selected sale invoice does not belong to this customer.',
                    ]);
                }

                if (!$sale->isCompleted()) {
                    throw ValidationException::withMessages([
                        'sale_id' => 'Cannot collect due on an unconfirmed or cancelled sale.',
                    ]);
                }

                if ($amount > (float) $sale->due_amount) {
                    throw ValidationException::withMessages([
                        'amount' => "Payment amount (" . number_format($amount, 2) . ") exceeds outstanding invoice due (" . number_format($sale->due_amount, 2) . ").",
                    ]);
                }
            } else {
                // If paying against general customer receivable, prevent over-collection
                $outstandingDue = $customer->outstanding_due;
                if ($amount > $outstandingDue) {
                    throw ValidationException::withMessages([
                        'amount' => "Payment amount (" . number_format($amount, 2) . ") exceeds total outstanding customer due (" . number_format($outstandingDue, 2) . "). Over-collection / advance is not permitted.",
                    ]);
                }
            }

            // Validate Payment Method
            $paymentMethod = PaymentMethod::findOrFail($data['payment_method_id']);
            $accountId = $data['account_id'] ?? $paymentMethod->account_id;

            $account = null;
            if ($accountId) {
                $account = Account::where('id', $accountId)->lockForUpdate()->first();
            }

            $paymentDate = !empty($data['payment_date']) ? Carbon::parse($data['payment_date']) : now();
            $paymentNumber = CustomerPayment::generatePaymentNumber();

            $activeShift = \App\Models\CashShift::where('user_id', $userId)
                ->where('status', 'open')
                ->latest('opening_time')
                ->first();

            // 1. Create CustomerPayment record
            $payment = CustomerPayment::create([
                'payment_number' => $paymentNumber,
                'customer_id' => $customer->id,
                'sale_id' => $sale?->id,
                'payment_method_id' => $paymentMethod->id,
                'account_id' => $account?->id,
                'amount' => $amount,
                'payment_date' => $paymentDate,
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'collected_by' => $userId,
                'cash_shift_id' => $activeShift?->id,
            ]);

            // 2. Financial Account Transaction Integration (Inflow = Credit)
            if ($account) {
                $balanceAfter = round((float) $account->current_balance + $amount, 2);

                AccountTransaction::create([
                    'account_id' => $account->id,
                    'transaction_type' => TransactionType::CREDIT, // Credit represents inflow
                    'amount' => $amount,
                    'balance_after' => $balanceAfter,
                    'reference_type' => CustomerPayment::class,
                    'reference_id' => $payment->id,
                    'description' => "Customer due collection {$payment->payment_number} from {$customer->name}" . ($sale ? " for Invoice #{$sale->invoice_number}" : ""),
                    'transaction_date' => $paymentDate,
                    'created_by' => $userId,
                ]);

                $account->current_balance = $balanceAfter;
                $account->save();
            }

            // 3. Update Sale financials if linked directly to a sale
            if ($sale) {
                $newPaid = round((float) $sale->paid_amount + $amount, 2);
                $newDue = round((float) $sale->grand_total - $newPaid, 2);

                $sale->paid_amount = $newPaid;
                $sale->due_amount = max(0.00, $newDue);
                $sale->payment_status = $sale->due_amount <= 0.0001
                    ? PaymentStatus::PAID
                    : PaymentStatus::PARTIALLY_PAID;
                $sale->save();
            }

            // 4. Audit Log
            AuditService::log('create', 'customers', $payment, null, $payment->toArray());

            return $payment;
        });
    }

    /**
     * Build an immutable chronological transaction ledger with running balance for a customer.
     */
    public function getCustomerLedger(Customer $customer): array
    {
        $entries = [];

        // 1. Initial Opening Balance (Debit: Customer owes the pharmacy)
        $openingBalance = (float) $customer->opening_balance;
        if ($openingBalance > 0) {
            $entries[] = [
                'date' => $customer->created_at ? $customer->created_at->format('Y-m-d') : 'Initial',
                'raw_date' => $customer->created_at ?? Carbon::create(2000, 1, 1),
                'type' => 'Opening Balance',
                'reference' => 'OPENING-BAL',
                'description' => 'Initial customer opening receivable balance',
                'debit' => $openingBalance,
                'credit' => 0.00,
                'sale' => null,
                'payment' => null,
            ];
        }

        // 2. Sales (Debit: Increases customer receivable)
        $sales = $customer->sales()
            ->whereIn('status', [SaleStatus::COMPLETED, 'completed'])
            ->get();

        foreach ($sales as $sale) {
            $entries[] = [
                'date' => $sale->sale_date->format('Y-m-d'),
                'raw_date' => $sale->sale_date,
                'type' => 'Sale Invoice',
                'reference' => $sale->invoice_number,
                'description' => "POS Sales Invoice #{$sale->invoice_number}",
                'debit' => (float) $sale->grand_total,
                'credit' => 0.00,
                'sale' => $sale,
                'payment' => null,
            ];

            // If POS payment was collected during sale checkout
            foreach ($sale->payments as $salePayment) {
                $entries[] = [
                    'date' => $salePayment->payment_date->format('Y-m-d'),
                    'raw_date' => $salePayment->payment_date,
                    'type' => 'POS Payment',
                    'reference' => "POS-PAY-{$salePayment->id}",
                    'description' => "POS payment for Invoice #{$sale->invoice_number} via " . ($salePayment->paymentMethod->name ?? 'Cash'),
                    'debit' => 0.00,
                    'credit' => (float) $salePayment->amount,
                    'sale' => $sale,
                    'payment' => null,
                ];
            }
        }

        // 3. Customer Payments (Credit: Due collections that decrease receivable)
        $payments = $customer->payments()->with(['paymentMethod', 'account'])->get();
        foreach ($payments as $pay) {
            $entries[] = [
                'date' => $pay->payment_date->format('Y-m-d'),
                'raw_date' => $pay->payment_date,
                'type' => 'Due Collection',
                'reference' => $pay->payment_number,
                'description' => "Due collection via " . ($pay->paymentMethod->name ?? 'Method') . ($pay->reference_no ? " (Ref: {$pay->reference_no})" : ""),
                'debit' => 0.00,
                'credit' => (float) $pay->amount,
                'sale' => $pay->sale,
                'payment' => $pay,
            ];
        }

        // 4. Sales Returns (Credit: Returns reduce receivable)
        $returns = \App\Models\SalesReturn::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->with(['refunds.paymentMethod', 'sale'])
            ->get();

        foreach ($returns as $ret) {
            $entries[] = [
                'date' => $ret->return_date->format('Y-m-d'),
                'raw_date' => $ret->return_date,
                'type' => 'Sales Return',
                'reference' => $ret->return_number,
                'description' => "Sales Return #{$ret->return_number}" . ($ret->sale ? " for Invoice #{$ret->sale->invoice_number}" : ""),
                'debit' => 0.00,
                'credit' => (float) $ret->total_refund_amount,
                'sale' => $ret->sale,
                'payment' => null,
            ];

            // If cash/digital refund was disbursed back to customer, debit restores receivable
            foreach ($ret->refunds as $ref) {
                $entries[] = [
                    'date' => $ref->refund_date->format('Y-m-d'),
                    'raw_date' => $ref->refund_date,
                    'type' => 'Customer Refund',
                    'reference' => "REF-{$ref->id}",
                    'description' => "Disbursed refund for Return #{$ret->return_number} via " . ($ref->paymentMethod->name ?? 'Cash'),
                    'debit' => (float) $ref->amount,
                    'credit' => 0.00,
                    'sale' => $ret->sale,
                    'payment' => null,
                ];
            }
        }

        // Sort entries by chronological date ascending
        usort($entries, function ($a, $b) {
            return $a['raw_date'] <=> $b['raw_date'];
        });

        // Compute running balance (Debit increases balance, Credit reduces balance)
        $runningBalance = 0.00;
        foreach ($entries as &$entry) {
            $runningBalance += ($entry['debit'] - $entry['credit']);
            $entry['balance'] = round($runningBalance, 2);
        }
        unset($entry);

        return $entries;
    }
}
