<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\PaymentMethod;
use App\Models\Account;
use App\Models\Supplier;
use App\Services\AuditService;
use App\Services\SupplierPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SupplierController extends Controller
{
    public function __construct(
        protected SupplierPaymentService $paymentService
    ) {}

    public function index(Request $request)
    {
        $query = Supplier::query()->withCount('batches');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                  ->orWhere('supplier_code', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $suppliers = $query->latest()->paginate(15)->withQueryString();

        $metrics = [
            'total' => Supplier::count(),
            'active' => Supplier::where('status', 'active')->count(),
            'inactive' => Supplier::where('status', 'inactive')->count(),
            'total_opening_balance' => (float)Supplier::sum('opening_balance'),
        ];

        return view('suppliers.index', compact('suppliers', 'metrics'));
    }

    public function create()
    {
        $nextId = (Supplier::max('id') ?? 0) + 1;
        $suggestedCode = 'SUP-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);

        return view('suppliers.create', compact('suggestedCode'));
    }

    public function store(SupplierRequest $request)
    {
        $validated = $request->validated();

        if (empty($validated['supplier_code'])) {
            $nextId = (Supplier::max('id') ?? 0) + 1;
            $validated['supplier_code'] = 'SUP-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
        }

        $supplier = Supplier::create($validated);

        AuditService::log('create', 'suppliers', $supplier, null, $supplier->toArray());

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'supplier' => $supplier,
                'message' => "Supplier '{$supplier->company_name}' registered successfully.",
            ]);
        }

        return redirect()->route('suppliers.show', $supplier)
            ->with('success', "Supplier '{$supplier->company_name}' registered successfully.");
    }

    public function show(Supplier $supplier)
    {
        $supplier->loadCount('batches');

        $batches = $supplier->batches()->with('medicine')->latest()->take(20)->get();
        $purchases = $supplier->purchases()->with(['creator'])->latest('purchase_date')->take(20)->get();
        $payments = $supplier->payments()->with(['paymentMethod', 'account', 'purchase'])->latest('payment_date')->take(20)->get();
        $ledger = $this->paymentService->getSupplierLedger($supplier);

        $paymentMethods = PaymentMethod::where('is_active', true)->get();
        $accounts = Account::where('is_active', true)->get();

        return view('suppliers.show', compact('supplier', 'batches', 'purchases', 'payments', 'ledger', 'paymentMethods', 'accounts'));
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(SupplierRequest $request, Supplier $supplier)
    {
        $validated = $request->validated();

        $oldValues = $supplier->toArray();
        $supplier->update($validated);

        AuditService::log('update', 'suppliers', $supplier, $oldValues, $supplier->fresh()->toArray());

        return redirect()->route('suppliers.show', $supplier)
            ->with('success', "Supplier '{$supplier->company_name}' updated successfully.");
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->purchases()->exists() || $supplier->batches()->exists()) {
            return redirect()->back()
                ->with('error', "Cannot delete supplier '{$supplier->company_name}' because purchase orders or inventory batches are linked to this supplier. Set status to Inactive instead.");
        }

        $oldValues = $supplier->toArray();
        $supplier->delete();

        AuditService::log('delete', 'suppliers', $supplier, $oldValues, null);

        return redirect()->route('suppliers.index')
            ->with('success', "Supplier '{$supplier->company_name}' deleted successfully.");
    }
}
