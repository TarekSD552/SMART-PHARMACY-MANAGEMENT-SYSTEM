<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\SalesReturnItem;
use App\Models\Setting;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Smart Pharmacy Management Dashboard with 100% Real Database Data.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $canProfit = $user ? ($user->hasPermission('profit.view') || $user->can('profit.view')) : false;

        $timezone = Setting::get('app_timezone', config('app.timezone', 'UTC'));
        $now = Carbon::now($timezone);
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();
        $yesterdayStart = $now->copy()->subDay()->startOfDay();
        $yesterdayEnd = $now->copy()->subDay()->endOfDay();

        $currency = Setting::get('currency_symbol', '$');

        // 1. TODAY'S SALES
        $todaySalesAmount = (float) Sale::where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$todayStart, $todayEnd])
            ->sum('grand_total');

        $yesterdaySalesAmount = (float) Sale::where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$yesterdayStart, $yesterdayEnd])
            ->sum('grand_total');

        $salesChangePct = $yesterdaySalesAmount > 0
            ? round((($todaySalesAmount - $yesterdaySalesAmount) / $yesterdaySalesAmount) * 100, 1)
            : ($todaySalesAmount > 0 ? 100.0 : 0.0);

        // 2. TODAY'S PURCHASES
        $todayPurchasesAmount = (float) Purchase::where('status', '!=', 'cancelled')
            ->whereBetween('purchase_date', [$todayStart, $todayEnd])
            ->sum('grand_total');

        $todayPurchaseCount = Purchase::where('status', '!=', 'cancelled')
            ->whereBetween('purchase_date', [$todayStart, $todayEnd])
            ->count();

        // 3. TODAY'S EXPENSES
        $todayExpensesAmount = (float) Expense::where('status', '!=', 'rejected')
            ->whereBetween('expense_date', [$todayStart, $todayEnd])
            ->sum('amount');

        // 4. TODAY'S PROFIT (Gross Profit - Expenses)
        $todayCogs = (float) SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.status', '!=', 'cancelled')
            ->whereBetween('sales.sale_date', [$todayStart, $todayEnd])
            ->sum(DB::raw('sale_items.quantity * COALESCE(sale_items.unit_cost, 0)'));

        $todayGrossProfit = $todaySalesAmount - $todayCogs;
        $todayNetProfit = $todayGrossProfit - $todayExpensesAmount;
        $todayMarginPct = $todaySalesAmount > 0 ? round(($todayGrossProfit / $todaySalesAmount) * 100, 1) : 0.0;

        // 5. MASTER COUNTS
        $totalMedicines = Medicine::count();
        $totalCustomers = Customer::count();
        $totalSuppliers = Supplier::count();

        // 6. TOTAL STOCK VALUATION (AT BATCH BUY PRICE)
        $totalStockValue = (float) MedicineBatch::where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->where('expiry_date', '>', $now->toDateString())
            ->sum(DB::raw('available_quantity * purchase_cost'));

        // 7. RECEIVABLES & PAYABLES (DUE)
        // Authoritative Customer Receivables matching Customer Ledger & Receivable Reports
        $activeCustomers = Customer::with(['sales' => function ($q) {
            $q->whereIn('status', ['completed', \App\Enums\SaleStatus::COMPLETED]);
        }, 'payments' => function ($q) {
            $q->whereNull('sale_id');
        }])->get();

        $customerDue = 0.0;
        $customerDueCount = 0;
        foreach ($activeCustomers as $cust) {
            $due = (float) $cust->outstanding_due;
            if ($due > 0.0001) {
                $customerDue += $due;
                $customerDueCount++;
            }
        }
        $customerDue = round($customerDue, 2);

        // Authoritative Supplier Payables matching Supplier Ledger & Payable Reports
        $activeSuppliers = Supplier::with(['purchases' => function ($q) {
            $q->whereIn('status', [\App\Enums\PurchaseStatus::RECEIVED, \App\Enums\PurchaseStatus::COMPLETED, 'received', 'completed']);
        }, 'payments'])->get();

        $supplierDue = 0.0;
        $supplierDueCount = 0;
        foreach ($activeSuppliers as $supp) {
            $due = (float) $supp->outstanding_due;
            if ($due > 0.0001) {
                $supplierDue += $due;
                $supplierDueCount++;
            }
        }
        $supplierDue = round($supplierDue, 2);

        // 8. STOCK ALERTS
        $allMedicinesWithStock = Medicine::with(['batches' => function ($q) use ($now) {
            $q->where('status', 'active')->where('expiry_date', '>', $now->toDateString());
        }])->get();

        $lowStockCount = 0;
        $outOfStockCount = 0;
        $criticalLowStockList = [];

        foreach ($allMedicinesWithStock as $m) {
            $stock = (float) $m->batches->sum('available_quantity');
            $reorder = (float) ($m->reorder_level ?? 10);

            if ($stock <= 0) {
                $outOfStockCount++;
                if (count($criticalLowStockList) < 5) {
                    $criticalLowStockList[] = [
                        'name' => $m->name,
                        'sku' => $m->sku ?? 'MED-' . $m->id,
                        'category' => $m->category?->name ?? 'General',
                        'current_stock' => $stock,
                        'reorder_level' => $reorder,
                        'supplier' => $m->supplier?->name ?? 'Primary Vendor',
                    ];
                }
            } elseif ($stock <= $reorder) {
                $lowStockCount++;
                if (count($criticalLowStockList) < 5) {
                    $criticalLowStockList[] = [
                        'name' => $m->name,
                        'sku' => $m->sku ?? 'MED-' . $m->id,
                        'category' => $m->category?->name ?? 'General',
                        'current_stock' => $stock,
                        'reorder_level' => $reorder,
                        'supplier' => $m->supplier?->name ?? 'Primary Vendor',
                    ];
                }
            }
        }

        // 9. EXPIRY ALERTS
        $nearExpiryDays = (int) Setting::get('near_expiry_alert_days', 60);
        $nearExpiryCutoff = $now->copy()->addDays($nearExpiryDays)->toDateString();

        $nearExpiryBatches = MedicineBatch::with(['medicine'])
            ->where('available_quantity', '>', 0)
            ->where('expiry_date', '>', $now->toDateString())
            ->where('expiry_date', '<=', $nearExpiryCutoff)
            ->orderBy('expiry_date', 'ASC')
            ->get();

        $nearExpiryCount = $nearExpiryBatches->count();

        $nearExpiryMedicines = $nearExpiryBatches->take(4)->map(function ($b) use ($now, $timezone) {
            $exp = Carbon::parse($b->expiry_date, $timezone);
            $daysLeft = (int) $now->diffInDays($exp, false);
            return [
                'name' => $b->medicine?->name ?? 'Batch Item',
                'batch' => $b->batch_number,
                'expiry' => $b->expiry_date,
                'days_left' => $daysLeft,
                'quantity' => (float) $b->available_quantity,
                'shelf' => $b->shelf_location ?? 'Shelf Stock',
            ];
        })->toArray();

        $expiredCount = MedicineBatch::where('available_quantity', '>', 0)
            ->where('expiry_date', '<=', $now->toDateString())
            ->count();

        // 10. BUILD 14 KPI CARDS ARRAY
        $metrics = [
            'today_sales' => [
                'title' => "Today's Sales",
                'value' => $currency . number_format($todaySalesAmount, 2),
                'change' => ($salesChangePct >= 0 ? '+' : '') . $salesChangePct . '%',
                'trend' => $salesChangePct >= 0 ? 'up' : 'down',
                'icon' => 'bi-cash-coin',
                'badge_color' => 'success',
                'description' => 'vs yesterday (' . $currency . number_format($yesterdaySalesAmount, 2) . ')',
            ],
            'today_purchase' => [
                'title' => "Today's Purchase",
                'value' => $currency . number_format($todayPurchasesAmount, 2),
                'change' => $todayPurchaseCount . ' Orders',
                'trend' => 'neutral',
                'icon' => 'bi-cart-check',
                'badge_color' => 'primary',
                'description' => $todayPurchaseCount . ' procurement invoices',
            ],
        ];

        // CRITICAL PROFIT SECURITY: Strictly gate today_profit card behind profit.view
        if ($canProfit) {
            $metrics['today_profit'] = [
                'title' => "Today's Profit",
                'value' => $currency . number_format($todayNetProfit, 2),
                'change' => $todayMarginPct . '% Margin',
                'trend' => $todayNetProfit >= 0 ? 'up' : 'down',
                'icon' => 'bi-graph-up-arrow',
                'badge_color' => 'teal',
                'description' => $todayMarginPct . '% gross margin today',
            ];
        }

        $metrics['today_expenses'] = [
            'title' => "Today's Expenses",
            'value' => $currency . number_format($todayExpensesAmount, 2),
            'change' => 'Logged',
            'trend' => 'neutral',
            'icon' => 'bi-wallet2',
            'badge_color' => 'secondary',
            'description' => 'Operating disbursements',
        ];

        $metrics['total_medicines'] = [
            'title' => 'Total Medicines',
            'value' => number_format($totalMedicines),
            'change' => 'Active',
            'trend' => 'up',
            'icon' => 'bi-capsule',
            'badge_color' => 'info',
            'description' => 'Dispensary catalog size',
        ];

        $metrics['total_customers'] = [
            'title' => 'Total Customers',
            'value' => number_format($totalCustomers),
            'change' => 'Registered',
            'trend' => 'up',
            'icon' => 'bi-people',
            'badge_color' => 'indigo',
            'description' => 'Active patient profiles',
        ];

        $metrics['total_suppliers'] = [
            'title' => 'Total Suppliers',
            'value' => number_format($totalSuppliers),
            'change' => 'Verified',
            'trend' => 'neutral',
            'icon' => 'bi-truck',
            'badge_color' => 'cyan',
            'description' => 'Approved vendor network',
        ];

        $metrics['total_stock_value'] = [
            'title' => 'Total Stock Value',
            'value' => $currency . number_format($totalStockValue, 2),
            'change' => 'Cost Basis',
            'trend' => 'up',
            'icon' => 'bi-safe',
            'badge_color' => 'dark',
            'description' => 'At batch purchase cost',
        ];

        $metrics['customer_due'] = [
            'title' => 'Customer Due',
            'value' => $currency . number_format($customerDue, 2),
            'change' => $customerDueCount . ' Accounts',
            'trend' => $customerDue > 0 ? 'down' : 'neutral',
            'icon' => 'bi-person-exclamation',
            'badge_color' => 'warning',
            'description' => 'Receivables pending',
        ];

        $metrics['supplier_due'] = [
            'title' => 'Supplier Due',
            'value' => $currency . number_format($supplierDue, 2),
            'change' => $supplierDueCount . ' Vendors',
            'trend' => $supplierDue > 0 ? 'down' : 'neutral',
            'icon' => 'bi-receipt-cutoff',
            'badge_color' => 'warning',
            'description' => 'Payable obligations',
        ];

        $metrics['low_stock'] = [
            'title' => 'Low Stock Items',
            'value' => number_format($lowStockCount),
            'change' => $lowStockCount > 0 ? 'Action required' : 'Optimal',
            'trend' => $lowStockCount > 0 ? 'down' : 'up',
            'icon' => 'bi-exclamation-triangle',
            'badge_color' => 'danger',
            'description' => 'At or below reorder level',
        ];

        $metrics['out_of_stock'] = [
            'title' => 'Out of Stock',
            'value' => number_format($outOfStockCount),
            'change' => $outOfStockCount > 0 ? 'Critical' : 'Zero',
            'trend' => $outOfStockCount > 0 ? 'down' : 'up',
            'icon' => 'bi-x-octagon',
            'badge_color' => 'danger',
            'description' => 'Zero sellable inventory',
        ];

        $metrics['near_expiry'] = [
            'title' => 'Near Expiry',
            'value' => number_format($nearExpiryCount),
            'change' => "< {$nearExpiryDays} Days",
            'trend' => $nearExpiryCount > 0 ? 'down' : 'neutral',
            'icon' => 'bi-hourglass-split',
            'badge_color' => 'warning',
            'description' => "Batches expiring within {$nearExpiryDays}d",
        ];

        $metrics['expired_medicines'] = [
            'title' => 'Expired Medicines',
            'value' => number_format($expiredCount),
            'change' => 'Quarantine',
            'trend' => $expiredCount > 0 ? 'down' : 'neutral',
            'icon' => 'bi-shield-x',
            'badge_color' => 'dark',
            'description' => 'Quarantined for disposal',
        ];

        // 11. TOP SELLING MEDICINES (REAL SALE ITEMS AGGREGATION)
        $topSellingData = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('medicines', 'sale_items.medicine_id', '=', 'medicines.id')
            ->leftJoin('generic_names', 'medicines.generic_id', '=', 'generic_names.id')
            ->leftJoin('medicine_categories', 'medicines.category_id', '=', 'medicine_categories.id')
            ->where('sales.status', '!=', 'cancelled')
            ->where('sales.sale_date', '>=', $now->copy()->subDays(30)->startOfDay())
            ->selectRaw('
                medicines.id,
                medicines.name,
                generic_names.name as generic_name,
                medicine_categories.name as category_name,
                SUM(sale_items.quantity) as total_sold,
                SUM(sale_items.subtotal) as total_revenue
            ')
            ->groupBy('medicines.id', 'medicines.name', 'generic_names.name', 'medicine_categories.name')
            ->orderBy('total_sold', 'DESC')
            ->limit(5)
            ->get();

        $topSellingMedicines = [];
        foreach ($topSellingData as $top) {
            $medModel = Medicine::find($top->id);
            $stock = $medModel ? (float) $medModel->batches->where('status', 'active')->where('expiry_date', '>', $now->toDateString())->sum('available_quantity') : 0;
            $topSellingMedicines[] = [
                'name' => $top->name,
                'generic' => $top->generic_name ?? '—',
                'category' => $top->category_name ?? 'General',
                'sold' => number_format($top->total_sold) . ' units',
                'revenue' => $currency . number_format($top->total_revenue, 2),
                'stock' => (int) $stock,
            ];
        }

        $lowStockMedicines = $criticalLowStockList;

        // 12. RECENT SALES (REAL TRANSACTIONS)
        $recentSales = Sale::with(['customer', 'payments.paymentMethod'])
            ->where('status', '!=', 'cancelled')
            ->orderBy('sale_date', 'DESC')
            ->limit(5)
            ->get()
            ->map(function ($s) use ($currency) {
                $rawMethod = $s->payments->first()?->paymentMethod?->name ?? 'Cash';
                $methodStr = $rawMethod instanceof \BackedEnum ? $rawMethod->value : (string) $rawMethod;
                $rawStatus = $s->status;
                $statusStr = $rawStatus instanceof \BackedEnum ? $rawStatus->value : (string) $rawStatus;
                return [
                    'invoice_no' => $s->invoice_number,
                    'customer' => $s->customer?->name ?? 'Walk-in Patient',
                    'items' => $s->items()->count(),
                    'total' => $currency . number_format($s->grand_total, 2),
                    'method' => ucfirst(str_replace('_', ' ', $methodStr)),
                    'status' => ucfirst($statusStr),
                    'time' => $s->sale_date ? $s->sale_date->diffForHumans() : 'Recently',
                ];
            })->toArray();

        // 13. RECENT ACTIVITIES (REAL AUDIT LOGS)
        $recentActivities = AuditLog::with('user')
            ->orderBy('created_at', 'DESC')
            ->limit(5)
            ->get()
            ->map(function ($log) {
                $iconMap = [
                    'Sale' => 'bi-cart-check',
                    'Purchase' => 'bi-box-seam',
                    'Stock' => 'bi-sliders',
                    'Medicine' => 'bi-capsule',
                    'User' => 'bi-person-badge',
                ];
                $icon = 'bi-activity';
                foreach ($iconMap as $k => $ic) {
                    if (stripos($log->action, $k) !== false || stripos($log->model_type, $k) !== false) {
                        $icon = $ic;
                        break;
                    }
                }

                return [
                    'action' => $log->action,
                    'details' => $log->model_type ? ($log->model_type . ' #' . $log->model_id) : 'System Event',
                    'user' => $log->user?->name ?? 'System',
                    'time' => $log->created_at ? $log->created_at->diffForHumans() : 'Just now',
                    'icon' => $icon,
                    'color' => 'primary',
                ];
            })->toArray();

        // 14. REAL CHART DATA (Last 7 Days Sales vs Purchases)
        $chartDays = [];
        $chartSales = [];
        $chartPurchases = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $dayKey = $day->format('Y-m-d');
            $chartDays[] = $day->format('D, M d');

            $daySale = (float) Sale::where('status', '!=', 'cancelled')
                ->whereDate('sale_date', $dayKey)
                ->sum('grand_total');
            $dayPurchase = (float) Purchase::where('status', '!=', 'cancelled')
                ->whereDate('purchase_date', $dayKey)
                ->sum('grand_total');

            $chartSales[] = $daySale;
            $chartPurchases[] = $dayPurchase;
        }

        // 15. REAL PAYMENT TENDERS DISTRIBUTION
        $paymentTenders = SalePayment::leftJoin('payment_methods', 'sale_payments.payment_method_id', '=', 'payment_methods.id')
            ->selectRaw("COALESCE(payment_methods.name, 'Cash') as method_name, COUNT(*) as count, SUM(sale_payments.amount) as total_amount")
            ->whereHas('sale', function ($q) {
                $q->where('status', '!=', 'cancelled');
            })
            ->groupBy('payment_methods.name')
            ->get();

        $tenderLabels = [];
        $tenderData = [];
        $tenderPercentages = [];
        $totalTenderAmount = $paymentTenders->sum('total_amount');

        foreach ($paymentTenders as $tender) {
            $rawTender = $tender->method_name;
            $tenderStr = $rawTender instanceof \BackedEnum ? $rawTender->value : (string) $rawTender;
            $methodName = ucfirst(str_replace('_', ' ', $tenderStr));
            $tenderLabels[] = $methodName;
            $tenderData[] = (float) $tender->total_amount;
            $tenderPercentages[$methodName] = $totalTenderAmount > 0
                ? round(($tender->total_amount / $totalTenderAmount) * 100)
                : 0;
        }

        // Default tender placeholders if no transactions exist yet
        if (empty($tenderLabels)) {
            $tenderLabels = ['Cash', 'Card', 'Mobile', 'Other'];
            $tenderData = [100, 0, 0, 0];
            $tenderPercentages = ['Cash' => 100, 'Card' => 0, 'Mobile' => 0, 'Other' => 0];
        }

        // 16. REAL HOURLY TRAFFIC (TODAY)
        $hourlyBuckets = ['08:00' => 0, '10:00' => 0, '12:00' => 0, '14:00' => 0, '16:00' => 0, '18:00' => 0, '20:00' => 0];
        $todayHourlySales = Sale::where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$todayStart, $todayEnd])
            ->get(['sale_date'])
            ->groupBy(function ($s) {
                return (int) Carbon::parse($s->sale_date)->format('H');
            })
            ->map->count()
            ->toArray();

        foreach ([8 => '08:00', 10 => '10:00', 12 => '12:00', 14 => '14:00', 16 => '16:00', 18 => '18:00', 20 => '20:00'] as $h => $label) {
            $hourlyBuckets[$label] = ($todayHourlySales[$h] ?? 0) + ($todayHourlySales[$h + 1] ?? 0);
        }

        $pendingApprovalsCount = \App\Models\ApprovalRequest::where('status', \App\Enums\ApprovalStatus::PENDING)->count();
        $unreadNotificationsCount = \App\Services\NotificationService::getUnreadCount();

        return view('dashboard.index', compact(
            'metrics',
            'topSellingMedicines',
            'lowStockMedicines',
            'nearExpiryMedicines',
            'recentSales',
            'recentActivities',
            'pendingApprovalsCount',
            'unreadNotificationsCount',
            'chartDays',
            'chartSales',
            'chartPurchases',
            'tenderLabels',
            'tenderData',
            'tenderPercentages',
            'hourlyBuckets',
            'canProfit'
        ));
    }
}
