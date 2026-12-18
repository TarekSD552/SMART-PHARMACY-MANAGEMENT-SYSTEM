<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\GenericName;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Reports Center Dashboard.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Reports Center.');
        }

        $canProfit = $user->can('profit.view');
        $datePreset = $request->get('period', 'this_month');
        $filters = ['period' => $datePreset];

        // Light summary numbers for quick metrics
        $salesSummary = ReportService::getSalesReport($filters)['summary'];
        $purchaseSummary = ReportService::getPurchaseReport($filters)['summary'];
        $invSummary = ReportService::getInventoryReport()['summary'];
        $nearExpiryCount = count(ReportService::getNearExpiryReport()['batches']);
        $expiredCount = count(ReportService::getExpiredReport()['batches']);

        $profitSummary = null;
        if ($canProfit) {
            $profitSummary = ReportService::getProfitReport($filters)['summary'];
        }

        return view('reports.index', compact(
            'salesSummary',
            'purchaseSummary',
            'invSummary',
            'nearExpiryCount',
            'expiredCount',
            'profitSummary',
            'canProfit',
            'datePreset'
        ));
    }

    /**
     * Sales Report.
     */
    public function sales(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.sales') && !$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Sales Report.');
        }

        $filters = $request->all();
        $report = ReportService::getSalesReport($filters);

        if ($request->get('export') === 'csv') {
            return $this->exportSalesReportCsv($report);
        }

        if ($request->get('print') === '1') {
            return view('reports.sales-print', compact('report', 'filters'));
        }

        $customers = Customer::orderBy('name')->get();
        $cashiers = User::orderBy('name')->get();

        return view('reports.sales', compact('report', 'filters', 'customers', 'cashiers'));
    }

    /**
     * Purchase Report.
     */
    public function purchases(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.purchase') && !$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Purchase Report.');
        }

        $filters = $request->all();
        $report = ReportService::getPurchaseReport($filters);

        if ($request->get('export') === 'csv') {
            return $this->exportPurchaseReportCsv($report);
        }

        if ($request->get('print') === '1') {
            return view('reports.purchase-print', compact('report', 'filters'));
        }

        $suppliers = Supplier::orderBy('name')->get();

        return view('reports.purchases', compact('report', 'filters', 'suppliers'));
    }

    /**
     * Profit Report. Strictly gated by profit.view.
     */
    public function profit(Request $request)
    {
        $user = $request->user();
        if (!$user->can('profit.view')) {
            abort(403, 'Unauthorized. profit.view permission is strictly required to view profit reports.');
        }

        $filters = $request->all();
        $report = ReportService::getProfitReport($filters);

        if ($request->get('export') === 'csv') {
            return $this->exportProfitReportCsv($report);
        }

        if ($request->get('print') === '1') {
            return view('reports.profit-print', compact('report', 'filters'));
        }

        return view('reports.profit', compact('report', 'filters'));
    }

    /**
     * Profit and Loss (P&L) Statement. Strictly gated by profit.view.
     */
    public function pnl(Request $request)
    {
        $user = $request->user();
        if (!$user->can('profit.view')) {
            abort(403, 'Unauthorized. profit.view permission is strictly required to view P&L statements.');
        }

        $filters = $request->all();
        $report = ReportService::getProfitAndLossReport($filters);

        if ($request->get('export') === 'csv') {
            return $this->exportPnlCsv($report);
        }

        if ($request->get('print') === '1') {
            return view('reports.pnl-print', compact('report', 'filters'));
        }

        return view('reports.pnl', compact('report', 'filters'));
    }

    /**
     * Inventory & Stock Valuation Report.
     */
    public function inventory(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.inventory') && !$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Inventory Report.');
        }

        $canProfit = $user->can('profit.view');
        $filters = $request->all();
        $report = ReportService::getInventoryReport($filters);

        if ($request->get('export') === 'csv') {
            return $this->exportInventoryCsv($report, $canProfit);
        }

        if ($request->get('print') === '1') {
            return view('reports.inventory-print', compact('report', 'filters', 'canProfit'));
        }

        $categories = MedicineCategory::orderBy('name')->get();

        return view('reports.inventory', compact('report', 'filters', 'categories', 'canProfit'));
    }

    /**
     * Stock Movement Ledger Report.
     */
    public function stockMovements(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.inventory') && !$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Stock Movement Report.');
        }

        $filters = $request->all();
        $report = ReportService::getStockMovementReport($filters);

        if ($request->get('export') === 'csv') {
            return $this->exportStockMovementCsv($report);
        }

        if ($request->get('print') === '1') {
            return view('reports.stock-movements-print', compact('report', 'filters'));
        }

        $medicines = Medicine::orderBy('name')->get();

        return view('reports.stock-movements', compact('report', 'filters', 'medicines'));
    }

    /**
     * Expiry Reports (Near Expiry, Expired, Expiry Loss).
     */
    public function expiry(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.inventory') && !$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Expiry Reports.');
        }

        $nearExpiryDays = (int) $request->get('days', Setting::get('near_expiry_alert_days', 60));
        $nearExpiry = ReportService::getNearExpiryReport($nearExpiryDays);
        $expired = ReportService::getExpiredReport();

        return view('reports.expiry', compact('nearExpiry', 'expired', 'nearExpiryDays'));
    }

    /**
     * Low Stock and Out of Stock Reports.
     */
    public function lowStock(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.inventory') && !$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Stock Reports.');
        }

        $lowStock = ReportService::getLowStockReport();
        $outOfStock = ReportService::getOutOfStockReport();

        return view('reports.low-stock', compact('lowStock', 'outOfStock'));
    }

    /**
     * Customer Ledger & Outstanding Due Report.
     */
    public function customers(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.customer') && !$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Customer Reports.');
        }

        $filters = $request->all();
        $report = ReportService::getCustomerReport($filters);

        if ($request->get('export') === 'csv') {
            return $this->exportCustomersCsv($report);
        }

        return view('reports.customers', compact('report', 'filters'));
    }

    /**
     * Supplier Purchases & Payable Balance Report.
     */
    public function suppliers(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.supplier') && !$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Supplier Reports.');
        }

        $filters = $request->all();
        $report = ReportService::getSupplierReport($filters);

        if ($request->get('export') === 'csv') {
            return $this->exportSuppliersCsv($report);
        }

        return view('reports.suppliers', compact('report', 'filters'));
    }

    /**
     * Expense Reports.
     */
    public function expenses(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.finance') && !$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Expense Reports.');
        }

        $filters = $request->all();
        $report = ReportService::getExpenseReport($filters);

        return view('reports.expenses', compact('report', 'filters'));
    }

    /**
     * Cash Shift / Register Reconciliation Report.
     */
    public function shifts(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.finance') && !$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Shift Reports.');
        }

        $filters = $request->all();
        $report = ReportService::getCashRegisterReport($filters);

        return view('reports.shifts', compact('report', 'filters'));
    }

    /**
     * Staff / Cashier Operational Report.
     */
    public function staff(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.staff') && !$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Staff Reports.');
        }

        $filters = $request->all();
        $report = ReportService::getStaffOperationalReport($filters);

        return view('reports.staff', compact('report', 'filters'));
    }

    /**
     * Medicine Performance & Categorical Reports.
     */
    public function medicines(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.inventory') && !$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Medicine Reports.');
        }

        $canProfit = $user->can('profit.view');
        $filters = $request->all();
        $report = ReportService::getMedicinePerformanceReport($filters);

        $categories = MedicineCategory::orderBy('name')->get();
        $generics = GenericName::orderBy('name')->get();
        $manufacturers = Manufacturer::orderBy('name')->get();

        return view('reports.medicines', compact('report', 'filters', 'categories', 'generics', 'manufacturers', 'canProfit'));
    }

    /**
     * Safe Custom Report Builder.
     */
    public function customBuilder(Request $request)
    {
        $user = $request->user();
        if (!$user->can('reports.custom') && !$user->can('reports.view')) {
            abort(403, 'Unauthorized access to Custom Report Builder.');
        }

        $source = $request->get('source', 'sales');
        $allowedSources = ['sales', 'purchases', 'inventory', 'customers', 'suppliers', 'expenses'];

        if (!in_array($source, $allowedSources)) {
            $source = 'sales';
        }

        $reportResult = null;
        if ($request->has('run')) {
            $config = [
                'source' => $source,
                'period' => $request->get('period', 'this_month'),
                'start_date' => $request->get('start_date'),
                'end_date' => $request->get('end_date'),
                'columns' => $request->get('columns', []),
                'sort_by' => $request->get('sort_by'),
                'sort_dir' => $request->get('sort_dir', 'DESC'),
            ];

            // If user does not have profit.view, strip sensitive profit fields
            if (!$user->can('profit.view') && !empty($config['columns'])) {
                $config['columns'] = array_diff($config['columns'], ['unit_cost', 'buy_price', 'total_cogs', 'profit']);
            }

            try {
                $reportResult = ReportService::buildCustomReport($config);

                if ($request->get('export') === 'csv' && $reportResult) {
                    return $this->exportCustomCsv($reportResult);
                }
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Error generating custom report: ' . $e->getMessage());
            }
        }

        return view('reports.custom-builder', compact('source', 'reportResult'));
    }

    // ==========================================
    // EXPORT HELPERS (Safe CSV streaming)
    // ==========================================

    private function exportSalesReportCsv(array $report): StreamedResponse
    {
        $filename = 'sales-report-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Invoice No', 'Date', 'Customer', 'Cashier', 'Subtotal', 'Discount', 'Tax', 'Total', 'Paid', 'Due', 'Status']);

            foreach ($report['sales'] as $sale) {
                fputcsv($handle, [
                    $sale->invoice_number,
                    $sale->sale_date?->format('Y-m-d H:i') ?? '—',
                    $sale->customer?->name ?? 'Walk-in',
                    $sale->cashier?->name ?? 'System',
                    number_format($sale->subtotal, 2, '.', ''),
                    number_format($sale->discount, 2, '.', ''),
                    number_format($sale->tax, 2, '.', ''),
                    number_format($sale->total, 2, '.', ''),
                    number_format($sale->paid, 2, '.', ''),
                    number_format($sale->due, 2, '.', ''),
                    ucfirst($sale->status),
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function exportPurchaseReportCsv(array $report): StreamedResponse
    {
        $filename = 'purchase-report-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Purchase No', 'Date', 'Supplier', 'Received By', 'Total Amount', 'Paid', 'Due', 'Status']);

            foreach ($report['purchases'] as $p) {
                fputcsv($handle, [
                    $p->purchase_number,
                    $p->purchase_date?->format('Y-m-d') ?? '—',
                    $p->supplier?->name ?? '—',
                    $p->receivedBy?->name ?? '—',
                    number_format($p->total, 2, '.', ''),
                    number_format($p->paid, 2, '.', ''),
                    number_format($p->due, 2, '.', ''),
                    ucfirst($p->status),
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function exportProfitReportCsv(array $report): StreamedResponse
    {
        $filename = 'profit-report-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Metric', 'Amount']);
            fputcsv($handle, ['Gross Sales', number_format($report['summary']['gross_sales'], 2, '.', '')]);
            fputcsv($handle, ['Discounts', number_format($report['summary']['discounts'], 2, '.', '')]);
            fputcsv($handle, ['Sales Returns', number_format($report['summary']['returns'], 2, '.', '')]);
            fputcsv($handle, ['Net Sales', number_format($report['summary']['net_sales'], 2, '.', '')]);
            fputcsv($handle, ['Cost of Goods Sold (COGS)', number_format($report['summary']['cogs'], 2, '.', '')]);
            fputcsv($handle, ['Gross Profit', number_format($report['summary']['gross_profit'], 2, '.', '')]);
            fputcsv($handle, ['Gross Margin (%)', $report['summary']['gross_margin_percent'] . '%']);
            fputcsv($handle, ['Other Income', number_format($report['summary']['other_income'], 2, '.', '')]);
            fputcsv($handle, ['Operating Expenses', number_format($report['summary']['expenses'], 2, '.', '')]);
            fputcsv($handle, ['Net Profit / Loss', number_format($report['summary']['net_profit'], 2, '.', '')]);
            fputcsv($handle, ['Net Margin (%)', $report['summary']['net_margin_percent'] . '%']);
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function exportPnlCsv(array $report): StreamedResponse
    {
        $filename = 'pnl-statement-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Account / Category', 'Amount']);
            fputcsv($handle, ['REVENUE', '']);
            fputcsv($handle, ['Gross Revenue', number_format($report['revenue']['gross_sales'], 2, '.', '')]);
            fputcsv($handle, ['Less: Sales Returns', '-' . number_format($report['revenue']['sales_returns'], 2, '.', '')]);
            fputcsv($handle, ['Net Sales Revenue', number_format($report['revenue']['net_sales'], 2, '.', '')]);
            fputcsv($handle, ['', '']);
            fputcsv($handle, ['COST OF GOODS SOLD', '']);
            fputcsv($handle, ['Total COGS', number_format($report['cogs']['total_cogs'], 2, '.', '')]);
            fputcsv($handle, ['GROSS PROFIT', number_format($report['gross_profit'], 2, '.', '')]);
            fputcsv($handle, ['', '']);
            fputcsv($handle, ['OPERATING EXPENSES', '']);
            foreach ($report['expenses']['by_category'] as $cat => $val) {
                fputcsv($handle, [$cat, number_format($val, 2, '.', '')]);
            }
            fputcsv($handle, ['Total Operating Expenses', number_format($report['expenses']['total_expenses'], 2, '.', '')]);
            fputcsv($handle, ['', '']);
            fputcsv($handle, ['OTHER INCOME', '']);
            fputcsv($handle, ['Total Other Income', number_format($report['other_income']['total_income'], 2, '.', '')]);
            fputcsv($handle, ['', '']);
            fputcsv($handle, ['NET PROFIT / LOSS', number_format($report['net_profit'], 2, '.', '')]);
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function exportInventoryCsv(array $report, bool $canProfit): StreamedResponse
    {
        $filename = 'inventory-report-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($report, $canProfit) {
            $handle = fopen('php://output', 'w');
            $headers = ['Medicine', 'Category', 'Stock Qty', 'Stock Cost Value', 'Retail Value'];
            if ($canProfit) {
                $headers[] = 'Potential Profit';
            }
            fputcsv($handle, $headers);

            foreach ($report['items'] as $item) {
                $row = [
                    $item['medicine_name'],
                    $item['category'],
                    $item['total_stock'],
                    number_format($item['cost_value'], 2, '.', ''),
                    number_format($item['retail_value'], 2, '.', ''),
                ];
                if ($canProfit) {
                    $row[] = number_format($item['potential_profit'], 2, '.', '');
                }
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function exportStockMovementCsv(array $report): StreamedResponse
    {
        $filename = 'stock-movements-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Medicine', 'Batch', 'Type', 'Qty In', 'Qty Out', 'Balance After', 'User', 'Reference']);

            foreach ($report['movements'] as $m) {
                fputcsv($handle, [
                    $m->created_at?->format('Y-m-d H:i') ?? '—',
                    $m->medicine?->name ?? '—',
                    $m->batch?->batch_number ?? '—',
                    ucfirst(str_replace('_', ' ', $m->type)),
                    $m->quantity_in ?? 0,
                    $m->quantity_out ?? 0,
                    $m->balance_after ?? 0,
                    $m->creator?->name ?? 'System',
                    $m->reference ?? '—',
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function exportCustomersCsv(array $report): StreamedResponse
    {
        $filename = 'customer-due-report-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Customer Name', 'Phone', 'Total Orders', 'Total Sales', 'Paid', 'Outstanding Due']);

            foreach ($report['customers'] as $c) {
                fputcsv($handle, [
                    $c['name'],
                    $c['phone'],
                    $c['orders_count'],
                    number_format($c['total_spent'], 2, '.', ''),
                    number_format($c['total_paid'], 2, '.', ''),
                    number_format($c['due_balance'], 2, '.', ''),
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function exportSuppliersCsv(array $report): StreamedResponse
    {
        $filename = 'supplier-payable-report-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Supplier Name', 'Phone', 'Total Purchases', 'Paid', 'Payable Due']);

            foreach ($report['suppliers'] as $s) {
                fputcsv($handle, [
                    $s['name'],
                    $s['phone'],
                    number_format($s['total_purchased'], 2, '.', ''),
                    number_format($s['total_paid'], 2, '.', ''),
                    number_format($s['payable_balance'], 2, '.', ''),
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function exportCustomCsv(array $result): StreamedResponse
    {
        $filename = 'custom-report-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($result) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $result['columns']);

            foreach ($result['rows'] as $row) {
                $line = [];
                foreach ($result['columns'] as $col) {
                    $line[] = $row[$col] ?? '';
                }
                fputcsv($handle, $line);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
