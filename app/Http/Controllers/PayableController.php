<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\SupplierPaymentService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PayableController extends Controller
{
    protected SupplierPaymentService $supplierPaymentService;

    public function __construct(SupplierPaymentService $supplierPaymentService)
    {
        $this->supplierPaymentService = $supplierPaymentService;
    }

    public function index(Request $request)
    {
        $query = Supplier::where('status', 'active');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('company_name', 'like', "%{$s}%")
                  ->orWhere('supplier_code', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        $allSuppliers = $query->get();

        $suppliersWithDue = [];
        $totalPayable = 0.00;
        $totalAging = [
            'current' => 0.00,
            '1_30' => 0.00,
            '31_60' => 0.00,
            '61_90' => 0.00,
            '90_plus' => 0.00,
        ];

        $now = Carbon::now();

        foreach ($allSuppliers as $supplier) {
            $due = $supplier->outstanding_due;
            if ($due <= 0.0001 && !$request->filled('show_zero')) {
                continue;
            }

            $totalPayable += $due;

            $aging = [
                'current' => 0.00,
                '1_30' => 0.00,
                '31_60' => 0.00,
                '61_90' => 0.00,
                '90_plus' => 0.00,
            ];

            $unpaidPurchases = $supplier->purchases()
                ->whereIn('status', ['received', 'completed'])
                ->where('due_amount', '>', 0)
                ->get();

            if ($unpaidPurchases->isNotEmpty()) {
                foreach ($unpaidPurchases as $purchase) {
                    $pDue = (float) $purchase->due_amount;
                    $ageDays = $purchase->purchase_date ? Carbon::parse($purchase->purchase_date)->diffInDays($now) : 0;

                    if ($ageDays <= 0) {
                        $aging['current'] += $pDue;
                        $totalAging['current'] += $pDue;
                    } elseif ($ageDays <= 30) {
                        $aging['1_30'] += $pDue;
                        $totalAging['1_30'] += $pDue;
                    } elseif ($ageDays <= 60) {
                        $aging['31_60'] += $pDue;
                        $totalAging['31_60'] += $pDue;
                    } elseif ($ageDays <= 90) {
                        $aging['61_90'] += $pDue;
                        $totalAging['61_90'] += $pDue;
                    } else {
                        $aging['90_plus'] += $pDue;
                        $totalAging['90_plus'] += $pDue;
                    }
                }
            } else {
                $aging['90_plus'] += $due;
                $totalAging['90_plus'] += $due;
            }

            $supplier->computed_aging = $aging;
            $suppliersWithDue[] = $supplier;
        }

        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('finance.payables.index', compact('suppliersWithDue', 'totalPayable', 'totalAging', 'paymentMethods'));
    }

    public function show(Supplier $supplier)
    {
        $ledger = $this->supplierPaymentService->getSupplierLedger($supplier);
        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('finance.payables.show', compact('supplier', 'ledger', 'paymentMethods'));
    }
}
