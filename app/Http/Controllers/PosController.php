<?php

namespace App\Http\Controllers;

use App\Http\Requests\PosSaleRequest;
use App\Models\Account;
use App\Models\Customer;
use App\Models\InvoiceSetting;
use App\Models\Medicine;
use App\Models\MedicineUnitConversion;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\Unit;
use App\Services\AuditService;
use App\Services\FefoAllocationService;
use App\Services\PosSaleService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    public function __construct(
        protected PosSaleService $posSaleService,
        protected FefoAllocationService $fefoService
    ) {}

    /**
     * Render the premium Pharmacy POS Terminal checkout screen.
     */
    public function index()
    {
        $paymentMethods = PaymentMethod::where('is_active', true)->orderBy('id')->get();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();
        $invoiceSetting = InvoiceSetting::first();
        $recentCustomers = Customer::where('status', 'active')->latest()->take(10)->get();
        $heldSalesCount = Sale::where('status', 'held')->count();

        return view('pos.index', compact(
            'paymentMethods',
            'accounts',
            'invoiceSetting',
            'recentCustomers',
            'heldSalesCount'
        ));
    }

    /**
     * Search medicines for POS with name, generic, SKU, barcode, unit-specific barcode,
     * available sellable stock, configured sale units, and expiry warnings.
     */
    public function searchMedicines(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $barcode = trim((string) $request->input('barcode', ''));

        // 1. Direct Barcode Scan Lookup Flow (Requirement 7 & 8)
        if ($barcode !== '') {
            // Check direct unit conversion barcode first (Unit-Specific Barcode: Box, Strip, Piece)
            $unitConversion = MedicineUnitConversion::where('unit_barcode', $barcode)
                ->where('is_sale_unit', true)
                ->with(['medicine.category', 'medicine.generic', 'medicine.manufacturer', 'medicine.baseUnit', 'unit'])
                ->first();

            $medicine = null;
            $matchedUnitId = null;

            if ($unitConversion && $unitConversion->medicine) {
                $medicine = $unitConversion->medicine;
                $matchedUnitId = $unitConversion->unit_id;
            } else {
                // Check medicine primary barcode or SKU
                $medicine = Medicine::where('barcode', $barcode)
                    ->orWhere('sku', $barcode)
                    ->orWhere('internal_code', $barcode)
                    ->with(['category', 'generic', 'manufacturer', 'baseUnit', 'unitConversions.unit'])
                    ->first();
            }

            if (!$medicine) {
                return response()->json([
                    'found' => false,
                    'status' => 'not_found',
                    'message' => 'Medicine not found for this barcode.',
                ], 404);
            }

            if ($medicine->status !== 'active') {
                return response()->json([
                    'found' => false,
                    'status' => 'inactive',
                    'message' => "Medicine '{$medicine->name}' is marked inactive.",
                ], 422);
            }

            $sellableStock = $this->fefoService->getTotalSellableStock($medicine);

            if ($sellableStock <= 0) {
                return response()->json([
                    'found' => false,
                    'status' => 'out_of_stock',
                    'message' => "Medicine '{$medicine->name}' is currently out of stock.",
                    'medicine' => [
                        'id' => $medicine->id,
                        'name' => $medicine->name,
                        'available_stock' => 0,
                    ]
                ], 422);
            }

            $payload = $this->formatMedicineForPos($medicine, $sellableStock, $matchedUnitId);
            $payload['found'] = true;

            return response()->json($payload);
        }

        // 2. Keyword Search Flow (Name, Generic, Brand, SKU, Code)
        if ($q === '') {
            return response()->json([]);
        }

        $medicines = Medicine::query()
            ->with(['category', 'generic', 'manufacturer', 'baseUnit', 'unitConversions.unit'])
            ->where('status', 'active')
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhere('internal_code', 'like', "%{$q}%")
                    ->orWhere('barcode', 'like', "%{$q}%")
                    ->orWhereHas('generic', function ($gq) use ($q) {
                        $gq->where('name', 'like', "%{$q}%");
                    })
                    ->orWhereHas('manufacturer', function ($mq) use ($q) {
                        $mq->where('name', 'like', "%{$q}%");
                    })
                    ->orWhereHas('unitConversions', function ($uq) use ($q) {
                        $uq->where('unit_barcode', 'like', "%{$q}%");
                    });
            })
            ->limit(20)
            ->get();

        $results = [];
        foreach ($medicines as $med) {
            $stock = $this->fefoService->getTotalSellableStock($med);
            $results[] = $this->formatMedicineForPos($med, $stock);
        }

        return response()->json($results);
    }

    /**
     * Format medicine data for POS UI consumption.
     */
    protected function formatMedicineForPos(Medicine $medicine, float $sellableStock, ?int $selectedUnitId = null): array
    {
        // Build valid sale units
        $units = [];

        // 1. Base unit is always valid
        if ($medicine->baseUnit) {
            $units[] = [
                'id' => $medicine->base_unit_id,
                'name' => $medicine->baseUnit->name,
                'symbol' => $medicine->baseUnit->symbol ?? $medicine->baseUnit->name,
                'conversion_factor' => 1.0,
                'selling_price' => (float) $medicine->selling_price,
                'is_base' => true,
                'barcode' => $medicine->barcode,
            ];
        }

        // 2. Sale unit conversions
        foreach ($medicine->unitConversions as $conv) {
            if ($conv->is_sale_unit && $conv->unit) {
                $units[] = [
                    'id' => $conv->unit_id,
                    'name' => $conv->unit->name,
                    'symbol' => $conv->unit->symbol ?? $conv->unit->name,
                    'conversion_factor' => (float) $conv->conversion_factor,
                    'selling_price' => (float) $conv->selling_price > 0
                        ? (float) $conv->selling_price
                        : round((float) $medicine->selling_price * (float) $conv->conversion_factor, 2),
                    'is_base' => false,
                    'barcode' => $conv->unit_barcode,
                ];
            }
        }

        // Available batches with near-expiry flags for manual batch selection if authorized
        $batches = $this->fefoService->getBatchesForMedicine($medicine);

        return [
            'id' => $medicine->id,
            'name' => $medicine->name,
            'sku' => $medicine->sku,
            'barcode' => $medicine->barcode,
            'strength' => $medicine->strength,
            'shelf_location' => $medicine->shelf_location,
            'generic_name' => $medicine->generic?->name,
            'manufacturer_name' => $medicine->manufacturer?->name,
            'is_prescription_required' => (bool) $medicine->is_prescription_required,
            'is_taxable' => (bool) $medicine->is_taxable,
            'tax_rate' => (float) $medicine->tax_rate,
            'available_base_stock' => $sellableStock,
            'units' => $units,
            'default_unit_id' => $selectedUnitId ?: ($medicine->base_unit_id ?: ($units[0]['id'] ?? null)),
            'batches' => $batches,
        ];
    }

    /**
     * Search customers for POS customer selector.
     */
    public function searchCustomers(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));

        $query = Customer::where('status', 'active');

        if ($q !== '') {
            $query->where(function ($sq) use ($q) {
                $sq->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('customer_code', 'like', "%{$q}%");
            });
        }

        $customers = $query->limit(15)->get();

        $results = [];
        foreach ($customers as $c) {
            $results[] = [
                'id' => $c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'customer_code' => $c->customer_code,
                'outstanding_due' => $c->outstanding_due,
                'credit_limit' => (float) $c->credit_limit,
                'loyalty_points' => (int) $c->loyalty_points,
            ];
        }

        return response()->json($results);
    }

    /**
     * Quick Add Customer modal handler.
     */
    public function quickAddCustomer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'unique:customers,phone'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $nextId = (Customer::max('id') ?? 0) + 1;
        $validated['customer_code'] = 'CUST-' . str_pad($nextId, 5, '0', STR_PAD_LEFT);
        $validated['status'] = 'active';
        $validated['is_loyalty_eligible'] = true;

        $customer = Customer::create($validated);
        AuditService::log('create', 'customers', $customer, null, $customer->toArray());

        return response()->json([
            'success' => true,
            'message' => "Customer '{$customer->name}' created successfully.",
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'customer_code' => $customer->customer_code,
                'outstanding_due' => 0.00,
                'credit_limit' => (float) $customer->credit_limit,
                'loyalty_points' => 0,
            ],
        ]);
    }

    /**
     * Dry-run calculation of cart totals, item prices, discounts, taxes and change.
     */
    public function calculate(Request $request): JsonResponse
    {
        try {
            $calculated = $this->posSaleService->calculateCart($request->all(), Auth::user());

            return response()->json([
                'success' => true,
                'calculations' => $calculated,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Complete and finalize a Sale.
     */
    public function checkout(PosSaleRequest $request)
    {
        try {
            $sale = $this->posSaleService->completeSale($request->validated(), Auth::id());

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Sale #{$sale->invoice_number} completed successfully.",
                    'sale' => $sale->load(['items.medicine', 'items.unit', 'items.batch', 'payments.paymentMethod', 'customer']),
                    'show_url' => route('sales.show', $sale),
                    'thermal_url' => route('sales.invoice.thermal', $sale),
                    'a4_url' => route('sales.invoice.a4', $sale),
                ]);
            }

            return redirect()->route('sales.show', $sale)
                ->with('success', "Sale #{$sale->invoice_number} completed successfully.");
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => $e->errors(),
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->withErrors($e->errors())->withInput();
        }
    }

    /**
     * Put a cart on hold.
     */
    public function hold(PosSaleRequest $request): JsonResponse
    {
        try {
            $sale = $this->posSaleService->holdSale($request->validated(), Auth::id());

            return response()->json([
                'success' => true,
                'message' => "Sale #{$sale->invoice_number} placed on hold.",
                'sale_id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * List all currently held sales.
     */
    public function heldSales(): JsonResponse
    {
        $held = Sale::where('status', 'held')
            ->with(['customer', 'cashier'])
            ->latest('held_at')
            ->get();

        $data = [];
        foreach ($held as $s) {
            $payload = $s->cart_payload ?? [];
            $itemCount = count($payload['items'] ?? []);

            $data[] = [
                'id' => $s->id,
                'invoice_number' => $s->invoice_number,
                'held_at' => $s->held_at ? $s->held_at->format('M d, Y H:i') : $s->created_at->format('M d, Y H:i'),
                'customer_name' => $s->customer?->name ?? 'Walk-in Customer',
                'customer_phone' => $s->customer?->phone,
                'item_count' => $itemCount,
                'grand_total' => (float) $s->grand_total,
                'notes' => $s->notes,
            ];
        }

        return response()->json($data);
    }

    /**
     * Resume a held sale and reload into POS cart with real-time stock revalidation.
     */
    public function resume(Sale $sale): JsonResponse
    {
        try {
            $resumed = $this->posSaleService->resumeSale($sale);

            return response()->json([
                'success' => true,
                'resumed' => $resumed,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Cancel a held sale safely without inventory reversal.
     */
    public function cancelHeld(Sale $sale): JsonResponse
    {
        try {
            $this->posSaleService->cancelHeldSale($sale, Auth::id());

            return response()->json([
                'success' => true,
                'message' => "Held sale #{$sale->invoice_number} cancelled successfully.",
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
