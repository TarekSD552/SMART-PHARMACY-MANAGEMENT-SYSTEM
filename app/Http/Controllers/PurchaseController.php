<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\PurchaseStatus;
use App\Http\Requests\PurchaseRequest;
use App\Models\Account;
use App\Models\Medicine;
use App\Models\MedicineUnitConversion;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Unit;
use App\Services\PurchaseService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PurchaseController extends Controller
{
    public function __construct(
        protected PurchaseService $purchaseService
    ) {}

    /**
     * Display a listing of purchases with real aggregate metrics and multi-filter server queries.
     */
    public function index(Request $request)
    {
        $query = Purchase::query()
            ->with(['supplier', 'creator', 'items'])
            ->withCount('items');

        // Search by purchase number or supplier invoice
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('purchase_number', 'like', "%{$search}%")
                  ->orWhere('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('supplier', function ($sq) use ($search) {
                      $sq->where('company_name', 'like', "%{$search}%")
                         ->orWhere('supplier_code', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by Supplier
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        // Filter by Purchase Status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by Payment Status
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        // Date Range Filters
        $today = Carbon::today();
        if ($request->filled('quick_date')) {
            match ($request->quick_date) {
                'today' => $query->whereDate('purchase_date', $today),
                'this_week' => $query->whereBetween('purchase_date', [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()]),
                'this_month' => $query->whereBetween('purchase_date', [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()]),
                default => null,
            };
        } elseif ($request->filled('date_from') && $request->filled('date_to')) {
            $query->whereBetween('purchase_date', [$request->date_from, $request->date_to]);
        } elseif ($request->filled('date_from')) {
            $query->whereDate('purchase_date', '>=', $request->date_from);
        } elseif ($request->filled('date_to')) {
            $query->whereDate('purchase_date', '<=', $request->date_to);
        }

        $purchases = $query->latest('purchase_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // Real Database Summary Cards
        $now = Carbon::now();
        $metrics = [
            'total_purchases' => Purchase::count(),
            'today_purchases' => Purchase::whereDate('purchase_date', $today)->count(),
            'month_purchases' => Purchase::whereYear('purchase_date', $now->year)
                ->whereMonth('purchase_date', $now->month)
                ->count(),
            'total_amount' => (float) Purchase::whereIn('status', [PurchaseStatus::RECEIVED, PurchaseStatus::COMPLETED, 'received', 'completed'])->sum('grand_total'),
            'paid_amount' => (float) Purchase::whereIn('status', [PurchaseStatus::RECEIVED, PurchaseStatus::COMPLETED, 'received', 'completed'])->sum('paid_amount'),
            'due_amount' => (float) Purchase::whereIn('status', [PurchaseStatus::RECEIVED, PurchaseStatus::COMPLETED, 'received', 'completed'])->sum('due_amount'),
            'draft_purchases' => Purchase::where('status', PurchaseStatus::DRAFT)->count(),
            'completed_purchases' => Purchase::whereIn('status', [PurchaseStatus::RECEIVED, PurchaseStatus::COMPLETED, 'received', 'completed'])->count(),
        ];

        $suppliers = Supplier::where('status', 'active')->orderBy('company_name')->get();
        $statuses = PurchaseStatus::cases();
        $paymentStatuses = PaymentStatus::cases();

        return view('purchases.index', compact('purchases', 'metrics', 'suppliers', 'statuses', 'paymentStatuses'));
    }

    /**
     * Show form for creating a new purchase.
     */
    public function create()
    {
        $suggestedNumber = Purchase::generatePurchaseNumber();
        $suppliers = Supplier::where('status', 'active')->orderBy('company_name')->get();
        $units = Unit::where('is_active', true)->orderBy('name')->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->get();
        $accounts = Account::where('is_active', true)->get();

        return view('purchases.create', compact('suggestedNumber', 'suppliers', 'units', 'paymentMethods', 'accounts'));
    }

    /**
     * Store a new purchase (either Draft or Received).
     */
    public function store(PurchaseRequest $request)
    {
        $validated = $request->validated();
        $action = $request->input('action', 'draft');
        $userId = Auth::id();

        // 1. Create the purchase as Draft
        $purchase = $this->purchaseService->createDraft($validated, $userId);

        // 2. If user clicked Receive Purchase, immediately execute the receiving transaction
        if ($action === 'receive') {
            $paymentData = null;
            if ($request->boolean('pay_now') && (float)$request->input('payment_amount', 0) > 0) {
                $paymentData = [
                    'payment_method_id' => $request->input('payment_method_id'),
                    'account_id' => $request->input('account_id'),
                    'amount' => $request->input('payment_amount'),
                    'payment_date' => $purchase->purchase_date,
                    'reference_no' => $request->input('payment_reference'),
                    'notes' => $request->input('payment_notes'),
                ];
            }

            $purchase = $this->purchaseService->receivePurchase($purchase, $userId, $paymentData);

            return redirect()->route('purchases.show', $purchase)
                ->with('success', "Purchase #{$purchase->purchase_number} created and received successfully! Stock has been updated.");
        }

        return redirect()->route('purchases.show', $purchase)
            ->with('success', "Purchase #{$purchase->purchase_number} saved as Draft. Inventory has not been affected.");
    }

    /**
     * Display purchase details.
     */
    public function show(Purchase $purchase)
    {
        $purchase->load([
            'supplier',
            'creator',
            'receiver',
            'items.medicine.baseUnit',
            'items.unit',
            'items.batch',
            'payments.paymentMethod',
            'payments.account',
            'payments.payer',
        ]);

        $paymentMethods = PaymentMethod::where('is_active', true)->get();
        $accounts = Account::where('is_active', true)->get();

        return view('purchases.show', compact('purchase', 'paymentMethods', 'accounts'));
    }

    /**
     * Show form for editing an unconfirmed Draft purchase.
     */
    public function edit(Purchase $purchase)
    {
        if (!$purchase->canBeEdited()) {
            return redirect()->route('purchases.show', $purchase)
                ->with('error', "Received or finalized purchases cannot be edited. Stock and accounting history are locked.");
        }

        $purchase->load(['items.medicine.baseUnit', 'items.unit']);
        $suppliers = Supplier::where('status', 'active')->orderBy('company_name')->get();
        $units = Unit::where('is_active', true)->orderBy('name')->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->get();
        $accounts = Account::where('is_active', true)->get();

        return view('purchases.edit', compact('purchase', 'suppliers', 'units', 'paymentMethods', 'accounts'));
    }

    /**
     * Update an unconfirmed Draft purchase.
     */
    public function update(PurchaseRequest $request, Purchase $purchase)
    {
        if (!$purchase->canBeEdited()) {
            return redirect()->route('purchases.show', $purchase)
                ->with('error', "Cannot edit finalized purchase #{$purchase->purchase_number}.");
        }

        $validated = $request->validated();
        $userId = Auth::id();

        $purchase = $this->purchaseService->updateDraft($purchase, $validated, $userId);

        if ($request->input('action') === 'receive') {
            $paymentData = null;
            if ($request->boolean('pay_now') && (float)$request->input('payment_amount', 0) > 0) {
                $paymentData = [
                    'payment_method_id' => $request->input('payment_method_id'),
                    'account_id' => $request->input('account_id'),
                    'amount' => $request->input('payment_amount'),
                    'payment_date' => $purchase->purchase_date,
                    'reference_no' => $request->input('payment_reference'),
                    'notes' => $request->input('payment_notes'),
                ];
            }

            $purchase = $this->purchaseService->receivePurchase($purchase, $userId, $paymentData);

            return redirect()->route('purchases.show', $purchase)
                ->with('success', "Draft purchase updated and received successfully! Stock has been updated.");
        }

        return redirect()->route('purchases.show', $purchase)
            ->with('success', "Draft purchase #{$purchase->purchase_number} updated successfully.");
    }

    /**
     * Delete an unconfirmed Draft purchase.
     */
    public function destroy(Purchase $purchase)
    {
        if (!$purchase->canBeDeleted()) {
            return redirect()->back()
                ->with('error', "Cannot delete finalized or received purchase #{$purchase->purchase_number}. Historical records are protected.");
        }

        $purchaseNumber = $purchase->purchase_number;
        $this->purchaseService->deleteDraft($purchase, Auth::id());

        return redirect()->route('purchases.index')
            ->with('success', "Draft purchase #{$purchaseNumber} deleted successfully.");
    }

    /**
     * Receive / Confirm an existing draft purchase.
     */
    public function receive(Request $request, Purchase $purchase)
    {
        if (!$purchase->canBeReceived()) {
            return redirect()->route('purchases.show', $purchase)
                ->with('error', "Purchase #{$purchase->purchase_number} has already been received or cannot be received.");
        }

        $paymentData = null;
        if ($request->filled('amount') && (float)$request->amount > 0) {
            $request->validate([
                'payment_method_id' => ['required', 'exists:payment_methods,id'],
                'account_id' => ['nullable', 'exists:accounts,id'],
                'amount' => ['required', 'numeric', 'gt:0'],
                'payment_date' => ['required', 'date'],
                'reference_no' => ['nullable', 'string', 'max:100'],
                'notes' => ['nullable', 'string', 'max:500'],
            ]);

            $paymentData = [
                'payment_method_id' => $request->payment_method_id,
                'account_id' => $request->account_id,
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'reference_no' => $request->reference_no,
                'notes' => $request->notes,
            ];
        }

        $purchase = $this->purchaseService->receivePurchase($purchase, Auth::id(), $paymentData);

        return redirect()->route('purchases.show', $purchase)
            ->with('success', "Purchase #{$purchase->purchase_number} received into stock! Stock ledger and supplier payable updated.");
    }

    /**
     * Printable view of purchase receiving voucher.
     */
    public function print(Purchase $purchase)
    {
        $purchase->load([
            'supplier',
            'creator',
            'receiver',
            'items.medicine.baseUnit',
            'items.unit',
            'items.batch',
            'payments.paymentMethod',
        ]);

        return view('purchases.print', compact('purchase'));
    }

    /**
     * Fast AJAX medicine search with base units and conversion factors.
     */
    public function apiSearchMedicines(Request $request): JsonResponse
    {
        $query = trim($request->get('q', ''));
        if (strlen($query) < 1) {
            return response()->json([]);
        }

        $medicines = Medicine::query()
            ->with(['baseUnit', 'unitConversions.unit', 'generic', 'manufacturer', 'dosageForm'])
            ->where('status', 'active')
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('sku', 'like', "%{$query}%")
                  ->orWhere('barcode', 'like', "%{$query}%")
                  ->orWhereHas('generic', function ($gq) use ($query) {
                      $gq->where('name', 'like', "%{$query}%");
                  });
            })
            ->take(20)
            ->get();

        $results = $medicines->map(function ($med) {
            $units = [];
            // Base unit
            if ($med->baseUnit) {
                $units[] = [
                    'id' => $med->baseUnit->id,
                    'name' => $med->baseUnit->name,
                    'is_base' => true,
                    'conversion_factor' => 1.0,
                ];
            }
            // Conversion units
            foreach ($med->unitConversions as $conv) {
                if ($conv->unit) {
                    $units[] = [
                        'id' => $conv->unit->id,
                        'name' => $conv->unit->name,
                        'is_base' => false,
                        'conversion_factor' => (float)$conv->conversion_factor,
                    ];
                }
            }

            return [
                'id' => $med->id,
                'name' => $med->name,
                'sku' => $med->sku,
                'barcode' => $med->barcode,
                'strength' => $med->strength,
                'generic' => $med->generic?->name,
                'manufacturer' => $med->manufacturer?->name,
                'dosage_form' => $med->dosageForm?->name,
                'base_unit' => $med->baseUnit?->name,
                'base_unit_id' => $med->base_unit_id,
                'purchase_price' => (float) $med->purchase_price,
                'selling_price' => (float) $med->selling_price,
                'mrp' => (float) ($med->mrp ?? 0),
                'units' => $units,
            ];
        });

        return response()->json($results);
    }

    /**
     * AJAX unit conversion preview calculator.
     */
    public function apiGetConversion(Request $request): JsonResponse
    {
        $medicineId = $request->get('medicine_id');
        $unitId = $request->get('unit_id');
        $qty = (float) $request->get('quantity', 1);

        $medicine = Medicine::with('baseUnit')->find($medicineId);
        $unit = Unit::find($unitId);

        if (!$medicine || !$unit) {
            return response()->json(['configured' => false, 'error' => 'Medicine or Unit not found.']);
        }

        if ($unit->id === $medicine->base_unit_id) {
            return response()->json([
                'configured' => true,
                'conversion_factor' => 1.0,
                'base_quantity' => $qty,
                'base_unit' => $medicine->baseUnit?->name,
                'preview_text' => "{$qty} {$unit->name} = {$qty} " . ($medicine->baseUnit?->name ?? 'Base Unit'),
            ]);
        }

        $conversion = MedicineUnitConversion::where('medicine_id', $medicine->id)
            ->where('unit_id', $unit->id)
            ->first();

        if (!$conversion) {
            return response()->json([
                'configured' => false,
                'error' => 'Unit conversion is not configured for this medicine.',
            ]);
        }

        $factor = (float) $conversion->conversion_factor;
        $baseQty = round($qty * $factor, 2);

        return response()->json([
            'configured' => true,
            'conversion_factor' => $factor,
            'base_quantity' => $baseQty,
            'base_unit' => $medicine->baseUnit?->name,
            'preview_text' => "{$qty} {$unit->name} = {$baseQty} " . ($medicine->baseUnit?->name ?? 'Base Unit'),
        ]);
    }
}
