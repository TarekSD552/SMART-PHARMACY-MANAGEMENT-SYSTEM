<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\StockMovementType;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineUnitConversion;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Get real computed inventory dashboard metrics.
     */
    public function getDashboardMetrics(): array
    {
        $today = Carbon::today();
        $thirtyDays = Carbon::today()->addDays(30);
        $ninetyDays = Carbon::today()->addDays(90);

        // Real counts
        $totalMedicines = Medicine::count();
        $totalBatches = MedicineBatch::count();

        // Stock and Valuation
        $sellableBatches = MedicineBatch::where('available_quantity', '>', 0)
            ->where('is_blocked', false)
            ->where('is_recalled', false)
            ->whereNotIn('status', ['expired', 'recalled', 'depleted', 'blocked'])
            ->whereDate('expiry_date', '>', $today);

        $totalAvailableStock = (float) (clone $sellableBatches)->sum('available_quantity');
        $inventoryCostValue = (float) (clone $sellableBatches)->sum(DB::raw('available_quantity * purchase_cost'));

        // Low & Out of stock counts
        $medicines = Medicine::with(['batches' => function ($q) use ($today) {
            $q->where('available_quantity', '>', 0)
                ->where('is_blocked', false)
                ->where('is_recalled', false)
                ->whereNotIn('status', ['expired', 'recalled', 'depleted', 'blocked'])
                ->whereDate('expiry_date', '>', $today);
        }])->get();

        $lowStockCount = 0;
        $outOfStockCount = 0;

        foreach ($medicines as $med) {
            $sellable = (float) $med->batches->sum('available_quantity');
            if ($sellable <= 0.0001) {
                $outOfStockCount++;
            } elseif ($sellable <= (float) $med->reorder_level) {
                $lowStockCount++;
            }
        }

        // Expiry metrics
        $nearExpiryBatches = MedicineBatch::where('available_quantity', '>', 0)
            ->where('is_recalled', false)
            ->whereDate('expiry_date', '>', $today)
            ->whereDate('expiry_date', '<=', $ninetyDays);

        $nearExpiryCount = (clone $nearExpiryBatches)->count();
        $potentialExpiryRisk = (float) (clone $nearExpiryBatches)->sum(DB::raw('available_quantity * purchase_cost'));

        $expiredBatches = MedicineBatch::where('available_quantity', '>', 0)
            ->where(function ($q) use ($today) {
                $q->whereDate('expiry_date', '<=', $today)
                  ->orWhere('status', 'expired');
            });

        $expiredCount = (clone $expiredBatches)->count();
        $confirmedExpiryLoss = (float) (clone $expiredBatches)->sum(DB::raw('available_quantity * purchase_cost'));

        // Damaged Stock (sum of damaged movements or batches)
        $damagedUnits = (float) StockMovement::where('movement_type', StockMovementType::DAMAGED)->sum('quantity_out');
        $damagedCost = (float) StockMovement::where('movement_type', StockMovementType::DAMAGED)->sum('total_cost');

        // Quarantined / Blocked stock
        $quarantinedBatches = MedicineBatch::where('available_quantity', '>', 0)
            ->where('is_blocked', true);
        $quarantinedUnits = (float) (clone $quarantinedBatches)->sum('available_quantity');
        $quarantinedCost = (float) (clone $quarantinedBatches)->sum(DB::raw('available_quantity * purchase_cost'));

        // Recalled stock
        $recalledBatches = MedicineBatch::where('available_quantity', '>', 0)
            ->where('is_recalled', true);
        $recalledUnits = (float) (clone $recalledBatches)->sum('available_quantity');
        $recalledCost = (float) (clone $recalledBatches)->sum(DB::raw('available_quantity * purchase_cost'));

        // Category breakdown for charts
        $categoryBreakdown = MedicineCategory::with(['medicines.batches' => function ($q) use ($today) {
            $q->where('available_quantity', '>', 0)
              ->where('is_blocked', false)
              ->where('is_recalled', false)
              ->whereDate('expiry_date', '>', $today);
        }])->get()->map(function ($cat) {
            $val = 0.0;
            foreach ($cat->medicines as $m) {
                foreach ($m->batches as $b) {
                    $val += ((float) $b->available_quantity * (float) $b->purchase_cost);
                }
            }
            return [
                'name' => $cat->name,
                'value' => round($val, 2),
            ];
        })->filter(fn($c) => $c['value'] > 0)->values()->toArray();

        // Top 5 Most Stocked Medicines
        $mostStocked = (clone $medicines)->sortByDesc(fn($m) => (float) $m->batches->sum('available_quantity'))->take(5);

        // Top 5 Lowest Stock Medicines
        $lowestStock = (clone $medicines)->filter(fn($m) => $m->isLowStock() || $m->isOutOfStock())
            ->sortBy(fn($m) => (float) $m->batches->sum('available_quantity'))->take(5);

        // Top 5 Soonest Expiring Batches
        $soonestExpiring = MedicineBatch::where('available_quantity', '>', 0)
            ->with(['medicine.baseUnit'])
            ->orderBy('expiry_date', 'asc')
            ->take(5)
            ->get();

        // Recent Adjustments
        $recentMovements = StockMovement::with(['medicine.baseUnit', 'batch', 'user'])
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        return [
            'total_medicines' => $totalMedicines,
            'total_batches' => $totalBatches,
            'total_available_stock' => $totalAvailableStock,
            'inventory_value' => $inventoryCostValue,
            'low_stock_count' => $lowStockCount,
            'out_of_stock_count' => $outOfStockCount,
            'near_expiry_count' => $nearExpiryCount,
            'expired_count' => $expiredCount,
            'damaged_units' => $damagedUnits,
            'damaged_cost' => $damagedCost,
            'quarantined_units' => $quarantinedUnits,
            'quarantined_cost' => $quarantinedCost,
            'recalled_units' => $recalledUnits,
            'recalled_cost' => $recalledCost,
            'potential_expiry_risk' => $potentialExpiryRisk,
            'confirmed_expiry_loss' => $confirmedExpiryLoss,
            'category_breakdown' => $categoryBreakdown,
            'most_stocked' => $mostStocked,
            'lowest_stock' => $lowestStock,
            'soonest_expiring' => $soonestExpiring,
            'recent_movements' => $recentMovements,
        ];
    }

    /**
     * Get paginated Current Stock list with rich filters.
     */
    public function getCurrentStockPaginated(Request $request): LengthAwarePaginator
    {
        $today = Carbon::today();
        $query = Medicine::with(['category', 'manufacturer', 'baseUnit', 'unitConversions.unit', 'batches' => function ($q) {
            $q->orderBy('expiry_date', 'asc');
        }]);

        if ($search = trim((string) $request->get('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('generic_name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($catId = $request->get('category_id')) {
            $query->where('category_id', $catId);
        }

        if ($manId = $request->get('manufacturer_id')) {
            $query->where('manufacturer_id', $manId);
        }

        $medicines = $query->paginate(20)->withQueryString();

        // Attach dynamic attributes per medicine
        $medicines->getCollection()->transform(function ($medicine) use ($today) {
            $sellableBatches = $medicine->batches->filter(function ($b) use ($today) {
                return (float) $b->available_quantity > 0
                    && ! $b->is_blocked
                    && ! $b->is_recalled
                    && ! $b->expiry_date->isPast()
                    && ! in_array($b->status, ['expired', 'recalled', 'depleted', 'blocked']);
            });

            $medicine->computed_sellable_stock = (float) $sellableBatches->sum('available_quantity');
            $medicine->computed_physical_stock = (float) $medicine->batches->sum('available_quantity');
            $medicine->active_batches_count = $sellableBatches->count();
            $medicine->nearest_expiry = $sellableBatches->sortBy('expiry_date')->first()?->expiry_date;
            $medicine->inventory_cost_value = (float) $sellableBatches->sum(fn($b) => (float)$b->available_quantity * (float)$b->purchase_cost);
            $medicine->human_readable_stock = $this->formatHumanReadableStock($medicine, $medicine->computed_sellable_stock);

            return $medicine;
        });

        // Filter by stock status if requested
        if ($stockStatus = $request->get('stock_status')) {
            if ($stockStatus === 'out_of_stock') {
                $filtered = $medicines->getCollection()->filter(fn($m) => $m->computed_sellable_stock <= 0.0001);
                $medicines->setCollection($filtered);
            } elseif ($stockStatus === 'low_stock') {
                $filtered = $medicines->getCollection()->filter(fn($m) => $m->computed_sellable_stock > 0.0001 && $m->computed_sellable_stock <= (float) $m->reorder_level);
                $medicines->setCollection($filtered);
            } elseif ($stockStatus === 'in_stock') {
                $filtered = $medicines->getCollection()->filter(fn($m) => $m->computed_sellable_stock > (float) $m->reorder_level);
                $medicines->setCollection($filtered);
            }
        }

        return $medicines;
    }

    /**
     * Compute human-readable stock representation based on conversion multipliers.
     * E.g. 537 Tablets -> 5 Boxes, 3 Strips, 7 Tablets.
     */
    public function formatHumanReadableStock(Medicine $medicine, float $baseQty): string
    {
        $baseQty = round($baseQty);
        $baseUnitName = $medicine->baseUnit->name ?? 'Units';

        if ($baseQty <= 0) {
            return "0 {$baseUnitName}";
        }

        $conversions = $medicine->unitConversions()
            ->with('unit')
            ->where('conversion_factor', '>', 1)
            ->orderBy('conversion_factor', 'desc')
            ->get();

        if ($conversions->isEmpty()) {
            return "{$baseQty} {$baseUnitName}";
        }

        $parts = [];
        $remaining = $baseQty;

        foreach ($conversions as $conv) {
            $factor = (int) $conv->conversion_factor;
            if ($factor > 1 && $remaining >= $factor) {
                $unitsCount = intdiv($remaining, $factor);
                $remaining = $remaining % $factor;
                $unitName = $conv->unit->name ?? 'Packs';
                $parts[] = "{$unitsCount} {$unitName}";
            }
        }

        if ($remaining > 0 || empty($parts)) {
            $parts[] = "{$remaining} {$baseUnitName}";
        }

        return implode(', ', $parts);
    }

    /**
     * Get paginated batch stock list with filters.
     */
    public function getBatchesPaginated(Request $request): LengthAwarePaginator
    {
        $today = Carbon::today();
        $query = MedicineBatch::with(['medicine.category', 'medicine.baseUnit', 'supplier'])
            ->orderBy('expiry_date', 'asc');

        if ($search = trim((string) $request->get('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                  ->orWhereHas('medicine', function ($mq) use ($search) {
                      $mq->where('name', 'like', "%{$search}%")
                         ->orWhere('sku', 'like', "%{$search}%");
                  });
            });
        }

        if ($status = $request->get('status')) {
            if ($status === 'quarantined') {
                $query->where('is_blocked', true);
            } elseif ($status === 'recalled') {
                $query->where('is_recalled', true);
            } elseif ($status === 'expired') {
                $query->where(function ($q) use ($today) {
                    $q->whereDate('expiry_date', '<=', $today)
                      ->orWhere('status', 'expired');
                });
            } elseif ($status === 'near_expiry') {
                $query->whereDate('expiry_date', '>', $today)
                      ->whereDate('expiry_date', '<=', $today->copy()->addDays(90));
            } elseif ($status === 'active') {
                $query->where('available_quantity', '>', 0)
                      ->where('is_blocked', false)
                      ->where('is_recalled', false)
                      ->whereDate('expiry_date', '>', $today);
            }
        }

        $batches = $query->paginate(25)->withQueryString();

        $batches->getCollection()->transform(function ($batch) use ($today) {
            $batch->is_expired_calc = $batch->expiry_date->isPast();
            $batch->days_remaining = (int) $today->diffInDays($batch->expiry_date, false);
            $batch->stock_valuation = round((float) $batch->available_quantity * (float) $batch->purchase_cost, 2);
            $batch->human_readable = $this->formatHumanReadableStock($batch->medicine, (float) $batch->available_quantity);
            return $batch;
        });

        return $batches;
    }

    /**
     * Get inventory valuation summary breakdown.
     */
    public function getValuationSummary(): array
    {
        $today = Carbon::today();
        $ninetyDays = Carbon::today()->addDays(90);

        // Sellable Stock
        $sellable = MedicineBatch::where('available_quantity', '>', 0)
            ->where('is_blocked', false)
            ->where('is_recalled', false)
            ->whereNotIn('status', ['expired', 'recalled', 'depleted', 'blocked'])
            ->whereDate('expiry_date', '>', $today);

        $sellableCost = (float) (clone $sellable)->sum(DB::raw('available_quantity * purchase_cost'));
        $sellableRetail = (float) (clone $sellable)->sum(DB::raw('available_quantity * selling_price'));
        $sellableMargin = round($sellableRetail - $sellableCost, 2);

        // Near-Expiry Value
        $nearExpiry = MedicineBatch::where('available_quantity', '>', 0)
            ->where('is_blocked', false)
            ->where('is_recalled', false)
            ->whereDate('expiry_date', '>', $today)
            ->whereDate('expiry_date', '<=', $ninetyDays);
        $nearExpiryCost = (float) (clone $nearExpiry)->sum(DB::raw('available_quantity * purchase_cost'));

        // Expired Value
        $expired = MedicineBatch::where('available_quantity', '>', 0)
            ->where(function ($q) use ($today) {
                $q->whereDate('expiry_date', '<=', $today)
                  ->orWhere('status', 'expired');
            });
        $expiredCost = (float) (clone $expired)->sum(DB::raw('available_quantity * purchase_cost'));

        // Damaged Value
        $damagedCost = (float) StockMovement::where('movement_type', StockMovementType::DAMAGED)->sum('total_cost');

        // Quarantined Value
        $quarantined = MedicineBatch::where('available_quantity', '>', 0)
            ->where('is_blocked', true);
        $quarantinedCost = (float) (clone $quarantined)->sum(DB::raw('available_quantity * purchase_cost'));

        // Recalled Value
        $recalled = MedicineBatch::where('available_quantity', '>', 0)
            ->where('is_recalled', true);
        $recalledCost = (float) (clone $recalled)->sum(DB::raw('available_quantity * purchase_cost'));

        $totalInventoryCost = round($sellableCost + $expiredCost + $quarantinedCost + $recalledCost, 2);

        return [
            'sellable_cost' => round($sellableCost, 2),
            'sellable_retail' => round($sellableRetail, 2),
            'sellable_margin' => $sellableMargin,
            'near_expiry_cost' => round($nearExpiryCost, 2),
            'expired_cost' => round($expiredCost, 2),
            'damaged_cost' => round($damagedCost, 2),
            'quarantined_cost' => round($quarantinedCost, 2),
            'recalled_cost' => round($recalledCost, 2),
            'total_cost' => $totalInventoryCost,
        ];
    }

    /**
     * Get reorder suggestions list.
     */
    public function getReorderSuggestionsPaginated(Request $request): LengthAwarePaginator
    {
        $today = Carbon::today();
        $query = Medicine::with(['category', 'manufacturer', 'baseUnit', 'batches' => function ($q) use ($today) {
            $q->where('available_quantity', '>', 0)
              ->where('is_blocked', false)
              ->where('is_recalled', false)
              ->whereDate('expiry_date', '>', $today);
        }]);

        if ($search = trim((string) $request->get('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($catId = $request->get('category_id')) {
            $query->where('category_id', $catId);
        }

        $medicines = $query->paginate(20)->withQueryString();

        $medicines->getCollection()->transform(function ($medicine) {
            $sellable = (float) $medicine->batches->sum('available_quantity');
            $reorderLevel = (float) $medicine->reorder_level;
            $minStock = (float) $medicine->min_stock;
            $preferredReorder = (float) $medicine->preferred_reorder_quantity;

            // Deterministic suggestion formula:
            // Target level = max(reorderLevel * 2, minStock * 3, preferredReorder)
            $target = $preferredReorder > 0 ? $preferredReorder : max($reorderLevel * 2, $minStock * 2, 20.0);
            $suggested = max(0.0, round($target - $sellable, 2));

            // Find last purchase for supplier and cost
            $lastPurchaseItem = PurchaseItem::where('medicine_id', $medicine->id)
                ->with(['purchase.supplier'])
                ->orderBy('id', 'desc')
                ->first();

            $medicine->sellable_stock = $sellable;
            $medicine->suggested_quantity = $suggested;
            $medicine->preferred_supplier = $lastPurchaseItem?->purchase?->supplier ?? Supplier::first();
            $medicine->last_unit_cost = (float) ($lastPurchaseItem?->unit_cost ?? $medicine->purchase_price);
            $medicine->estimated_reorder_cost = round($suggested * $medicine->last_unit_cost, 2);

            return $medicine;
        });

        // Filter for items that actually need reordering unless 'all' is requested
        if ($request->get('filter') !== 'all') {
            $filtered = $medicines->getCollection()->filter(fn($m) => $m->sellable_stock <= (float) $m->reorder_level);
            $medicines->setCollection($filtered);
        }

        return $medicines;
    }

    /**
     * Create Purchase Draft from reorder suggestions.
     */
    public function createPurchaseDraftFromReorder(array $itemsData, int $userId): array
    {
        return DB::transaction(function () use ($itemsData, $userId) {
            // Group items by supplier
            $bySupplier = [];
            foreach ($itemsData as $row) {
                $medId = $row['medicine_id'] ?? null;
                $qty = (float) ($row['quantity'] ?? 0);
                if (!$medId || $qty <= 0) continue;

                $medicine = Medicine::findOrFail($medId);
                $supplierId = $row['supplier_id'] ?? null;

                if (!$supplierId) {
                    $last = PurchaseItem::where('medicine_id', $medId)->with('purchase')->orderBy('id', 'desc')->first();
                    $supplierId = $last?->purchase?->supplier_id ?? Supplier::first()?->id;
                }

                if (!$supplierId) {
                    throw ValidationException::withMessages([
                        'supplier_id' => "No supplier configured for {$medicine->name}.",
                    ]);
                }

                $cost = (float) ($row['unit_cost'] ?? $medicine->purchase_price);
                $bySupplier[$supplierId][] = [
                    'medicine' => $medicine,
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'subtotal' => round($qty * $cost, 2),
                ];
            }

            if (empty($bySupplier)) {
                throw ValidationException::withMessages([
                    'items' => 'Please select at least one medicine with valid reorder quantity.',
                ]);
            }

            $createdPurchases = [];

            foreach ($bySupplier as $supplierId => $lines) {
                $subtotal = array_sum(array_column($lines, 'subtotal'));
                $purchaseNumber = Purchase::generatePurchaseNumber();

                $purchase = Purchase::create([
                    'purchase_number' => $purchaseNumber,
                    'supplier_id' => $supplierId,
                    'purchase_date' => now()->toDateString(),
                    'subtotal' => $subtotal,
                    'tax_amount' => 0.00,
                    'discount_amount' => 0.00,
                    'grand_total' => $subtotal,
                    'paid_amount' => 0.00,
                    'due_amount' => $subtotal,
                    'status' => 'draft',
                    'payment_status' => 'due',
                    'notes' => 'Generated automatically from Phase 4D Reorder Suggestions',
                    'created_by' => $userId,
                ]);

                foreach ($lines as $line) {
                    PurchaseItem::create([
                        'purchase_id' => $purchase->id,
                        'medicine_id' => $line['medicine']->id,
                        'unit_id' => $line['medicine']->base_unit_id,
                        'batch_number' => 'DRAFT-' . uniqid(),
                        'expiry_date' => now()->addYear()->toDateString(),
                        'quantity' => $line['quantity'],
                        'base_quantity' => $line['quantity'],
                        'unit_cost' => $line['unit_cost'],
                        'selling_price' => (float) $line['medicine']->selling_price,
                        'subtotal' => $line['subtotal'],
                    ]);
                }

                $createdPurchases[] = $purchase;
            }

            return $createdPurchases;
        });
    }
}
