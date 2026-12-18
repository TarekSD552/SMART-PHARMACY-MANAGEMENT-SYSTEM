<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockAdjustment;
use App\Services\StockAdjustmentService;
use Illuminate\Http\Request;

class StockAdjustmentController extends Controller
{
    public function __construct(protected StockAdjustmentService $adjustmentService) {}

    /**
     * Display list of stock adjustments.
     */
    public function index(Request $request)
    {
        $query = StockAdjustment::with(['requestedBy', 'approvedBy', 'appliedBy'])
            ->withCount('items');

        if ($search = trim((string) $request->get('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('adjustment_number', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%");
            });
        }

        if ($type = $request->get('type')) {
            $query->where('adjustment_type', $type);
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        $adjustments = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();

        return view('inventory.adjustments.index', compact('adjustments'));
    }

    /**
     * Show form to create new stock adjustment voucher.
     */
    public function create()
    {
        $medicines = Medicine::with(['batches' => function ($q) {
            $q->orderBy('batch_number');
        }, 'baseUnit', 'unitConversions.unit'])
        ->orderBy('name')
        ->get();

        return view('inventory.adjustments.create', compact('medicines'));
    }

    /**
     * Store newly created stock adjustment voucher.
     */
    public function store(Request $request)
    {
        $request->validate([
            'adjustment_date' => 'required|date',
            'adjustment_type' => 'required|in:increase,decrease',
            'reason' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.batch_id' => 'required|exists:medicine_batches,id',
            'items.*.unit_id' => 'required|exists:units,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.reason' => 'nullable|string',
        ]);

        $adjustment = $this->adjustmentService->createAdjustment($request->all(), auth()->id());

        // If user has direct apply permission and chose to apply immediately
        if ($request->has('apply_immediately') && auth()->user()->can('inventory.adjustment.apply')) {
            $this->adjustmentService->applyAdjustment($adjustment, auth()->id());
            return redirect()->route('inventory.adjustments.show', $adjustment->id)
                ->with('success', "Stock adjustment #{$adjustment->adjustment_number} created and applied successfully.");
        }

        return redirect()->route('inventory.adjustments.show', $adjustment->id)
            ->with('success', "Stock adjustment #{$adjustment->adjustment_number} created as draft.");
    }

    /**
     * Display adjustment details.
     */
    public function show(StockAdjustment $adjustment)
    {
        $adjustment->loadMissing([
            'requestedBy',
            'approvedBy',
            'appliedBy',
            'items.medicine.baseUnit',
            'items.batch',
            'items.unit',
        ]);

        return view('inventory.adjustments.show', compact('adjustment'));
    }

    /**
     * Submit adjustment for approval.
     */
    public function submit(StockAdjustment $adjustment)
    {
        $this->adjustmentService->submitAdjustment($adjustment, auth()->id());

        return redirect()->route('inventory.adjustments.show', $adjustment->id)
            ->with('success', "Stock adjustment #{$adjustment->adjustment_number} submitted for approval.");
    }

    /**
     * Approve adjustment voucher.
     */
    public function approve(StockAdjustment $adjustment)
    {
        $this->adjustmentService->approveAdjustment($adjustment, auth()->id());

        return redirect()->route('inventory.adjustments.show', $adjustment->id)
            ->with('success', "Stock adjustment #{$adjustment->adjustment_number} approved.");
    }

    /**
     * Apply adjustment and update physical inventory & ledger.
     */
    public function apply(StockAdjustment $adjustment)
    {
        $this->adjustmentService->applyAdjustment($adjustment, auth()->id());

        return redirect()->route('inventory.adjustments.show', $adjustment->id)
            ->with('success', "Stock adjustment #{$adjustment->adjustment_number} applied successfully. Inventory updated.");
    }

    /**
     * Reject adjustment voucher.
     */
    public function reject(Request $request, StockAdjustment $adjustment)
    {
        $request->validate(['notes' => 'nullable|string|max:255']);
        $this->adjustmentService->rejectAdjustment($adjustment, $request->notes, auth()->id());

        return redirect()->route('inventory.adjustments.show', $adjustment->id)
            ->with('success', "Stock adjustment #{$adjustment->adjustment_number} has been rejected.");
    }
}
