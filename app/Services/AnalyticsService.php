<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\GenericName;
use App\Models\Manufacturer;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesReturnItem;
use App\Models\Setting;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    /**
     * Get Sales Trend Analysis with growth calculations.
     */
    public static function getSalesTrend(string $period = '30_days', string $interval = 'daily'): array
    {
        $timezone = Setting::get('app_timezone', config('app.timezone', 'UTC'));
        $now = Carbon::now($timezone);

        $days = match ($period) {
            '7_days' => 7,
            '30_days' => 30,
            '90_days' => 90,
            '6_months' => 180,
            '12_months' => 365,
            default => 30,
        };

        $currentStart = $now->copy()->subDays($days - 1)->startOfDay();
        $currentEnd = $now->copy()->endOfDay();

        $previousEnd = $currentStart->copy()->subSecond();
        $previousStart = $previousEnd->copy()->subDays($days - 1)->startOfDay();

        // Current period sales
        $currentSales = Sale::where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$currentStart, $currentEnd])
            ->selectRaw('DATE(sale_date) as date, COUNT(*) as count, SUM(grand_total) as revenue')
            ->groupBy(DB::raw('DATE(sale_date)'))
            ->orderBy('date', 'ASC')
            ->get();

        $currentRevenue = (float) Sale::where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$currentStart, $currentEnd])
            ->sum('grand_total');

        $currentCount = (int) Sale::where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$currentStart, $currentEnd])
            ->count();

        // Previous period sales for growth comparison
        $prevRevenue = (float) Sale::where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$previousStart, $previousEnd])
            ->sum('grand_total');

        $prevCount = (int) Sale::where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$previousStart, $previousEnd])
            ->count();

        // Mathematically safe percentage change
        $revenueGrowthPct = $prevRevenue > 0
            ? round((($currentRevenue - $prevRevenue) / $prevRevenue) * 100, 2)
            : ($currentRevenue > 0 ? 100.0 : 0.0);

        $countGrowthPct = $prevCount > 0
            ? round((($currentCount - $prevCount) / $prevCount) * 100, 2)
            : ($currentCount > 0 ? 100.0 : 0.0);

        // Build continuous date timeline for chart
        $timeline = [];
        $temp = $currentStart->copy();
        $currentSalesMap = $currentSales->keyBy('date');

        while ($temp->lte($currentEnd)) {
            $d = $temp->format('Y-m-d');
            $rec = $currentSalesMap->get($d);
            $timeline[] = [
                'date' => $d,
                'label' => $temp->format('M d'),
                'revenue' => $rec ? (float) $rec->revenue : 0.0,
                'count' => $rec ? (int) $rec->count : 0,
            ];
            $temp->addDay();
        }

        return [
            'period' => $period,
            'days' => $days,
            'current_start' => $currentStart->toDateString(),
            'current_end' => $currentEnd->toDateString(),
            'previous_start' => $previousStart->toDateString(),
            'previous_end' => $previousEnd->toDateString(),
            'current_revenue' => $currentRevenue,
            'previous_revenue' => $prevRevenue,
            'revenue_growth_percent' => $revenueGrowthPct,
            'current_orders' => $currentCount,
            'previous_orders' => $prevCount,
            'order_growth_percent' => $countGrowthPct,
            'avg_order_value' => $currentCount > 0 ? round($currentRevenue / $currentCount, 2) : 0.0,
            'timeline' => $timeline,
        ];
    }

    /**
     * Get Purchase vs Sales procurement trend.
     */
    public static function getProcurementTrend(string $period = '30_days'): array
    {
        $salesTrend = self::getSalesTrend($period);
        $currentStart = Carbon::parse($salesTrend['current_start'])->startOfDay();
        $currentEnd = Carbon::parse($salesTrend['current_end'])->endOfDay();

        $purchases = Purchase::where('status', '!=', 'cancelled')
            ->whereBetween('purchase_date', [$currentStart, $currentEnd])
            ->selectRaw('DATE(purchase_date) as date, COUNT(*) as count, SUM(grand_total) as spend')
            ->groupBy(DB::raw('DATE(purchase_date)'))
            ->orderBy('date', 'ASC')
            ->get()
            ->keyBy('date');

        $totalPurchases = (float) Purchase::where('status', '!=', 'cancelled')
            ->whereBetween('purchase_date', [$currentStart, $currentEnd])
            ->sum('grand_total');

        $procurementTimeline = [];
        foreach ($salesTrend['timeline'] as $item) {
            $p = $purchases->get($item['date']);
            $procurementTimeline[] = [
                'date' => $item['date'],
                'label' => $item['label'],
                'sales_revenue' => $item['revenue'],
                'procurement_spend' => $p ? (float) $p->spend : 0.0,
                'purchase_count' => $p ? (int) $p->count : 0,
            ];
        }

        return [
            'period' => $period,
            'total_sales' => $salesTrend['current_revenue'],
            'total_procurement' => $totalPurchases,
            'timeline' => $procurementTimeline,
        ];
    }

    /**
     * Demand & Velocity Analysis for Medicines.
     */
    public static function getDemandAnalysis(int $days = 30): array
    {
        $timezone = Setting::get('app_timezone', config('app.timezone', 'UTC'));
        $now = Carbon::now($timezone);
        $startDate = $now->copy()->subDays($days)->startOfDay();

        // Historical units sold per medicine in the window
        $sales = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.status', '!=', 'cancelled')
            ->where('sales.sale_date', '>=', $startDate)
            ->selectRaw('sale_items.medicine_id, SUM(sale_items.quantity) as total_sold, SUM(sale_items.subtotal) as total_revenue, COUNT(DISTINCT sales.id) as sale_frequency')
            ->groupBy('sale_items.medicine_id')
            ->get()
            ->keyBy('medicine_id');

        // Historical units returned per medicine in the window
        $returns = SalesReturnItem::join('sales_returns', 'sales_return_items.sales_return_id', '=', 'sales_returns.id')
            ->whereIn('sales_returns.status', ['approved', 'completed'])
            ->where('sales_returns.created_at', '>=', $startDate)
            ->selectRaw('sales_return_items.medicine_id, SUM(sales_return_items.return_quantity) as total_returned')
            ->groupBy('sales_return_items.medicine_id')
            ->get()
            ->keyBy('medicine_id');

        $allMedicines = Medicine::with(['category', 'generic', 'manufacturer', 'batches'])->get();

        $analysis = [];
        $fastThreshold = 30; // units sold in window
        $slowThreshold = 5;  // units sold in window

        foreach ($allMedicines as $med) {
            $soldRecord = $sales->get($med->id);
            $grossSold = $soldRecord ? (float) $soldRecord->total_sold : 0.0;
            $revenue = $soldRecord ? (float) $soldRecord->total_revenue : 0.0;
            $frequency = $soldRecord ? (int) $soldRecord->sale_frequency : 0;

            $returnedRecord = $returns->get($med->id);
            $returnedQty = $returnedRecord ? (float) $returnedRecord->total_returned : 0.0;

            $netSold = max(0, $grossSold - $returnedQty);
            $avgDailyDemand = round($netSold / max(1, $days), 2);

            // Sellable stock (only active/near_expiry, unexpired, non-recalled batches)
            $sellableStock = (float) $med->batches
                ->filter(function ($b) use ($now) {
                    $statusVal = is_object($b->status) && isset($b->status->value) ? $b->status->value : (string) $b->status;
                    $isExpired = $b->expiry_date ? Carbon::parse($b->expiry_date)->lte($now) : false;
                    return !in_array($statusVal, ['expired', 'recalled', 'depleted'], true)
                        && !$isExpired
                        && !$b->is_blocked
                        && !$b->is_recalled;
                })
                ->sum('available_quantity');

            // Category assignment
            if ($netSold >= $fastThreshold) {
                $velocityClass = 'fast';
                $velocityBadge = 'Fast Moving';
            } elseif ($netSold >= $slowThreshold) {
                $velocityClass = 'moderate';
                $velocityBadge = 'Moderate Moving';
            } elseif ($netSold > 0) {
                $velocityClass = 'slow';
                $velocityBadge = 'Slow Moving';
            } else {
                $velocityClass = 'non_moving';
                $velocityBadge = 'Non-Moving';
            }

            // Days of stock calculation: sellable stock / average daily demand
            $daysOfStock = null;
            if ($avgDailyDemand > 0) {
                $daysOfStock = round($sellableStock / $avgDailyDemand, 1);
            }

            // Stockout risk
            $stockoutRisk = 'LOW';
            $reorderLevel = (float) ($med->reorder_level ?? 10);

            if ($sellableStock <= 0) {
                $stockoutRisk = 'CRITICAL';
            } elseif ($daysOfStock !== null && $daysOfStock <= 3) {
                $stockoutRisk = 'CRITICAL';
            } elseif ($daysOfStock !== null && $daysOfStock <= 7) {
                $stockoutRisk = 'HIGH';
            } elseif ($sellableStock <= $reorderLevel) {
                $stockoutRisk = 'MEDIUM';
            } else {
                $stockoutRisk = 'LOW';
            }

            $analysis[] = [
                'medicine_id' => $med->id,
                'name' => $med->name,
                'generic' => $med->generic?->name ?? '—',
                'category' => $med->category?->name ?? '—',
                'manufacturer' => $med->manufacturer?->name ?? '—',
                'current_stock' => (float) $sellableStock,
                'reorder_level' => $reorderLevel,
                'units_sold' => $netSold,
                'gross_revenue' => $revenue,
                'sale_frequency' => $frequency,
                'avg_daily_demand' => $avgDailyDemand,
                'days_of_stock' => $daysOfStock,
                'velocity_class' => $velocityClass,
                'velocity_badge' => $velocityBadge,
                'stockout_risk' => $stockoutRisk,
            ];
        }

        // Sort by units sold descending
        usort($analysis, fn($a, $b) => $b['units_sold'] <=> $a['units_sold']);

        $fastMoving = array_values(array_filter($analysis, fn($x) => $x['velocity_class'] === 'fast'));
        $slowMoving = array_values(array_filter($analysis, fn($x) => $x['velocity_class'] === 'slow'));
        $nonMoving = array_values(array_filter($analysis, fn($x) => $x['velocity_class'] === 'non_moving'));
        $atRisk = array_values(array_filter($analysis, fn($x) => in_array($x['stockout_risk'], ['HIGH', 'CRITICAL'])));

        return [
            'days_window' => $days,
            'total_medicines' => count($analysis),
            'fast_count' => count($fastMoving),
            'slow_count' => count($slowMoving),
            'non_moving_count' => count($nonMoving),
            'stockout_risk_count' => count($atRisk),
            'items' => $analysis,
            'fast_moving' => $fastMoving,
            'slow_moving' => $slowMoving,
            'non_moving' => $nonMoving,
            'at_risk' => $atRisk,
        ];
    }

    /**
     * Decision-Support Reorder Recommendations.
     */
    public static function getReorderRecommendations(int $leadTimeDays = 5, int $safetyBufferDays = 7): array
    {
        $demandAnalysis = self::getDemandAnalysis(30);
        $recommendations = [];

        // Check pending purchase quantities by medicine
        $pendingPOs = PurchaseItem::join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->whereIn('purchases.status', ['pending', 'ordered'])
            ->selectRaw('purchase_items.medicine_id, SUM(purchase_items.quantity) as pending_qty')
            ->groupBy('purchase_items.medicine_id')
            ->get()
            ->keyBy('medicine_id');

        foreach ($demandAnalysis['items'] as $item) {
            $pendingRec = $pendingPOs->get($item['medicine_id']);
            $pendingQty = $pendingRec ? (float) $pendingRec->pending_qty : 0.0;

            $stock = $item['current_stock'];
            $reorderLevel = $item['reorder_level'];
            $dailyDemand = $item['avg_daily_demand'];

            // Needed buffer = (Lead Time + Safety Days) * Daily Demand
            $leadDemand = ($leadTimeDays + $safetyBufferDays) * $dailyDemand;
            $targetStock = max($reorderLevel, $leadDemand);

            $effectiveStock = $stock + $pendingQty;

            if ($effectiveStock < $targetStock || $stock <= $reorderLevel) {
                $suggestedQty = (int) ceil(max(10, $targetStock - $effectiveStock));

                $urgency = match (true) {
                    $stock <= 0 => 'CRITICAL',
                    $item['days_of_stock'] !== null && $item['days_of_stock'] <= 3 => 'CRITICAL',
                    $stock <= ($reorderLevel / 2) => 'HIGH',
                    default => 'MEDIUM',
                };

                // Find last supplier
                $lastPurchaseItem = PurchaseItem::join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
                    ->where('purchase_items.medicine_id', $item['medicine_id'])
                    ->whereIn('purchases.status', ['received', 'completed'])
                    ->orderBy('purchases.purchase_date', 'DESC')
                    ->select('purchases.supplier_id', 'purchase_items.unit_cost')
                    ->first();

                $supplier = null;
                $estimatedUnitCost = 0.0;
                if ($lastPurchaseItem && $lastPurchaseItem->supplier_id) {
                    $supplier = Supplier::find($lastPurchaseItem->supplier_id);
                    $estimatedUnitCost = (float) $lastPurchaseItem->unit_cost;
                }

                $recommendations[] = [
                    'medicine_id' => $item['medicine_id'],
                    'name' => $item['name'],
                    'generic' => $item['generic'],
                    'current_stock' => $stock,
                    'pending_incoming' => $pendingQty,
                    'reorder_level' => $reorderLevel,
                    'avg_daily_demand' => $dailyDemand,
                    'days_of_stock' => $item['days_of_stock'],
                    'suggested_quantity' => $suggestedQty,
                    'urgency' => $urgency,
                    'primary_supplier' => $supplier?->company_name ?? $supplier?->name ?? 'Unassigned',
                    'supplier_id' => $supplier?->id,
                    'estimated_unit_cost' => $estimatedUnitCost,
                    'estimated_total_cost' => round($suggestedQty * $estimatedUnitCost, 2),
                    'reason' => $stock <= 0
                        ? 'Completely out of sellable stock'
                        : "Stock ($stock) below reorder threshold ($reorderLevel) with estimated {$item['days_of_stock']} days remaining",
                ];
            }
        }

        // Sort by urgency: CRITICAL first, then HIGH, then MEDIUM
        usort($recommendations, function ($a, $b) {
            $weights = ['CRITICAL' => 3, 'HIGH' => 2, 'MEDIUM' => 1];
            return ($weights[$b['urgency']] ?? 0) <=> ($weights[$a['urgency']] ?? 0);
        });

        return [
            'lead_time_days' => $leadTimeDays,
            'safety_buffer_days' => $safetyBufferDays,
            'total_recommendations' => count($recommendations),
            'critical_count' => count(array_filter($recommendations, fn($r) => $r['urgency'] === 'CRITICAL')),
            'high_count' => count(array_filter($recommendations, fn($r) => $r['urgency'] === 'HIGH')),
            'items' => $recommendations,
        ];
    }

    /**
     * Expiry Risk Analysis.
     */
    public static function getExpiryRiskAnalysis(): array
    {
        $timezone = Setting::get('app_timezone', config('app.timezone', 'UTC'));
        $now = Carbon::now($timezone);
        $nearExpiryDays = (int) Setting::get('near_expiry_alert_days', 60);

        // Batches expiring within nearExpiryDays
        $batches = MedicineBatch::with(['medicine.generic'])
            ->where('available_quantity', '>', 0)
            ->where('expiry_date', '<=', $now->copy()->addDays($nearExpiryDays)->toDateString())
            ->orderBy('expiry_date', 'ASC')
            ->get();

        $items = [];
        $totalCostAtRisk = 0.0;

        foreach ($batches as $batch) {
            $expiry = Carbon::parse($batch->expiry_date, $timezone);
            $daysRemaining = (int) $now->diffInDays($expiry, false);

            $cost = (float) $batch->purchase_cost;
            $stock = (float) $batch->available_quantity;
            $valueAtRisk = round($stock * $cost, 2);
            $totalCostAtRisk += $valueAtRisk;

            $soldLast30 = (float) SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
                ->where('sale_items.medicine_id', $batch->medicine_id)
                ->where('sales.status', '!=', 'cancelled')
                ->where('sales.sale_date', '>=', $now->copy()->subDays(30))
                ->sum('sale_items.quantity');

            $dailyRunRate = $soldLast30 / 30.0;
            $daysToExhaust = $dailyRunRate > 0 ? round($stock / $dailyRunRate, 1) : null;

            if ($daysRemaining < 0) {
                $riskLevel = 'CRITICAL';
                $explanation = 'Batch has already expired. Sellable status blocked.';
            } elseif ($daysRemaining <= 15) {
                $riskLevel = 'CRITICAL';
                $explanation = "Expires in $daysRemaining days with $stock units remaining.";
            } elseif ($daysToExhaust !== null && $daysToExhaust > $daysRemaining) {
                $riskLevel = 'HIGH';
                $explanation = "Projected to take $daysToExhaust days to sell at current pace, but expires in $daysRemaining days.";
            } elseif ($daysRemaining <= 30) {
                $riskLevel = 'MEDIUM';
                $explanation = "Expires in $daysRemaining days. Monitor depletion rate.";
            } else {
                $riskLevel = 'LOW';
                $explanation = "Expires in $daysRemaining days with acceptable velocity.";
            }

            $items[] = [
                'batch_id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'medicine_id' => $batch->medicine_id,
                'medicine_name' => $batch->medicine?->name ?? '—',
                'generic_name' => $batch->medicine?->generic?->name ?? '—',
                'current_stock' => $stock,
                'unit_buy_price' => $cost,
                'expiry_date' => $batch->expiry_date,
                'days_remaining' => $daysRemaining,
                'value_at_risk' => $valueAtRisk,
                'risk_level' => $riskLevel,
                'explanation' => $explanation,
            ];
        }

        usort($items, function ($a, $b) {
            $weights = ['CRITICAL' => 4, 'HIGH' => 3, 'MEDIUM' => 2, 'LOW' => 1];
            return ($weights[$b['risk_level']] ?? 0) <=> ($weights[$a['risk_level']] ?? 0);
        });

        return [
            'threshold_days' => $nearExpiryDays,
            'total_batches_at_risk' => count($items),
            'total_cost_at_risk' => round($totalCostAtRisk, 2),
            'critical_count' => count(array_filter($items, fn($x) => $x['risk_level'] === 'CRITICAL')),
            'high_count' => count(array_filter($items, fn($x) => $x['risk_level'] === 'HIGH')),
            'medium_count' => count(array_filter($items, fn($x) => $x['risk_level'] === 'MEDIUM')),
            'items' => $items,
        ];
    }

    /**
     * Profitability Breakdown Analytics (gated behind profit.view).
     */
    public static function getProfitabilityAnalysis(int $days = 30): array
    {
        $timezone = Setting::get('app_timezone', config('app.timezone', 'UTC'));
        $now = Carbon::now($timezone);
        $startDate = $now->copy()->subDays($days)->startOfDay();

        $items = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('medicines', 'sale_items.medicine_id', '=', 'medicines.id')
            ->leftJoin('medicine_categories', 'medicines.category_id', '=', 'medicine_categories.id')
            ->leftJoin('manufacturers', 'medicines.manufacturer_id', '=', 'manufacturers.id')
            ->where('sales.status', '!=', 'cancelled')
            ->where('sales.sale_date', '>=', $startDate)
            ->selectRaw('
                sale_items.medicine_id,
                medicines.name as medicine_name,
                medicine_categories.name as category_name,
                manufacturers.name as manufacturer_name,
                SUM(sale_items.quantity) as units_sold,
                SUM(sale_items.subtotal) as revenue,
                SUM(sale_items.quantity * COALESCE(sale_items.unit_cost, 0)) as total_cogs
            ')
            ->groupBy('sale_items.medicine_id', 'medicines.name', 'medicine_categories.name', 'manufacturers.name')
            ->get();

        $totalRevenue = 0.0;
        $totalCogs = 0.0;
        $byMedicine = [];
        $byCategory = [];
        $byManufacturer = [];

        foreach ($items as $row) {
            $rev = (float) $row->revenue;
            $cogs = (float) $row->total_cogs;
            $profit = $rev - $cogs;
            $marginPct = $rev > 0 ? round(($profit / $rev) * 100, 2) : 0.0;

            $totalRevenue += $rev;
            $totalCogs += $cogs;

            $byMedicine[] = [
                'medicine_id' => $row->medicine_id,
                'name' => $row->medicine_name,
                'category' => $row->category_name ?? 'Unassigned',
                'units_sold' => (float) $row->units_sold,
                'revenue' => $rev,
                'cogs' => $cogs,
                'gross_profit' => round($profit, 2),
                'margin_percent' => $marginPct,
            ];

            // Group by category
            $catName = $row->category_name ?? 'Unassigned';
            if (!isset($byCategory[$catName])) {
                $byCategory[$catName] = ['name' => $catName, 'revenue' => 0.0, 'cogs' => 0.0, 'profit' => 0.0, 'units' => 0];
            }
            $byCategory[$catName]['revenue'] += $rev;
            $byCategory[$catName]['cogs'] += $cogs;
            $byCategory[$catName]['profit'] += $profit;
            $byCategory[$catName]['units'] += (float) $row->units_sold;

            // Group by manufacturer
            $mfgName = $row->manufacturer_name ?? 'Unassigned';
            if (!isset($byManufacturer[$mfgName])) {
                $byManufacturer[$mfgName] = ['name' => $mfgName, 'revenue' => 0.0, 'cogs' => 0.0, 'profit' => 0.0, 'units' => 0];
            }
            $byManufacturer[$mfgName]['revenue'] += $rev;
            $byManufacturer[$mfgName]['cogs'] += $cogs;
            $byManufacturer[$mfgName]['profit'] += $profit;
            $byManufacturer[$mfgName]['units'] += (float) $row->units_sold;
        }

        usort($byMedicine, fn($a, $b) => $b['gross_profit'] <=> $a['gross_profit']);

        $categoryList = array_values(array_map(function ($cat) {
            $cat['revenue'] = round($cat['revenue'], 2);
            $cat['cogs'] = round($cat['cogs'], 2);
            $cat['profit'] = round($cat['profit'], 2);
            $cat['margin_percent'] = $cat['revenue'] > 0 ? round(($cat['profit'] / $cat['revenue']) * 100, 2) : 0.0;
            return $cat;
        }, $byCategory));
        usort($categoryList, fn($a, $b) => $b['profit'] <=> $a['profit']);

        $totalProfit = $totalRevenue - $totalCogs;
        $overallMarginPct = $totalRevenue > 0 ? round(($totalProfit / $totalRevenue) * 100, 2) : 0.0;

        return [
            'period_days' => $days,
            'total_revenue' => round($totalRevenue, 2),
            'total_cogs' => round($totalCogs, 2),
            'total_gross_profit' => round($totalProfit, 2),
            'overall_margin_percent' => $overallMarginPct,
            'medicines' => $byMedicine,
            'categories' => $categoryList,
            'manufacturers' => array_values($byManufacturer),
        ];
    }

    /**
     * Supplier Price Comparison & Procurement Analytics.
     */
    public static function getSupplierPriceComparison(?int $medicineId = null): array
    {
        $query = PurchaseItem::join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->join('suppliers', 'purchases.supplier_id', '=', 'suppliers.id')
            ->join('medicines', 'purchase_items.medicine_id', '=', 'medicines.id')
            ->whereIn('purchases.status', ['received', 'completed']);

        if ($medicineId) {
            $query->where('purchase_items.medicine_id', $medicineId);
        }

        $records = $query->select(
            'medicines.id as medicine_id',
            'medicines.name as medicine_name',
            'suppliers.id as supplier_id',
            DB::raw('COALESCE(suppliers.company_name, suppliers.name) as supplier_name'),
            'purchase_items.unit_cost',
            'purchase_items.quantity',
            'purchases.purchase_date',
            'purchases.purchase_number'
        )
            ->orderBy('purchases.purchase_date', 'DESC')
            ->get();

        $grouped = [];
        foreach ($records as $r) {
            $medId = $r->medicine_id;
            if (!isset($grouped[$medId])) {
                $grouped[$medId] = [
                    'medicine_id' => $medId,
                    'medicine_name' => $r->medicine_name,
                    'history' => [],
                    'suppliers' => [],
                    'min_price' => (float) $r->unit_cost,
                    'max_price' => (float) $r->unit_cost,
                ];
            }

            $price = (float) $r->unit_cost;
            $grouped[$medId]['min_price'] = min($grouped[$medId]['min_price'], $price);
            $grouped[$medId]['max_price'] = max($grouped[$medId]['max_price'], $price);

            $grouped[$medId]['history'][] = [
                'supplier_name' => $r->supplier_name,
                'supplier_id' => $r->supplier_id,
                'price' => $price,
                'quantity' => (float) $r->quantity,
                'date' => $r->purchase_date,
                'purchase_number' => $r->purchase_number,
            ];

            if (!isset($grouped[$medId]['suppliers'][$r->supplier_id])) {
                $grouped[$medId]['suppliers'][$r->supplier_id] = [
                    'name' => $r->supplier_name,
                    'last_price' => $price,
                    'last_date' => $r->purchase_date,
                ];
            }
        }

        return array_values($grouped);
    }

    /**
     * Deterministic, Explainable Sales Forecasting.
     */
    public static function getSalesForecast(int $horizonDays = 7, int $historyDays = 30): array
    {
        $timezone = Setting::get('app_timezone', config('app.timezone', 'UTC'));
        $now = Carbon::now($timezone);
        $start = $now->copy()->subDays($historyDays)->startOfDay();

        // Get daily sales
        $daily = Sale::where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$start, $now])
            ->selectRaw('DATE(sale_date) as d, SUM(grand_total) as revenue, COUNT(*) as orders')
            ->groupBy(DB::raw('DATE(sale_date)'))
            ->orderBy('d', 'ASC')
            ->pluck('revenue', 'd')
            ->toArray();

        $activeSalesDays = count($daily);

        if ($activeSalesDays < 3) {
            return [
                'status' => 'insufficient_data',
                'message' => 'Insufficient historical sales data for a reliable forecast (minimum 3 active sales days required).',
                'horizon_days' => $horizonDays,
                'history_days' => $historyDays,
                'historical_daily_avg' => 0.0,
                'forecast_points' => [],
                'projected_total' => 0.0,
                'confidence' => 'none',
                'method' => 'Weighted Moving Average + Linear Trend Extrapolation',
            ];
        }

        $values = [];
        $temp = $start->copy();
        while ($temp->lte($now)) {
            $key = $temp->format('Y-m-d');
            $values[] = (float) ($daily[$key] ?? 0.0);
            $temp->addDay();
        }

        $n = count($values);
        $totalHistorical = array_sum($values);
        $historicalDailyAvg = round($totalHistorical / max(1, $n), 2);

        $recentWindow = min(7, $n);
        $recentValues = array_slice($values, -$recentWindow);
        $weights = range(1, $recentWindow);
        $weightSum = array_sum($weights);

        $weightedSum = 0;
        foreach ($recentValues as $idx => $val) {
            $weightedSum += $val * $weights[$idx];
        }
        $weightedAvg = $weightSum > 0 ? $weightedSum / $weightSum : $historicalDailyAvg;

        $slope = 0.0;
        if ($n >= 7) {
            $firstHalf = array_slice($values, 0, (int) ($n / 2));
            $secondHalf = array_slice($values, (int) ($n / 2));
            $avg1 = count($firstHalf) > 0 ? array_sum($firstHalf) / count($firstHalf) : 0;
            $avg2 = count($secondHalf) > 0 ? array_sum($secondHalf) / count($secondHalf) : 0;
            $slope = ($avg2 - $avg1) / max(1, (int) ($n / 2));
            $slope = max(-($weightedAvg * 0.1), min($weightedAvg * 0.1, $slope));
        }

        $forecastPoints = [];
        $projectedTotal = 0.0;
        $forecastDate = $now->copy();

        for ($i = 1; $i <= $horizonDays; $i++) {
            $forecastDate->addDay();
            $projected = max(0, $weightedAvg + ($slope * $i));
            $projected = round($projected, 2);
            $projectedTotal += $projected;

            $forecastPoints[] = [
                'day_index' => $i,
                'date' => $forecastDate->format('Y-m-d'),
                'label' => $forecastDate->format('M d'),
                'projected_revenue' => $projected,
                'type' => 'Estimated / Forecast',
            ];
        }

        $trendDirection = $slope > 1 ? 'Upward (Growth)' : ($slope < -1 ? 'Downward' : 'Stable');

        return [
            'status' => 'success',
            'horizon_days' => $horizonDays,
            'history_days' => $historyDays,
            'historical_daily_avg' => $historicalDailyAvg,
            'projected_daily_avg' => round($projectedTotal / max(1, $horizonDays), 2),
            'projected_total' => round($projectedTotal, 2),
            'trend_direction' => $trendDirection,
            'slope_per_day' => round($slope, 2),
            'confidence' => $n >= 20 ? 'High' : ($n >= 7 ? 'Moderate' : 'Preliminary'),
            'method' => 'Weighted Moving Average + Linear Trend Extrapolation',
            'explanation' => "Based on $historyDays days of historical sales with $activeSalesDays active trading dates. Trend direction is $trendDirection.",
            'forecast_points' => $forecastPoints,
        ];
    }
}
