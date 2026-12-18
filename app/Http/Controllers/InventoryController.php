<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\Manufacturer;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\DamagedStockService;
use App\Services\ExpiryManagementService;
use App\Services\InventoryService;
use App\Services\QuarantineService;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected QuarantineService $quarantineService,
        protected DamagedStockService $damagedStockService,
        protected ExpiryManagementService $expiryService
    ) {}

    /**
     * Advanced Inventory Dashboard.
     */
    public function index()
    {
        $metrics = $this->inventoryService->getDashboardMetrics();
        return view('inventory.index', compact('metrics'));
    }

    /**
     * Current Stock list with human-readable packaging conversion.
     */
    public function currentStock(Request $request)
    {
        $medicines = $this->inventoryService->getCurrentStockPaginated($request);
        $categories = MedicineCategory::orderBy('name')->get();
        $manufacturers = Manufacturer::orderBy('name')->get();

        return view('inventory.current-stock', compact('medicines', 'categories', 'manufacturers'));
    }

    /**
     * Batch-wise stock view.
     */
    public function batches(Request $request)
    {
        $batches = $this->inventoryService->getBatchesPaginated($request);
        $suppliers = Supplier::orderBy('company_name')->get();

        return view('inventory.batches', compact('batches', 'suppliers'));
    }

    /**
     * Stock Ledger / Movement History with running balance and transaction links.
     */
    public function ledger(Request $request)
    {
        $query = StockMovement::with(['medicine.baseUnit', 'batch', 'unit', 'user']);

        if ($search = trim((string) $request->get('search'))) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('medicine', function ($mq) use ($search) {
                    $mq->where('name', 'like', "%{$search}%")
                       ->orWhere('sku', 'like', "%{$search}%");
                })->orWhereHas('batch', function ($bq) use ($search) {
                    $bq->where('batch_number', 'like', "%{$search}%");
                })->orWhere('reason', 'like', "%{$search}%");
            });
        }

        if ($medId = $request->get('medicine_id')) {
            $query->where('medicine_id', $medId);
        }

        if ($batchId = $request->get('batch_id')) {
            $query->where('batch_id', $batchId);
        }

        if ($type = $request->get('movement_type')) {
            $query->where('movement_type', $type);
        }

        if ($from = $request->get('date_from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->get('date_to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $movements = $query->orderBy('id', 'desc')->paginate(25)->withQueryString();

        $medicines = Medicine::orderBy('name')->get(['id', 'name', 'sku']);
        $movementTypes = StockMovementType::cases();

        return view('inventory.ledger', compact('movements', 'medicines', 'movementTypes'));
    }

    /**
     * Reorder suggestions and low stock management.
     */
    public function reorder(Request $request)
    {
        $suggestions = $this->inventoryService->getReorderSuggestionsPaginated($request);
        $categories = MedicineCategory::orderBy('name')->get();
        $suppliers = Supplier::orderBy('company_name')->get();

        return view('inventory.reorder', compact('suggestions', 'categories', 'suppliers'));
    }

    /**
     * Convert reorder suggestions into draft purchase orders.
     */
    public function createPurchaseDraft(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_cost' => 'nullable|numeric|min:0',
            'items.*.supplier_id' => 'nullable|exists:suppliers,id',
        ]);

        $purchases = $this->inventoryService->createPurchaseDraftFromReorder($request->items, auth()->id());

        return redirect()->route('purchases.index')->with('success', 'Successfully generated ' . count($purchases) . ' draft purchase order(s) from reorder suggestions.');
    }

    /**
     * Inventory valuation breakdown.
     */
    public function valuation()
    {
        $valuation = $this->inventoryService->getValuationSummary();
        return view('inventory.valuation', compact('valuation'));
    }

    /**
     * Quarantined & Blocked stock management.
     */
    public function quarantine(Request $request)
    {
        $query = MedicineBatch::where('is_blocked', true)
            ->with(['medicine.category', 'medicine.baseUnit', 'supplier', 'blockedBy'])
            ->orderBy('id', 'desc');

        if ($search = trim((string) $request->get('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                  ->orWhereHas('medicine', function ($mq) use ($search) {
                      $mq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $batches = $query->paginate(20)->withQueryString();
        $activeBatches = MedicineBatch::where('is_blocked', false)
            ->where('available_quantity', '>', 0)
            ->with('medicine')
            ->orderBy('batch_number')
            ->get();

        return view('inventory.quarantine', compact('batches', 'activeBatches'));
    }

    /**
     * Block/quarantine an active batch.
     */
    public function blockBatch(Request $request)
    {
        $request->validate([
            'batch_id' => 'required|exists:medicine_batches,id',
            'reason' => 'required|string|max:255',
        ]);

        $batch = MedicineBatch::findOrFail($request->batch_id);
        $this->quarantineService->quarantineBatch($batch, $request->reason, auth()->id());

        return redirect()->route('inventory.quarantine')->with('success', "Batch {$batch->batch_number} has been quarantined and blocked from dispensary sales.");
    }

    /**
     * Release batch from quarantine.
     */
    public function releaseBatch(Request $request, MedicineBatch $batch)
    {
        $request->validate([
            'release_reason' => 'required|string|max:255',
        ]);

        $this->quarantineService->releaseBatch($batch, $request->release_reason, auth()->id());

        return redirect()->route('inventory.quarantine')->with('success', "Batch {$batch->batch_number} has been released from quarantine.");
    }

    /**
     * Damaged stock overview and recording.
     */
    public function damaged(Request $request)
    {
        $movements = StockMovement::where('movement_type', StockMovementType::DAMAGED)
            ->with(['medicine.baseUnit', 'batch', 'unit', 'user'])
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        $batches = MedicineBatch::where('available_quantity', '>', 0)
            ->with(['medicine.units', 'medicine.baseUnit'])
            ->orderBy('batch_number')
            ->get();

        $totalDamagedCost = (float) StockMovement::where('movement_type', StockMovementType::DAMAGED)->sum('total_cost');
        $totalDamagedUnits = (float) StockMovement::where('movement_type', StockMovementType::DAMAGED)->sum('quantity_out');

        return view('inventory.damaged', compact('movements', 'batches', 'totalDamagedCost', 'totalDamagedUnits'));
    }

    /**
     * Write off damaged inventory.
     */
    public function storeDamaged(Request $request)
    {
        $request->validate([
            'batch_id' => 'required|exists:medicine_batches,id',
            'quantity' => 'required|numeric|min:0.01',
            'unit_id' => 'required|exists:units,id',
            'reason' => 'required|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $batch = MedicineBatch::findOrFail($request->batch_id);
        $this->damagedStockService->recordDamaged(
            $batch,
            (float) $request->quantity,
            (int) $request->unit_id,
            $request->reason,
            $request->notes,
            auth()->id()
        );

        return redirect()->route('inventory.damaged')->with('success', "Recorded damaged write-off for batch {$batch->batch_number}. Available stock updated.");
    }

    /**
     * Expiry management dashboard.
     */
    public function expiry()
    {
        $overview = $this->expiryService->getExpiryOverview();
        return view('inventory.expiry', compact('overview'));
    }

    /**
     * Dispose of expired stock.
     */
    public function disposeExpired(Request $request, MedicineBatch $batch)
    {
        $request->validate([
            'quantity' => 'required|numeric|min:0.01',
            'disposal_method' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $this->expiryService->disposeExpiredBatch(
            $batch,
            (float) $request->quantity,
            $request->disposal_method,
            $request->notes,
            auth()->id()
        );

        return redirect()->route('inventory.expiry')->with('success', "Disposed {$request->quantity} units from batch {$batch->batch_number}. Ledger updated.");
    }
}
