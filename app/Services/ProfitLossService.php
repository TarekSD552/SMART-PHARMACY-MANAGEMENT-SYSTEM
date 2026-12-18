<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\OtherIncome;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Refund;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ProfitLossService
{
    /**
     * Compute comprehensive, mathematically accurate Profit & Loss statement.
     * Uses historical batch unit cost (SaleItem.unit_cost) for true COGS (Requirement 51).
     * Sales return reversals accurately reverse original batch COGS (Requirement 52, 105).
     * Purchases are inventory assets, NOT direct expenses (Requirement 53).
     */
    public function calculateProfitAndLoss(Carbon $startDate, Carbon $endDate): array
    {
        $startStr = $startDate->clone()->startOfDay();
        $endStr = $endDate->clone()->endOfDay();

        // 1. Gross Sales Revenue (Completed sales only, excludes held/cancelled)
        $completedSalesQuery = Sale::whereIn('status', ['completed', SaleStatus::COMPLETED])
            ->whereBetween('sale_date', [$startStr, $endStr]);

        $grossSales = (float) (clone $completedSalesQuery)->sum('grand_total');

        // 2. Sales Returns in Period
        $salesReturnsQuery = SalesReturn::where('status', 'completed')
            ->whereBetween('return_date', [$startStr, $endStr]);

        $salesReturnAmount = (float) (clone $salesReturnsQuery)->sum('total_refund_amount');

        // Net Sales Revenue
        $netSales = max(0.00, round($grossSales - $salesReturnAmount, 2));

        // 3. Historical COGS: Sum of (SaleItem.quantity * SaleItem.unit_cost)
        // SaleItem.unit_cost is the exact purchase cost from the allocated batch at checkout time
        $saleIds = (clone $completedSalesQuery)->pluck('id');
        $originalCogs = (float) SaleItem::whereIn('sale_id', $saleIds)
            ->sum(DB::raw('quantity * unit_cost'));

        // 4. Sales Return COGS Reversal
        // When items are returned, we reverse the historical unit cost of returned quantity
        $returnIds = (clone $salesReturnsQuery)->pluck('id');
        $returnCogsReversal = 0.00;

        if ($returnIds->isNotEmpty()) {
            $returnItems = SalesReturnItem::with('saleItem')
                ->whereIn('sales_return_id', $returnIds)
                ->get();

            foreach ($returnItems as $rItem) {
                $unitCost = $rItem->saleItem ? (float) $rItem->saleItem->unit_cost : 0.00;
                $returnCogsReversal += round((float) $rItem->return_quantity * $unitCost, 2);
            }
        }

        $netCogs = max(0.00, round($originalCogs - $returnCogsReversal, 2));

        // 5. Gross Profit = Net Sales - Net COGS
        $grossProfit = round($netSales - $netCogs, 2);

        // 6. Other Income (Non-sales legitimate manual income)
        $otherIncome = (float) OtherIncome::whereDate('income_date', '>=', $startStr->toDateString())
            ->whereDate('income_date', '<=', $endStr->toDateString())
            ->sum('amount');

        // 7. Operating Expenses (Paid / Approved expenses only)
        $operatingExpenses = (float) Expense::whereIn('status', ['approved', 'paid'])
            ->where(function ($q) use ($startStr, $endStr) {
                $q->where(function ($sq) use ($startStr, $endStr) {
                    $sq->whereDate('expense_date', '>=', $startStr->toDateString())
                       ->whereDate('expense_date', '<=', $endStr->toDateString());
                })
                ->orWhereBetween('paid_at', [$startStr, $endStr]);
            })
            ->sum('amount');

        // 8. Net Operating Profit/Loss = Gross Profit + Other Income - Operating Expenses
        $netProfit = round($grossProfit + $otherIncome - $operatingExpenses, 2);

        // 9. Margin Percentages
        $grossMarginPct = $netSales > 0 ? round(($grossProfit / $netSales) * 100, 2) : 0.00;
        $netMarginPct = $netSales > 0 ? round(($netProfit / $netSales) * 100, 2) : 0.00;

        return [
            'period_start' => $startDate->format('Y-m-d'),
            'period_end' => $endDate->format('Y-m-d'),
            'gross_sales' => round($grossSales, 2),
            'sales_returns' => round($salesReturnAmount, 2),
            'net_sales' => $netSales,
            'original_cogs' => round($originalCogs, 2),
            'return_cogs_reversal' => round($returnCogsReversal, 2),
            'cogs' => $netCogs,
            'gross_profit' => $grossProfit,
            'other_income' => round($otherIncome, 2),
            'operating_expenses' => round($operatingExpenses, 2),
            'net_profit' => $netProfit,
            'gross_margin_percent' => $grossMarginPct,
            'net_margin_percent' => $netMarginPct,
        ];
    }

    /**
     * Daily Financial Summary using REAL transactional data (Requirement 46, 47, 48).
     * Clearly distinguishes Revenue vs Cash Collection and Purchase Value vs Supplier Payment.
     */
    public function getDailyFinancialSummary(Carbon $date): array
    {
        $start = $date->clone()->startOfDay();
        $end = $date->clone()->endOfDay();
        $dateStr = $date->toDateString();

        // 1. Sales & Revenue
        $completedSales = Sale::whereIn('status', ['completed', SaleStatus::COMPLETED])
            ->whereBetween('sale_date', [$start, $end]);

        $grossSales = (float) (clone $completedSales)->sum('grand_total');
        $salesReturns = (float) SalesReturn::where('status', 'completed')
            ->whereBetween('return_date', [$start, $end])
            ->sum('total_refund_amount');
        $netSales = max(0.00, round($grossSales - $salesReturns, 2));

        // Cash/Digital Payment Collections on sales
        $salesCollections = (float) SalePayment::whereBetween('payment_date', [$start, $end])->sum('amount');

        // Customer Dues Created & Collected
        $customerDueCreated = (float) (clone $completedSales)->sum('due_amount');
        $customerDueCollected = (float) CustomerPayment::whereBetween('payment_date', [$start, $end])->sum('amount');

        // 2. Purchases & Supplier Payments
        $purchases = (float) Purchase::whereIn('status', ['received', 'completed'])
            ->whereDate('purchase_date', $dateStr)
            ->sum('grand_total');
        $purchaseReturns = (float) PurchaseReturn::where('status', 'completed')
            ->whereDate('return_date', $dateStr)
            ->sum('total_amount');
        $supplierPayments = (float) SupplierPayment::whereBetween('payment_date', [$start, $end])->sum('amount');

        // 3. Other Inflow & Outflow
        $otherIncome = (float) OtherIncome::whereDate('income_date', $dateStr)->sum('amount');
        $operatingExpenses = (float) Expense::whereIn('status', ['approved', 'paid'])
            ->where(function ($q) use ($dateStr, $start, $end) {
                $q->whereDate('expense_date', $dateStr)
                  ->orWhereBetween('paid_at', [$start, $end]);
            })->sum('amount');

        $manualCashIn = (float) AccountTransaction::where('transaction_type', 'credit')
            ->where('reference_type', Account::class)
            ->whereBetween('transaction_date', [$start, $end])
            ->sum('amount');

        $manualCashOut = (float) AccountTransaction::where('transaction_type', 'debit')
            ->where('reference_type', Account::class)
            ->whereBetween('transaction_date', [$start, $end])
            ->sum('amount');

        $customerRefunds = (float) Refund::whereBetween('refund_date', [$start, $end])->sum('amount');

        // Net Cash Flow = Total Actual Inflows - Total Actual Outflows
        $totalInflow = round($salesCollections + $customerDueCollected + $otherIncome + $manualCashIn, 2);
        $totalOutflow = round($supplierPayments + $operatingExpenses + $customerRefunds + $manualCashOut, 2);
        $netCashFlow = round($totalInflow - $totalOutflow, 2);

        return [
            'date' => $dateStr,
            'gross_sales' => round($grossSales, 2),
            'sales_returns' => round($salesReturns, 2),
            'net_sales' => $netSales,
            'sales_collection' => round($salesCollections, 2),
            'customer_due_created' => round($customerDueCreated, 2),
            'customer_due_collected' => round($customerDueCollected, 2),
            'purchases' => round($purchases, 2),
            'purchase_returns' => round($purchaseReturns, 2),
            'supplier_payments' => round($supplierPayments, 2),
            'other_income' => round($otherIncome, 2),
            'operating_expenses' => round($operatingExpenses, 2),
            'manual_cash_in' => round($manualCashIn, 2),
            'manual_cash_out' => round($manualCashOut, 2),
            'customer_refunds' => round($customerRefunds, 2),
            'total_inflow' => $totalInflow,
            'total_outflow' => $totalOutflow,
            'net_cash_flow' => $netCashFlow,
        ];
    }

    /**
     * Breakdown collections and refunds by payment method (Requirement 24, 59).
     */
    public function getPaymentMethodSummary(Carbon $startDate, Carbon $endDate): array
    {
        $start = $startDate->clone()->startOfDay();
        $end = $endDate->clone()->endOfDay();

        $methods = PaymentMethod::all();
        $results = [];

        foreach ($methods as $method) {
            $saleCol = (float) SalePayment::where('payment_method_id', $method->id)
                ->whereBetween('payment_date', [$start, $end])
                ->sum('amount');

            $custCol = (float) CustomerPayment::where('payment_method_id', $method->id)
                ->whereBetween('payment_date', [$start, $end])
                ->sum('amount');

            $suppPay = (float) SupplierPayment::where('payment_method_id', $method->id)
                ->whereBetween('payment_date', [$start, $end])
                ->sum('amount');

            $refunds = (float) Refund::where('payment_method_id', $method->id)
                ->whereBetween('refund_date', [$start, $end])
                ->sum('amount');

            $totalIn = round($saleCol + $custCol, 2);
            $totalOut = round($suppPay + $refunds, 2);
            $netMovement = round($totalIn - $totalOut, 2);

            $results[] = [
                'method' => $method,
                'sale_collection' => round($saleCol, 2),
                'customer_collection' => round($custCol, 2),
                'total_collection' => $totalIn,
                'supplier_payment' => round($suppPay, 2),
                'refunds' => round($refunds, 2),
                'total_outflow' => $totalOut,
                'net_movement' => $netMovement,
            ];
        }

        return $results;
    }
}
