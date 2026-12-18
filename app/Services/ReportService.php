<?php

namespace App\Services;

use App\Models\Account;
use App\Models\CashShift;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\GenericName;
use App\Models\OtherIncome;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReportService
{
    /**
     * Parse date range filters considering business timezone.
     */
    public static function parseDateRange(array $filters): array
    {
        $timezone = Setting::get('app_timezone', config('app.timezone', 'UTC'));
        $preset = $filters['date_preset'] ?? $filters['period'] ?? null;
        $now = Carbon::now($timezone);

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $start = Carbon::parse($filters['start_date'], $timezone)->startOfDay();
            $end = Carbon::parse($filters['end_date'], $timezone)->endOfDay();
            return [
                'start' => $start,
                'end' => $end,
                'preset' => 'custom',
                'label' => $start->format('M d, Y') . ' — ' . $end->format('M d, Y'),
            ];
        }

        switch ($preset) {
            case 'today':
                $start = $now->copy()->startOfDay();
                $end = $now->copy()->endOfDay();
                $label = 'Today (' . $now->format('M d, Y') . ')';
                break;
            case 'yesterday':
                $start = $now->copy()->subDay()->startOfDay();
                $end = $now->copy()->subDay()->endOfDay();
                $label = 'Yesterday (' . $start->format('M d, Y') . ')';
                break;
            case 'this_week':
                $start = $now->copy()->startOfWeek();
                $end = $now->copy()->endOfWeek();
                $label = 'This Week (' . $start->format('M d') . ' - ' . $end->format('M d') . ')';
                break;
            case 'this_month':
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfMonth();
                $label = 'This Month (' . $now->format('F Y') . ')';
                break;
            case 'last_month':
                $start = $now->copy()->subMonth()->startOfMonth();
                $end = $now->copy()->subMonth()->endOfMonth();
                $label = 'Last Month (' . $start->format('F Y') . ')';
                break;
            case 'last_30_days':
                $start = $now->copy()->subDays(29)->startOfDay();
                $end = $now->copy()->endOfDay();
                $label = 'Last 30 Days';
                break;
            case 'this_year':
                $start = $now->copy()->startOfYear();
                $end = $now->copy()->endOfYear();
                $label = 'This Year (' . $now->format('Y') . ')';
                break;
            case 'last_7_days':
            default:
                $preset = 'last_7_days';
                $start = $now->copy()->subDays(6)->startOfDay();
                $end = $now->copy()->endOfDay();
                $label = 'Last 7 Days';
                break;
        }

        return [
            'start' => $start,
            'end' => $end,
            'preset' => $preset,
            'label' => $label,
        ];
    }

    /**
     * 1. Detailed Sales Report with Return Adjustments.
     */
    public static function getSalesReport(array $filters): array
    {
        $dates = self::parseDateRange($filters);

        $query = Sale::with(['customer', 'cashier', 'payments.paymentMethod'])
            ->whereBetween('sale_date', [$dates['start'], $dates['end']])
            ->where('status', '!=', 'cancelled');

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }
        if (!empty($filters['cashier_id'])) {
            $query->where('cashier_id', $filters['cashier_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }
        if (!empty($filters['payment_method_id'])) {
            $query->whereHas('payments', function ($q) use ($filters) {
                $q->where('payment_method_id', $filters['payment_method_id']);
            });
        }

        $grossSales = (float) (clone $query)->sum('subtotal');
        $discounts = (float) (clone $query)->sum('discount_amount');
        $tax = (float) (clone $query)->sum('tax_amount');
        $totalCharged = (float) (clone $query)->sum('grand_total');
        $paid = (float) (clone $query)->sum('paid_amount');
        $due = (float) (clone $query)->sum('due_amount');
        $salesCount = (int) (clone $query)->count();

        // Calculate sales returns within same period
        $returnQuery = SalesReturn::whereBetween('created_at', [$dates['start'], $dates['end']])
            ->whereIn('status', ['approved', 'completed']);
        if (!empty($filters['customer_id'])) {
            $returnQuery->where('customer_id', $filters['customer_id']);
        }
        $returnsAmount = (float) $returnQuery->sum('total_refund_amount');

        $netSales = ($grossSales - $discounts) - $returnsAmount;
        $avgSaleValue = $salesCount > 0 ? round($netSales / $salesCount, 2) : 0.00;

        $sales = $query->latest('sale_date')->paginate(25)->withQueryString();

        return [
            'dates' => $dates,
            'date_range' => $dates,
            'summary' => [
                'gross_sales' => $grossSales,
                'discounts' => $discounts,
                'tax' => $tax,
                'total_charged' => $totalCharged,
                'returns_amount' => $returnsAmount,
                'returns' => $returnsAmount,
                'net_sales' => $netSales,
                'paid_amount' => $paid,
                'paid' => $paid,
                'due_amount' => $due,
                'due' => $due,
                'sales_count' => $salesCount,
                'avg_sale_value' => $avgSaleValue,
            ],
            'sales' => $sales,
        ];
    }

    /**
     * 2. Detailed Purchase / Procurement Report.
     */
    public static function getPurchaseReport(array $filters = []): array
    {
        $dates = self::parseDateRange($filters);

        $query = Purchase::with(['supplier', 'creator', 'items.medicine'])
            ->whereBetween('purchase_date', [$dates['start'], $dates['end']])
            ->where('status', '!=', 'cancelled');

        if (!empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }
        if (!empty($filters['received_by'])) {
            $query->where('created_by', $filters['received_by']);
        }

        $totalPurchases = (float) (clone $query)->sum('grand_total');
        $paid = (float) (clone $query)->sum('paid_amount');
        $due = (float) (clone $query)->sum('due_amount');
        $count = (int) (clone $query)->count();

        // Calculate purchase returns in the same period
        $returnQuery = PurchaseReturn::whereBetween('created_at', [$dates['start'], $dates['end']])
            ->where('status', 'completed');
        if (!empty($filters['supplier_id'])) {
            $returnQuery->where('supplier_id', $filters['supplier_id']);
        }
        $returnsAmount = (float) $returnQuery->sum('total_amount');
        $netProcurement = $totalPurchases - $returnsAmount;

        $purchases = $query->latest('purchase_date')->paginate(25)->withQueryString();

        return [
            'dates' => $dates,
            'date_range' => $dates,
            'summary' => [
                'total_purchases' => $totalPurchases,
                'purchases' => $totalPurchases,
                'paid_amount' => $paid,
                'paid' => $paid,
                'due_amount' => $due,
                'due' => $due,
                'returns_amount' => $returnsAmount,
                'returns' => $returnsAmount,
                'net_procurement' => $netProcurement,
                'net_purchases' => $netProcurement,
                'purchase_count' => $count,
                'avg_purchase_value' => $count > 0 ? round($netProcurement / $count, 2) : 0.00,
            ],
            'purchases' => $purchases,
        ];
    }

    /**
     * 3. Profit Report (Protected by profit.view).
     * Formula:
     * Gross Sales - Sales Returns = Net Sales
     * Net Sales - COGS (historical) = Gross Profit
     * Gross Profit + Other Income - Expenses = Net Profit
     */
    public static function getProfitReport(array $filters): array
    {
        $dates = self::parseDateRange($filters);

        // Sales in period
        $salesQuery = Sale::whereBetween('sale_date', [$dates['start'], $dates['end']])
            ->where('status', '!=', 'cancelled');
        $grossSales = (float) (clone $salesQuery)->sum('grand_total');

        // Returns in period
        $returnsAmount = (float) SalesReturn::whereBetween('created_at', [$dates['start'], $dates['end']])
            ->whereIn('status', ['approved', 'completed'])
            ->sum('total_refund_amount');

        $netSales = max(0, $grossSales - $returnsAmount);

        // Historical COGS: sum of sale_items (unit_cost * base_quantity)
        $saleIds = (clone $salesQuery)->pluck('id');
        $cogsSales = (float) SaleItem::whereIn('sale_id', $saleIds)
            ->sum(DB::raw('unit_cost * base_quantity'));

        // Return COGS relief: sum of sales_return_items (joined with sale_items)
        $returnIds = SalesReturn::whereBetween('created_at', [$dates['start'], $dates['end']])
            ->whereIn('status', ['approved', 'completed'])
            ->pluck('id');
        $cogsReturns = (float) SalesReturnItem::whereIn('sales_return_id', $returnIds)
            ->join('sale_items', 'sales_return_items.sale_item_id', '=', 'sale_items.id')
            ->sum(DB::raw('sale_items.unit_cost * sales_return_items.base_quantity'));

        $netCogs = max(0, $cogsSales - $cogsReturns);
        $grossProfit = $netSales - $netCogs;
        $grossMarginPercent = $netSales > 0 ? round(($grossProfit / $netSales) * 100, 2) : 0.00;

        // Operating Expenses
        $operatingExpenses = (float) Expense::whereBetween('expense_date', [$dates['start'], $dates['end']])
            ->where('status', '!=', 'rejected')
            ->sum('amount');

        // Non-operating / Other Income
        $otherIncome = (float) OtherIncome::whereBetween('income_date', [$dates['start'], $dates['end']])
            ->sum('amount');

        $netProfit = $grossProfit + $otherIncome - $operatingExpenses;
        $netMarginPercent = $netSales > 0 ? round(($netProfit / $netSales) * 100, 2) : 0.00;

        // Daily breakdown for period
        $dailyBreakdown = [];
        $currentDay = $dates['start']->copy();
        while ($currentDay->lte($dates['end'])) {
            $dayStart = $currentDay->copy()->startOfDay();
            $dayEnd = $currentDay->copy()->endOfDay();
            $dayKey = $currentDay->format('Y-m-d');

            $daySaleIds = Sale::whereBetween('sale_date', [$dayStart, $dayEnd])
                ->where('status', '!=', 'cancelled')
                ->pluck('id');

            $dayRevenue = (float) Sale::whereIn('id', $daySaleIds)->sum('grand_total');
            $dayReturns = (float) SalesReturn::whereBetween('created_at', [$dayStart, $dayEnd])
                ->whereIn('status', ['approved', 'completed'])
                ->sum('total_refund_amount');
            $dayNetSales = max(0, $dayRevenue - $dayReturns);

            $dayCogs = (float) SaleItem::whereIn('sale_id', $daySaleIds)
                ->sum(DB::raw('unit_cost * base_quantity'));
            $dayGrossProfit = $dayNetSales - $dayCogs;

            $dayExpenses = (float) Expense::whereBetween('expense_date', [$dayStart, $dayEnd])
                ->where('status', '!=', 'rejected')
                ->sum('amount');
            $dayNetProfit = $dayGrossProfit - $dayExpenses;

            $dailyBreakdown[] = [
                'date' => $dayKey,
                'formatted_date' => $currentDay->format('M d, Y'),
                'revenue' => $dayNetSales,
                'cogs' => $dayCogs,
                'gross_profit' => $dayGrossProfit,
                'expenses' => $dayExpenses,
                'net_profit' => $dayNetProfit,
            ];

            $currentDay->addDay();
        }

        return [
            'dates' => $dates,
            'date_range' => $dates,
            'summary' => [
                'gross_sales' => $grossSales,
                'returns_amount' => $returnsAmount,
                'returns' => $returnsAmount,
                'net_sales' => $netSales,
                'cogs' => $netCogs,
                'gross_profit' => $grossProfit,
                'gross_margin_percent' => $grossMarginPercent,
                'operating_expenses' => $operatingExpenses,
                'expenses' => $operatingExpenses,
                'other_income' => $otherIncome,
                'net_profit' => $netProfit,
                'net_margin_percent' => $netMarginPercent,
            ],
            'daily_breakdown' => $dailyBreakdown,
        ];
    }

    /**
     * 4. Structured Profit & Loss (P&L) Financial Statement.
     */
    public static function getProfitAndLossReport(array $filters = []): array
    {
        $dates = self::parseDateRange($filters);

        // 1. Revenue
        $sales = Sale::whereBetween('sale_date', [$dates['start'], $dates['end']])
            ->where('status', '!=', 'cancelled');
        $grossSales = (float) (clone $sales)->sum('subtotal');
        $salesDiscounts = (float) (clone $sales)->sum('discount_amount');
        $salesTax = (float) (clone $sales)->sum('tax_amount');
        $salesReturns = (float) SalesReturn::whereBetween('created_at', [$dates['start'], $dates['end']])
            ->whereIn('status', ['approved', 'completed'])
            ->sum('total_refund_amount');
        $netRevenue = ($grossSales + $salesTax - $salesDiscounts) - $salesReturns;

        // 2. Cost of Goods Sold (COGS)
        $saleIds = (clone $sales)->pluck('id');
        $grossCogs = (float) SaleItem::whereIn('sale_id', $saleIds)
            ->sum(DB::raw('unit_cost * base_quantity'));
        $returnIds = SalesReturn::whereBetween('created_at', [$dates['start'], $dates['end']])
            ->whereIn('status', ['approved', 'completed'])
            ->pluck('id');
        $returnedCogsRelief = (float) SalesReturnItem::whereIn('sales_return_id', $returnIds)
            ->join('sale_items', 'sales_return_items.sale_item_id', '=', 'sale_items.id')
            ->sum(DB::raw('sale_items.unit_cost * sales_return_items.base_quantity'));
        $netCogs = max(0, $grossCogs - $returnedCogsRelief);

        // 3. Gross Profit
        $grossProfit = $netRevenue - $netCogs;

        // 4. Operating Expenses (Grouped by Category)
        $expensesByCategory = ExpenseCategory::withSum(['expenses' => function ($q) use ($dates) {
            $q->whereBetween('expense_date', [$dates['start'], $dates['end']])
              ->where('status', '!=', 'rejected');
        }], 'amount')->get()->mapWithKeys(function ($cat) {
            return [$cat->name => (float) ($cat->expenses_sum_amount ?? 0)];
        })->filter(fn($amt) => $amt > 0)->toArray();

        $totalOperatingExpenses = (float) Expense::whereBetween('expense_date', [$dates['start'], $dates['end']])
            ->where('status', '!=', 'rejected')
            ->sum('amount');

        // 5. Operating Income
        $operatingIncome = $grossProfit - $totalOperatingExpenses;

        // 6. Non-Operating / Other Income
        $otherIncome = (float) OtherIncome::whereBetween('income_date', [$dates['start'], $dates['end']])
            ->sum('amount');

        // 7. Net Profit / Loss
        $netProfitLoss = $operatingIncome + $otherIncome;

        return [
            'dates' => $dates,
            'date_range' => $dates,
            'revenue' => [
                'gross_sales' => $grossSales,
                'discounts' => $salesDiscounts,
                'tax' => $salesTax,
                'returns' => $salesReturns,
                'sales_returns' => $salesReturns,
                'net_sales' => $netRevenue,
                'net_revenue' => $netRevenue,
            ],
            'cogs' => [
                'gross_cogs' => $grossCogs,
                'returns_relief' => $returnedCogsRelief,
                'net_cogs' => $netCogs,
                'total_cogs' => $netCogs,
            ],
            'gross_profit' => $grossProfit,
            'operating_expenses' => [
                'by_category' => $expensesByCategory,
                'total' => $totalOperatingExpenses,
                'total_expenses' => $totalOperatingExpenses,
            ],
            'expenses' => [
                'by_category' => $expensesByCategory,
                'total' => $totalOperatingExpenses,
                'total_expenses' => $totalOperatingExpenses,
            ],
            'operating_income' => $operatingIncome,
            'other_income' => [
                'total_income' => $otherIncome,
                'amount' => $otherIncome,
            ],
            'net_profit_loss' => $netProfitLoss,
            'net_profit' => $netProfitLoss,
        ];
    }

    /**
     * 5. Inventory Valuation & Batch Stock Report.
     */
    public static function getInventoryReport(array $filters = []): array
    {
        $nearExpiryDays = (int) Setting::get('near_expiry_alert_days', 90);
        $now = Carbon::now();
        $nearExpiryDate = $now->copy()->addDays($nearExpiryDays)->toDateString();

        $query = MedicineBatch::with(['medicine.category', 'medicine.baseUnit', 'supplier'])
            ->where('available_quantity', '>', 0);

        if (!empty($filters['category_id'])) {
            $query->whereHas('medicine', function ($q) use ($filters) {
                $q->where('category_id', $filters['category_id']);
            });
        }
        if (!empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $totalBatches = (int) (clone $query)->count();
        $totalUnits = (float) (clone $query)->sum('available_quantity');
        $stockCostValue = (float) (clone $query)->sum(DB::raw('available_quantity * purchase_cost'));
        $retailValue = (float) (clone $query)->sum(DB::raw('available_quantity * selling_price'));
        $potentialMargin = max(0, $retailValue - $stockCostValue);

        // Medicine-level aggregates
        $totalMedicines = Medicine::count();
        $outOfStock = Medicine::whereDoesntHave('batches', function ($q) {
            $q->where('available_quantity', '>', 0)
              ->where('status', '!=', 'expired')
              ->where('is_blocked', 0)
              ->where('is_recalled', 0);
        })->count();

        $lowStock = Medicine::whereHas('batches')
            ->whereRaw('(SELECT COALESCE(SUM(available_quantity), 0) FROM medicine_batches WHERE medicine_batches.medicine_id = medicines.id AND status != "expired" AND is_blocked = 0 AND is_recalled = 0) <= reorder_level')
            ->count();

        $nearExpiryCount = MedicineBatch::where('available_quantity', '>', 0)
            ->where('status', '!=', 'expired')
            ->where('expiry_date', '>=', $now->toDateString())
            ->where('expiry_date', '<=', $nearExpiryDate)
            ->count();

        $expiredCount = MedicineBatch::where('available_quantity', '>', 0)
            ->where('expiry_date', '<', $now->toDateString())
            ->count();

        $batches = $query->orderBy('expiry_date', 'asc')->paginate(25)->withQueryString();

        $items = Medicine::with(['category', 'baseUnit'])
            ->get()
            ->map(function ($medicine) {
                $batches = MedicineBatch::where('medicine_id', $medicine->id)
                    ->where('available_quantity', '>', 0)
                    ->where('status', '!=', 'expired')
                    ->get();
                $totalStock = (float) $batches->sum('available_quantity');
                $costVal = (float) $batches->sum(fn ($b) => $b->available_quantity * $b->purchase_cost);
                $retailVal = (float) $batches->sum(fn ($b) => $b->available_quantity * $b->selling_price);
                return [
                    'medicine_id' => $medicine->id,
                    'medicine_name' => $medicine->name,
                    'total_stock' => $totalStock,
                    'cost_value' => $costVal,
                    'retail_value' => $retailVal,
                    'potential_profit' => max(0, $retailVal - $costVal),
                ];
            });

        return [
            'summary' => [
                'total_medicines' => $totalMedicines,
                'total_batches' => $totalBatches,
                'total_units' => $totalUnits,
                'stock_cost_value' => $stockCostValue,
                'total_cost_value' => $stockCostValue,
                'retail_value' => $retailValue,
                'potential_margin' => $potentialMargin,
                'low_stock' => $lowStock,
                'out_of_stock' => $outOfStock,
                'near_expiry' => $nearExpiryCount,
                'expired' => $expiredCount,
            ],
            'batches' => $batches,
            'items' => $items,
        ];
    }

    /**
     * 6. Stock Movement / Ledger Audit Trail Report.
     */
    public static function getStockMovementReport(array $filters): array
    {
        $dates = self::parseDateRange($filters);

        $query = StockMovement::with(['medicine', 'batch', 'unit', 'user'])
            ->whereBetween('created_at', [$dates['start'], $dates['end']]);

        if (!empty($filters['movement_type'])) {
            $query->where('movement_type', $filters['movement_type']);
        }
        if (!empty($filters['medicine_id'])) {
            $query->where('medicine_id', $filters['medicine_id']);
        }
        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        $totalIn = (float) (clone $query)->sum('quantity_in');
        $totalOut = (float) (clone $query)->sum('quantity_out');
        $totalCost = (float) (clone $query)->sum('total_cost');

        $movements = $query->latest('created_at')->paginate(30)->withQueryString();

        return [
            'dates' => $dates,
            'date_range' => $dates,
            'summary' => [
                'total_movements' => $movements->total(),
                'quantity_in' => $totalIn,
                'quantity_out' => $totalOut,
                'total_cost' => $totalCost,
            ],
            'movements' => $movements,
        ];
    }

    /**
     * 7. Low Stock Alerts & Suggested Reorder Quantities.
     */
    public static function getLowStockReport(): array
    {
        $medicines = Medicine::with(['category', 'baseUnit'])
            ->select('medicines.*')
            ->selectSub(function ($q) {
                $q->from('medicine_batches')
                  ->whereColumn('medicine_batches.medicine_id', 'medicines.id')
                  ->where('status', '!=', 'expired')
                  ->where('is_blocked', 0)
                  ->where('is_recalled', 0)
                  ->selectRaw('COALESCE(SUM(available_quantity), 0)');
            }, 'current_stock')
            ->havingRaw('current_stock <= reorder_level')
            ->orderBy('current_stock', 'asc')
            ->paginate(25);

        return [
            'total_low_stock' => $medicines->total(),
            'medicines' => $medicines,
        ];
    }

    /**
     * 8. Out of Stock Report (Zero Sellable Stock).
     */
    public static function getOutOfStockReport(): array
    {
        $medicines = Medicine::with(['category', 'baseUnit'])
            ->whereDoesntHave('batches', function ($q) {
                $q->where('available_quantity', '>', 0)
                  ->where('status', '!=', 'expired')
                  ->where('is_blocked', 0)
                  ->where('is_recalled', 0);
            })
            ->latest('id')
            ->paginate(25);

        return [
            'total_out_of_stock' => $medicines->total(),
            'medicines' => $medicines,
        ];
    }

    /**
     * 9. Near Expiry Batches Report.
     */
    public static function getNearExpiryReport(int $daysThreshold = null): array
    {
        $threshold = $daysThreshold ?? (int) Setting::get('near_expiry_alert_days', 90);
        $today = Carbon::now()->toDateString();
        $targetDate = Carbon::now()->addDays($threshold)->toDateString();

        $batchRecords = MedicineBatch::with(['medicine.category', 'medicine.generic', 'supplier'])
            ->where('available_quantity', '>', 0)
            ->where('status', '!=', 'expired')
            ->where('expiry_date', '>=', $today)
            ->where('expiry_date', '<=', $targetDate)
            ->orderBy('expiry_date', 'asc')
            ->get();

        $batches = $batchRecords->map(function ($b) use ($today) {
            $daysRemaining = Carbon::parse($b->expiry_date)->diffInDays(Carbon::parse($today));
            return [
                'id' => $b->id,
                'medicine_id' => $b->medicine_id,
                'medicine_name' => $b->medicine?->name,
                'generic' => $b->medicine?->generic?->name ?? '—',
                'batch_number' => $b->batch_number,
                'expiry_date' => $b->expiry_date ? Carbon::parse($b->expiry_date)->format('Y-m-d') : '—',
                'days_remaining' => $daysRemaining,
                'quantity' => (float) $b->available_quantity,
                'unit_cost' => (float) $b->purchase_cost,
                'cost_value' => (float) ($b->available_quantity * $b->purchase_cost),
                'supplier' => $b->supplier?->company_name ?? $b->supplier?->name ?? '—',
            ];
        });

        $costValueAtRisk = (float) $batches->sum('cost_value');

        return [
            'threshold_days' => $threshold,
            'total_near_expiry' => $batches->count(),
            'total_cost_value' => $costValueAtRisk,
            'cost_value_at_risk' => $costValueAtRisk,
            'batches' => $batches,
        ];
    }

    /**
     * 10. Expired Stock & Expiry Loss Report.
     */
    public static function getExpiredReport(): array
    {
        $today = Carbon::now()->toDateString();

        $batchRecords = MedicineBatch::with(['medicine.category', 'medicine.generic', 'supplier'])
            ->where('available_quantity', '>', 0)
            ->where('expiry_date', '<', $today)
            ->orderBy('expiry_date', 'desc')
            ->get();

        $batches = $batchRecords->map(function ($b) use ($today) {
            $daysExpired = Carbon::parse($today)->diffInDays(Carbon::parse($b->expiry_date));
            return [
                'id' => $b->id,
                'medicine_id' => $b->medicine_id,
                'medicine_name' => $b->medicine?->name,
                'generic' => $b->medicine?->generic?->name ?? '—',
                'batch_number' => $b->batch_number,
                'expiry_date' => $b->expiry_date ? Carbon::parse($b->expiry_date)->format('Y-m-d') : '—',
                'days_expired' => $daysExpired,
                'quantity' => (float) $b->available_quantity,
                'unit_cost' => (float) $b->purchase_cost,
                'cost_value' => (float) ($b->available_quantity * $b->purchase_cost),
                'supplier' => $b->supplier?->company_name ?? $b->supplier?->name ?? '—',
            ];
        });

        $totalLossCost = (float) $batches->sum('cost_value');
        $totalLossRetail = (float) $batchRecords->sum(fn($b) => (float)$b->available_quantity * (float)$b->selling_price);

        return [
            'total_expired_batches' => $batches->count(),
            'total_cost_loss' => $totalLossCost,
            'total_retail_loss' => $totalLossRetail,
            'batches' => $batches,
        ];
    }

    /**
     * 11. Customer Statement & Outstanding Due Report.
     */
    public static function getCustomerReport(array $filters = []): array
    {
        $query = Customer::withCount('sales')
            ->withSum('sales', 'grand_total')
            ->withSum('sales', 'paid_amount')
            ->withSum('sales', 'due_amount');

        if (!empty($filters['search'])) {
            $term = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                  ->orWhere('phone', 'like', $term)
                  ->orWhere('customer_code', 'like', $term);
            });
        }
        if (!empty($filters['has_due'])) {
            $query->whereHas('sales', function ($q) {
                $q->where('due_amount', '>', 0);
            });
        }

        $totalCustomers = Customer::count();
        $totalOutstandingDue = (float) Sale::where('status', '!=', 'cancelled')->sum('due_amount');

        $customers = $query->orderBy('name', 'asc')->paginate(25)->withQueryString();
        $customers->getCollection()->transform(function ($c) {
            $c->total_spent = (float) ($c->sales_sum_grand_total ?? 0);
            $c->due_balance = (float) ($c->due_balance ?? $c->sales_sum_due_amount ?? 0);
            return $c;
        });

        return [
            'summary' => [
                'total_customers' => $totalCustomers,
                'total_due' => $totalOutstandingDue,
            ],
            'customers' => $customers,
        ];
    }

    /**
     * 12. Supplier Purchases & Payable Balance Report.
     */
    public static function getSupplierReport(array $filters = []): array
    {
        $query = Supplier::withCount('purchases')
            ->withSum('purchases', 'grand_total')
            ->withSum('purchases', 'paid_amount')
            ->withSum('purchases', 'due_amount');

        if (!empty($filters['search'])) {
            $term = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($term) {
                $q->where('company_name', 'like', $term)
                  ->orWhere('contact_person', 'like', $term)
                  ->orWhere('supplier_code', 'like', $term);
            });
        }
        if (!empty($filters['has_payable'])) {
            $query->whereHas('purchases', function ($q) {
                $q->where('due_amount', '>', 0);
            });
        }

        $totalSuppliers = Supplier::count();
        $totalPayable = (float) Purchase::where('status', '!=', 'cancelled')->sum('due_amount');

        $suppliers = $query->orderBy('company_name', 'asc')->paginate(25)->withQueryString();
        $suppliers->getCollection()->transform(function ($s) {
            $s->setAttribute('total_purchased', (float) ($s->purchases_sum_grand_total ?? 0));
            $s->setAttribute('total_paid', (float) ($s->purchases_sum_paid_amount ?? 0));
            $s->setAttribute('payable_balance', (float) ($s->payable_balance ?? $s->purchases_sum_due_amount ?? 0));
            return $s;
        });

        return [
            'summary' => [
                'total_suppliers' => $totalSuppliers,
                'total_payable' => $totalPayable,
            ],
            'suppliers' => $suppliers,
        ];
    }

    /**
     * 13. Expense Report Categorized by Period.
     */
    public static function getExpenseReport(array $filters): array
    {
        $dates = self::parseDateRange($filters);

        $query = Expense::with(['category', 'account', 'creator', 'approver'])
            ->whereBetween('expense_date', [$dates['start'], $dates['end']])
            ->where('status', '!=', 'rejected');

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }
        if (!empty($filters['account_id'])) {
            $query->where('account_id', $filters['account_id']);
        }

        $totalAmount = (float) (clone $query)->sum('amount');
        $count = (int) (clone $query)->count();

        $expenses = $query->latest('expense_date')->paginate(25)->withQueryString();

        $byCategory = ExpenseCategory::withSum(['expenses' => function ($q) use ($dates) {
            $q->whereBetween('expense_date', [$dates['start'], $dates['end']])
              ->where('status', '!=', 'rejected');
        }], 'amount')->get();

        return [
            'dates' => $dates,
            'date_range' => $dates,
            'summary' => [
                'total_amount' => $totalAmount,
                'count' => $count,
            ],
            'by_category' => $byCategory,
            'expenses' => $expenses,
        ];
    }

    /**
     * 14. Cash Register & Shift Reconciliation Report.
     */
    public static function getCashRegisterReport(array $filters): array
    {
        $dates = self::parseDateRange($filters);

        $query = CashShift::with(['cashRegister', 'user'])
            ->whereBetween('opening_time', [$dates['start'], $dates['end']]);

        if (!empty($filters['cashier_id'])) {
            $query->where('user_id', $filters['cashier_id']);
        }
        if (!empty($filters['register_id'])) {
            $query->where('cash_register_id', $filters['register_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $totalOpening = (float) (clone $query)->sum('opening_balance');
        $totalActual = (float) (clone $query)->sum('actual_closing_balance');
        $totalVariance = (float) (clone $query)->sum('difference');

        $shifts = $query->latest('opening_time')->paginate(25)->withQueryString();

        return [
            'dates' => $dates,
            'date_range' => $dates,
            'summary' => [
                'shifts_count' => $shifts->total(),
                'total_opening' => $totalOpening,
                'total_actual' => $totalActual,
                'total_variance' => $totalVariance,
            ],
            'shifts' => $shifts,
        ];
    }

    /**
     * 15. Operational Staff / Cashier Metrics.
     */
    public static function getStaffOperationalReport(array $filters): array
    {
        $dates = self::parseDateRange($filters);

        $staff = User::with('role')
            ->whereHas('role', function ($q) {
                $q->whereIn('slug', ['cashier', 'pharmacist', 'admin', 'manager', 'super_admin']);
            })
            ->get()
            ->map(function ($user) use ($dates) {
                $salesQuery = Sale::where('cashier_id', $user->id)
                    ->whereBetween('sale_date', [$dates['start'], $dates['end']])
                    ->where('status', '!=', 'cancelled');

                $salesCount = (int) (clone $salesQuery)->count();
                $salesValue = (float) (clone $salesQuery)->sum('grand_total');

                $returnsCount = (int) SalesReturn::where('approved_by', $user->id)
                    ->whereBetween('created_at', [$dates['start'], $dates['end']])
                    ->count();

                $shiftsCount = (int) CashShift::where('user_id', $user->id)
                    ->whereBetween('opening_time', [$dates['start'], $dates['end']])
                    ->count();

                $cashVariance = (float) CashShift::where('user_id', $user->id)
                    ->whereBetween('opening_time', [$dates['start'], $dates['end']])
                    ->sum('difference');

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->name ?? 'Staff',
                    'sales_count' => $salesCount,
                    'sales_value' => $salesValue,
                    'returns_processed' => $returnsCount,
                    'shifts_count' => $shiftsCount,
                    'cash_variance' => $cashVariance,
                ];
            })
            ->sortByDesc('sales_value')
            ->values();

        return [
            'dates' => $dates,
            'date_range' => $dates,
            'staff' => $staff,
        ];
    }

    /**
     * 16. Medicine Performance Report (Volume, Revenue, Returns, Stock).
     */
    public static function getMedicinePerformanceReport(array $filters): array
    {
        $dates = self::parseDateRange($filters);

        $query = Medicine::with(['category', 'baseUnit'])
            ->select('medicines.*')
            ->selectSub(function ($q) use ($dates) {
                $q->from('sale_items')
                  ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                  ->whereColumn('sale_items.medicine_id', 'medicines.id')
                  ->whereBetween('sales.sale_date', [$dates['start'], $dates['end']])
                  ->where('sales.status', '!=', 'cancelled')
                  ->selectRaw('COALESCE(SUM(sale_items.quantity), 0)');
            }, 'units_sold')
            ->selectSub(function ($q) use ($dates) {
                $q->from('sale_items')
                  ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                  ->whereColumn('sale_items.medicine_id', 'medicines.id')
                  ->whereBetween('sales.sale_date', [$dates['start'], $dates['end']])
                  ->where('sales.status', '!=', 'cancelled')
                  ->selectRaw('COALESCE(SUM(sale_items.subtotal), 0)');
            }, 'sales_value')
            ->selectSub(function ($q) use ($dates) {
                $q->from('sale_items')
                  ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                  ->whereColumn('sale_items.medicine_id', 'medicines.id')
                  ->whereBetween('sales.sale_date', [$dates['start'], $dates['end']])
                  ->where('sales.status', '!=', 'cancelled')
                  ->selectRaw('COALESCE(SUM(sale_items.unit_cost * sale_items.base_quantity), 0)');
            }, 'cogs_value')
            ->selectSub(function ($q) use ($dates) {
                $q->from('sales_return_items')
                  ->join('sales_returns', 'sales_returns.id', '=', 'sales_return_items.sales_return_id')
                  ->whereColumn('sales_return_items.medicine_id', 'medicines.id')
                  ->whereBetween('sales_returns.created_at', [$dates['start'], $dates['end']])
                  ->whereIn('sales_returns.status', ['approved', 'completed'])
                  ->selectRaw('COALESCE(SUM(sales_return_items.return_quantity), 0)');
            }, 'units_returned')
            ->selectSub(function ($q) {
                $q->from('medicine_batches')
                  ->whereColumn('medicine_batches.medicine_id', 'medicines.id')
                  ->where('status', '!=', 'expired')
                  ->where('is_blocked', 0)
                  ->where('is_recalled', 0)
                  ->selectRaw('COALESCE(SUM(available_quantity), 0)');
            }, 'current_stock');

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        $medicines = $query->orderBy('units_sold', 'desc')->paginate(25)->withQueryString();

        $items = $medicines->getCollection()->map(function ($med) {
            $sold = (float) ($med->units_sold ?? 0);
            $ret = (float) ($med->units_returned ?? 0);
            return [
                'medicine_id' => $med->id,
                'medicine_name' => $med->name,
                'category' => $med->category?->name ?? 'Uncategorized',
                'units_sold' => (int) $sold,
                'units_returned' => (int) $ret,
                'net_units_sold' => (int) max(0, $sold - $ret),
                'sales_value' => (float) ($med->sales_value ?? 0),
                'cogs_value' => (float) ($med->cogs_value ?? 0),
                'current_stock' => (float) ($med->current_stock ?? 0),
            ];
        })->toArray();

        return [
            'dates' => $dates,
            'date_range' => $dates,
            'medicines' => $medicines,
            'items' => $items,
        ];
    }

    /**
     * 17. Safe Whitelisted Custom Report Builder (Zero SQL Injection).
     */
    public static function buildCustomReport(
        string|array $source,
        array $columns = [],
        array $filters = [],
        string $sortBy = 'id',
        string $sortDir = 'desc',
        int $limit = 50
    ): array {
        if (is_array($source)) {
            $config = $source;
            $source = $config['source'] ?? 'sales';
            $columns = $config['columns'] ?? [];
            $filters = $config['filters'] ?? $config;
            $sortBy = $config['sort_by'] ?? 'id';
            $sortDir = $config['sort_dir'] ?? 'desc';
            $limit = $config['limit'] ?? 50;
        }

        $allowedSources = ['sales', 'purchases', 'inventory', 'customers', 'suppliers', 'expenses'];
        if (!in_array($source, $allowedSources, true)) {
            throw new InvalidArgumentException("Invalid report data source: {$source}");
        }

        $fieldWhitelist = [
            'sales' => [
                'id' => 'ID',
                'invoice_number' => 'Invoice #',
                'sale_date' => 'Date',
                'subtotal' => 'Subtotal',
                'discount_amount' => 'Discount',
                'tax_amount' => 'Tax',
                'grand_total' => 'Grand Total',
                'paid_amount' => 'Paid Amount',
                'due_amount' => 'Due Amount',
                'payment_status' => 'Payment Status',
                'status' => 'Status',
            ],
            'purchases' => [
                'id' => 'ID',
                'purchase_number' => 'Purchase #',
                'purchase_date' => 'Date',
                'subtotal' => 'Subtotal',
                'tax_amount' => 'Tax',
                'discount_amount' => 'Discount',
                'grand_total' => 'Grand Total',
                'total_amount' => 'Total Amount',
                'paid_amount' => 'Paid Amount',
                'due_amount' => 'Due Amount',
                'status' => 'Status',
            ],
            'inventory' => [
                'id' => 'Batch ID',
                'batch_number' => 'Batch #',
                'purchase_cost' => 'Purchase Cost',
                'selling_price' => 'Selling Price',
                'available_quantity' => 'Available Stock',
                'expiry_date' => 'Expiry Date',
                'status' => 'Status',
            ],
            'customers' => [
                'id' => 'ID',
                'customer_code' => 'Code',
                'name' => 'Name',
                'phone' => 'Phone',
                'email' => 'Email',
                'loyalty_points' => 'Loyalty Points',
                'status' => 'Status',
            ],
            'suppliers' => [
                'id' => 'ID',
                'supplier_code' => 'Code',
                'company_name' => 'Company Name',
                'contact_person' => 'Contact Person',
                'phone' => 'Phone',
                'email' => 'Email',
                'status' => 'Status',
            ],
            'expenses' => [
                'id' => 'ID',
                'expense_number' => 'Expense #',
                'expense_date' => 'Date',
                'amount' => 'Amount',
                'title' => 'Title',
                'status' => 'Status',
            ],
        ];

        $validFields = $fieldWhitelist[$source];
        $selectedColumns = array_values(array_intersect($columns, array_keys($validFields)));
        if (empty($selectedColumns)) {
            $selectedColumns = array_slice(array_keys($validFields), 0, 5);
        }

        if (!array_key_exists($sortBy, $validFields)) {
            $sortBy = 'id';
        }
        $sortDir = strtolower($sortDir) === 'asc' ? 'asc' : 'desc';
        $safeLimit = min(max(10, $limit), 200);

        $query = match ($source) {
            'sales' => Sale::query(),
            'purchases' => Purchase::query(),
            'inventory' => MedicineBatch::query(),
            'customers' => Customer::query(),
            'suppliers' => Supplier::query(),
            'expenses' => Expense::query(),
        };

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $dateCol = match ($source) {
                'sales' => 'sale_date',
                'purchases' => 'purchase_date',
                'inventory' => 'created_at',
                'customers' => 'created_at',
                'suppliers' => 'created_at',
                'expenses' => 'expense_date',
            };
            $query->whereBetween($dateCol, [
                Carbon::parse($filters['start_date'])->startOfDay(),
                Carbon::parse($filters['end_date'])->endOfDay(),
            ]);
        }

        $records = $query->select($selectedColumns)
            ->orderBy($sortBy, $sortDir)
            ->limit($safeLimit)
            ->get();

        return [
            'source' => $source,
            'columns' => $selectedColumns,
            'column_labels' => array_intersect_key($validFields, array_flip($selectedColumns)),
            'records' => $records,
            'total' => $records->count(),
        ];
    }
}
