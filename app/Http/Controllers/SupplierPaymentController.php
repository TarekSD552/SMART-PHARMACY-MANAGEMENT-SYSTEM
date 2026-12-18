<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseStatus;
use App\Http\Requests\SupplierPaymentRequest;
use App\Models\Account;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\SupplierPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupplierPaymentController extends Controller
{
    public function __construct(
        protected SupplierPaymentService $paymentService
    ) {}

    /**
     * Show payment form / modal helper for a supplier or purchase.
     */
    public function create(Request $request)
    {
        $supplier = null;
        if ($request->filled('supplier_id')) {
            $supplier = Supplier::findOrFail($request->supplier_id);
        }

        $purchase = null;
        if ($request->filled('purchase_id')) {
            $purchase = Purchase::findOrFail($request->purchase_id);
            if (!$supplier) {
                $supplier = $purchase->supplier;
            }
        }

        $suppliers = Supplier::where('status', 'active')->orderBy('company_name')->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->get();
        $accounts = Account::where('is_active', true)->get();

        $duePurchases = [];
        if ($supplier) {
            $duePurchases = $supplier->purchases()
                ->whereIn('status', [PurchaseStatus::RECEIVED, PurchaseStatus::COMPLETED, 'received', 'completed'])
                ->where('due_amount', '>', 0)
                ->get();
        }

        return view('suppliers.payment-create', compact('supplier', 'purchase', 'suppliers', 'paymentMethods', 'accounts', 'duePurchases'));
    }

    /**
     * Record a new supplier payment transaction.
     */
    public function store(SupplierPaymentRequest $request)
    {
        $validated = $request->validated();
        $payment = $this->paymentService->recordPayment($validated, Auth::id());

        $message = "Payment {$payment->payment_number} for $" . number_format($payment->amount, 2) . " recorded successfully.";

        if ($request->filled('purchase_id')) {
            return redirect()->route('purchases.show', $payment->purchase_id)->with('success', $message);
        }

        return redirect()->route('suppliers.show', $payment->supplier_id)->with('success', $message);
    }
}
