<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Services\AuditService;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query()->withCount(['sales', 'prescriptions']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('customer_code', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('gender')) {
            $query->where('gender', $request->gender);
        }

        $customers = $query->latest()->paginate(15)->withQueryString();

        $metrics = [
            'total' => Customer::count(),
            'active' => Customer::where('status', 'active')->count(),
            'inactive' => Customer::where('status', 'inactive')->count(),
            'total_loyalty_points' => (int)Customer::sum('loyalty_points'),
        ];

        return view('customers.index', compact('customers', 'metrics'));
    }

    public function create()
    {
        $nextId = (Customer::max('id') ?? 0) + 1;
        $suggestedCode = 'CUST-' . str_pad($nextId, 5, '0', STR_PAD_LEFT);

        return view('customers.create', compact('suggestedCode'));
    }

    public function store(CustomerRequest $request)
    {
        $validated = $request->validated();
        $validated['is_loyalty_eligible'] = $request->boolean('is_loyalty_eligible', true);

        if (empty($validated['customer_code'])) {
            $nextId = (Customer::max('id') ?? 0) + 1;
            $validated['customer_code'] = 'CUST-' . str_pad($nextId, 5, '0', STR_PAD_LEFT);
        }

        $customer = Customer::create($validated);

        AuditService::log('create', 'customers', $customer, null, $customer->toArray());

        return redirect()->route('customers.show', $customer)
            ->with('success', "Customer '{$customer->name}' created successfully.");
    }

    public function show(Customer $customer, \App\Services\CustomerLedgerService $ledgerService)
    {
        $customer->loadCount(['sales', 'prescriptions', 'loyaltyTransactions']);
        $sales = $customer->sales()->with(['payments.paymentMethod', 'cashier'])->latest('sale_date')->take(25)->get();
        $payments = $customer->payments()->with(['paymentMethod', 'account', 'collector'])->latest('payment_date')->take(25)->get();
        $ledger = $ledgerService->getCustomerLedger($customer);

        return view('customers.show', compact('customer', 'sales', 'payments', 'ledger'));
    }

    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(CustomerRequest $request, Customer $customer)
    {
        $validated = $request->validated();
        $validated['is_loyalty_eligible'] = $request->boolean('is_loyalty_eligible', true);

        $oldValues = $customer->toArray();
        $customer->update($validated);

        AuditService::log('update', 'customers', $customer, $oldValues, $customer->fresh()->toArray());

        return redirect()->route('customers.show', $customer)
            ->with('success', "Customer '{$customer->name}' updated successfully.");
    }

    public function destroy(Customer $customer)
    {
        if ($customer->sales()->exists() || $customer->prescriptions()->exists()) {
            return redirect()->back()
                ->with('error', "Cannot delete customer '{$customer->name}' because sales or prescription records exist for this patient. Deactivate account instead.");
        }

        $oldValues = $customer->toArray();
        $customer->delete();

        AuditService::log('delete', 'customers', $customer, $oldValues, null);

        return redirect()->route('customers.index')
            ->with('success', "Customer '{$customer->name}' removed successfully.");
    }
}
