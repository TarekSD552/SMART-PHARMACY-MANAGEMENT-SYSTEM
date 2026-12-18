<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerPaymentRequest;
use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Services\CustomerLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerPaymentController extends Controller
{
    public function __construct(
        protected CustomerLedgerService $customerLedgerService
    ) {}

    /**
     * Display a list of customer due collection payments.
     */
    public function index(Request $request)
    {
        $query = CustomerPayment::query()->with(['customer', 'sale', 'paymentMethod', 'account', 'collector']);

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('payment_number')) {
            $query->where('payment_number', 'like', '%' . trim($request->payment_number) . '%');
        }

        if ($request->filled('payment_method_id')) {
            $query->where('payment_method_id', $request->payment_method_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('payment_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('payment_date', '<=', $request->date_to);
        }

        $payments = $query->latest('payment_date')->paginate(15)->withQueryString();

        $totalCollected = (float) CustomerPayment::sum('amount');
        $todayCollected = (float) CustomerPayment::whereDate('payment_date', today())->sum('amount');

        $customers = Customer::where('status', 'active')->orderBy('name')->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('customers.payments.index', compact(
            'payments',
            'totalCollected',
            'todayCollected',
            'customers',
            'paymentMethods'
        ));
    }

    /**
     * Show form to record a customer receivable due payment.
     */
    public function create(Request $request)
    {
        $selectedCustomerId = $request->input('customer_id');
        $selectedSaleId = $request->input('sale_id');

        $customer = null;
        if ($selectedCustomerId) {
            $customer = Customer::find($selectedCustomerId);
        }

        $sale = null;
        if ($selectedSaleId) {
            $sale = Sale::find($selectedSaleId);
            if ($sale && !$customer) {
                $customer = $sale->customer;
            }
        }

        $customers = Customer::where('status', 'active')->orderBy('name')->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->get();
        $accounts = Account::where('is_active', true)->get();

        $unpaidSales = $customer ? $customer->sales()->whereIn('payment_status', ['due', 'partially_paid'])->where('status', 'completed')->get() : collect();

        return view('customers.payments.create', compact(
            'customer',
            'sale',
            'customers',
            'paymentMethods',
            'accounts',
            'unpaidSales'
        ));
    }

    /**
     * Store customer payment.
     */
    public function store(CustomerPaymentRequest $request)
    {
        $payment = $this->customerLedgerService->recordPayment($request->validated(), Auth::id());

        return redirect()->route('customers.show', $payment->customer_id)
            ->with('success', "Payment {$payment->payment_number} of $" . number_format($payment->amount, 2) . " recorded successfully.");
    }

    /**
     * Display the chronological transaction ledger for a customer.
     */
    public function showLedger(Customer $customer)
    {
        $ledger = $this->customerLedgerService->getCustomerLedger($customer);

        return view('customers.ledger', compact('customer', 'ledger'));
    }
}
