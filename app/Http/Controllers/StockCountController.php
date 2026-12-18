<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\Manufacturer;
use App\Models\StockCount;
use App\Services\StockCountService;
use Illuminate\Http\Request;

class StockCountController extends Controller
{
    public function __construct(protected StockCountService $countService) {}

    /**
     * List stock count sessions.
     */
    public function index(Request $request)
    {
        $query = StockCount::with(['countedBy', 'approvedBy', 'appliedBy'])
            ->withCount('items');

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->get('search'))) {
            $query->where('count_number', 'like', "%{$search}%");
        }

        $counts = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();

        return view('inventory.stock-counts.index', compact('counts'));
    }

    /**
     * Show form to initiate new physical stocktaking session.
     */
    public function create()
    {
        $categories = MedicineCategory::orderBy('name')->get();
        $manufacturers = Manufacturer::orderBy('name')->get();
        $medicines = Medicine::orderBy('name')->get(['id', 'name', 'sku']);

        return view('inventory.stock-counts.create', compact('categories', 'manufacturers', 'medicines'));
    }

    /**
     * Store and snapshot system stock for counting session.
     */
    public function store(Request $request)
    {
        $request->validate([
            'count_date' => 'required|date',
            'scope' => 'required|in:all,category,manufacturer,selected',
            'scope_id' => 'nullable',
            'medicine_ids' => 'nullable|array',
            'notes' => 'nullable|string',
        ]);

        $count = $this->countService->createSession($request->all(), auth()->id());

        return redirect()->route('inventory.stock-counts.show', $count->id)
            ->with('success', "Stock count session #{$count->count_number} created with system inventory snapshot.");
    }

    /**
     * Display stock count items, variance calculations, and physical input entries.
     */
    public function show(StockCount $stock_count)
    {
        $stock_count->loadMissing([
            'countedBy',
            'approvedBy',
            'appliedBy',
            'items.medicine.baseUnit',
            'items.batch',
        ]);

        return view('inventory.stock-counts.show', compact('stock_count'));
    }

    /**
     * Save physical counts entered by staff.
     */
    public function update(Request $request, StockCount $stock_count)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.item_id' => 'required|exists:stock_count_items,id',
            'items.*.physical_quantity' => 'required|numeric|min:0',
            'items.*.notes' => 'nullable|string',
        ]);

        $this->countService->updateCounts($stock_count, $request->items, auth()->id());

        return redirect()->route('inventory.stock-counts.show', $stock_count->id)
            ->with('success', "Physical counts and variances updated successfully.");
    }

    /**
     * Submit count session for approval.
     */
    public function submit(StockCount $stock_count)
    {
        $this->countService->submitCount($stock_count, auth()->id());

        return redirect()->route('inventory.stock-counts.show', $stock_count->id)
            ->with('success', "Stock count #{$stock_count->count_number} submitted for review.");
    }

    /**
     * Approve count session.
     */
    public function approve(StockCount $stock_count)
    {
        $this->countService->approveCount($stock_count, auth()->id());

        return redirect()->route('inventory.stock-counts.show', $stock_count->id)
            ->with('success', "Stock count #{$stock_count->count_number} approved.");
    }

    /**
     * Apply count variances to inventory ledger.
     */
    public function apply(StockCount $stock_count)
    {
        $this->countService->applyVariance($stock_count, auth()->id());

        return redirect()->route('inventory.stock-counts.show', $stock_count->id)
            ->with('success', "Variance applied successfully for stock count #{$stock_count->count_number}. Inventory updated.");
    }
}
