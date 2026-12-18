<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Services\CustomerLedgerService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReceivableController extends Controller
{
    protected CustomerLedgerService $customerLedgerService;

    public function __construct(CustomerLedgerService $customerLedgerService)
    {
        $this->customerLedgerService = $customerLedgerService;
    }

    public function index(Request $request)
    {
        $query = Customer::where('status', 'active');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->orWhere('customer_code', 'like', "%{$s}%");
            });
        }

        $allCustomers = $query->get();

        // Calculate aging and outstanding dues from verified sales ledger
        $customersWithDue = [];
        $totalReceivable = 0.00;
        $totalAging = [
            'current' => 0.00,
            '1_30' => 0.00,
            '31_60' => 0.00,
            '61_90' => 0.00,
            '90_plus' => 0.00,
        ];

        $now = Carbon::now();

        foreach ($allCustomers as $customer) {
            $due = $customer->outstanding_due;
            if ($due <= 0.0001 && !$request->filled('show_zero')) {
                continue;
            }

            $totalReceivable += $due;

            // Compute aging buckets based on unpaid sales invoice dates
            $aging = [
                'current' => 0.00,
                '1_30' => 0.00,
                '31_60' => 0.00,
                '61_90' => 0.00,
                '90_plus' => 0.00,
            ];

            $unpaidSales = $customer->sales()
                ->whereIn('status', ['completed', 'partially_paid'])
                ->where('due_amount', '>', 0)
                ->get();

            if ($unpaidSales->isNotEmpty()) {
                foreach ($unpaidSales as $sale) {
                    $saleDue = (float) $sale->due_amount;
                    $ageDays = $sale->sale_date ? $sale->sale_date->diffInDays($now) : 0;

                    if ($ageDays <= 0) {
                        $aging['current'] += $saleDue;
                        $totalAging['current'] += $saleDue;
                    } elseif ($ageDays <= 30) {
                        $aging['1_30'] += $saleDue;
                        $totalAging['1_30'] += $saleDue;
                    } elseif ($ageDays <= 60) {
                        $aging['31_60'] += $saleDue;
                        $totalAging['31_60'] += $saleDue;
                    } elseif ($ageDays <= 90) {
                        $aging['61_90'] += $saleDue;
                        $totalAging['61_90'] += $saleDue;
                    } else {
                        $aging['90_plus'] += $saleDue;
                        $totalAging['90_plus'] += $saleDue;
                    }
                }
            } else {
                // Initial customer opening balance aging (counted in 90_plus)
                $aging['90_plus'] += $due;
                $totalAging['90_plus'] += $due;
            }

            $customer->computed_aging = $aging;
            $customersWithDue[] = $customer;
        }

        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('finance.receivables.index', compact('customersWithDue', 'totalReceivable', 'totalAging', 'paymentMethods'));
    }

    public function show(Customer $customer)
    {
        $ledger = $this->customerLedgerService->getCustomerLedger($customer);
        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('finance.receivables.show', compact('customer', 'ledger', 'paymentMethods'));
    }
}
