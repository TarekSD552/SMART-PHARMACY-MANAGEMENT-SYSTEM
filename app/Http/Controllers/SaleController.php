<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\InvoiceSetting;
use App\Models\Pharmacy;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SaleController extends Controller
{
    /**
     * Display a list of sales with real summary metrics and comprehensive filters.
     */
    public function index(Request $request)
    {
        $query = Sale::query()->with(['customer', 'cashier', 'payments.paymentMethod', 'items']);

        // Filters
        if ($request->filled('invoice')) {
            $query->where('invoice_number', 'like', '%' . trim($request->invoice) . '%');
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('cashier_id')) {
            $query->where('cashier_id', $request->cashier_id);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Date Presets
        $datePreset = $request->input('date_preset');
        $today = Carbon::today();

        if ($datePreset === 'today') {
            $query->whereDate('sale_date', $today);
        } elseif ($datePreset === 'this_week') {
            $query->whereBetween('sale_date', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
        } elseif ($datePreset === 'this_month') {
            $query->whereBetween('sale_date', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()]);
        } else {
            if ($request->filled('date_from')) {
                $query->whereDate('sale_date', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('sale_date', '<=', $request->date_to);
            }
        }

        $sales = $query->latest('sale_date')->paginate(15)->withQueryString();

        // Real Summary KPI calculations (Requirement 55)
        $todayCompletedSales = Sale::where('status', SaleStatus::COMPLETED)
            ->whereDate('sale_date', $today)
            ->get();

        $todaySalesTotal = (float) $todayCompletedSales->sum('grand_total');
        $todayTransactionsCount = $todayCompletedSales->count();
        $todayDueTotal = (float) $todayCompletedSales->sum('due_amount');
        $todayAverageSale = $todayTransactionsCount > 0 ? round($todaySalesTotal / $todayTransactionsCount, 2) : 0.00;

        // Today's Gross Profit derived directly from sale_items profit_margin
        $todayProfit = (float) SaleItem::whereHas('sale', function ($sq) use ($today) {
            $sq->where('status', SaleStatus::COMPLETED)->whereDate('sale_date', $today);
        })->sum('profit_margin');

        // Cash Sales vs Credit Sales today
        $todayCashSales = (float) Sale::where('status', SaleStatus::COMPLETED)
            ->whereDate('sale_date', $today)
            ->whereHas('payments.paymentMethod', function ($pq) {
                $pq->where('type', 'cash');
            })->sum('paid_amount');

        // Total Outstanding Due across all completed sales in pharmacy
        $allOutstandingDue = (float) Sale::where('status', SaleStatus::COMPLETED)->sum('due_amount');

        $metrics = [
            'today_sales' => $todaySalesTotal,
            'today_transactions' => $todayTransactionsCount,
            'today_profit' => $todayProfit,
            'today_cash_sales' => $todayCashSales,
            'today_due_sales' => $todayDueTotal,
            'today_avg_sale' => $todayAverageSale,
            'all_outstanding_due' => $allOutstandingDue,
        ];

        $cashiers = User::whereHas('sales')->orderBy('name')->get();
        $customers = Customer::orderBy('name')->limit(50)->get();

        return view('sales.index', compact('sales', 'metrics', 'cashiers', 'customers'));
    }

    /**
     * Show Sale details with batch allocations, historical costs, payment history and audit trail.
     */
    public function show(Sale $sale)
    {
        $sale->load([
            'customer',
            'cashier',
            'prescription',
            'items.medicine.category',
            'items.medicine.generic',
            'items.unit',
            'items.batch',
            'payments.paymentMethod',
            'payments.account',
            'payments.receiver',
        ]);

        $pharmacy = Pharmacy::first();
        $invoiceSetting = InvoiceSetting::first();

        return view('sales.show', compact('sale', 'pharmacy', 'invoiceSetting'));
    }

    /**
     * Printer-friendly 80mm thermal receipt layout (Requirement 61).
     */
    public function invoiceThermal(Sale $sale)
    {
        $sale->load([
            'customer',
            'cashier',
            'items.medicine',
            'items.unit',
            'items.batch',
            'payments.paymentMethod',
        ]);

        $pharmacy = Pharmacy::first();
        $invoiceSetting = InvoiceSetting::first();

        // Audit reprint
        if (request()->has('reprint')) {
            AuditService::log('export', 'sales', $sale, null, ['reprint' => 'thermal']);
        }

        return view('sales.invoice-thermal', compact('sale', 'pharmacy', 'invoiceSetting'));
    }

    /**
     * Clean A4 printable customer invoice (Requirement 62).
     */
    public function invoiceA4(Sale $sale)
    {
        $sale->load([
            'customer',
            'cashier',
            'items.medicine.generic',
            'items.unit',
            'items.batch',
            'payments.paymentMethod',
        ]);

        $pharmacy = Pharmacy::first();
        $invoiceSetting = InvoiceSetting::first();

        // Audit reprint
        if (request()->has('reprint')) {
            AuditService::log('export', 'sales', $sale, null, ['reprint' => 'a4']);
        }

        return view('sales.invoice-a4', compact('sale', 'pharmacy', 'invoiceSetting'));
    }

    /**
     * Completed sales cannot be freely edited (Requirement 58).
     */
    public function edit(Sale $sale)
    {
        return redirect()->route('sales.show', $sale)
            ->with('error', 'Completed sales cannot be edited to preserve financial and inventory integrity. Use Sales Returns for adjustments.');
    }

    public function update(Request $request, Sale $sale)
    {
        return redirect()->route('sales.show', $sale)
            ->with('error', 'Completed sales cannot be edited.');
    }

    /**
     * Completed sales cannot be ordinary hard-deleted (Requirement 59).
     */
    public function destroy(Sale $sale)
    {
        if ($sale->isCompleted()) {
            return redirect()->route('sales.show', $sale)
                ->with('error', 'Completed sales cannot be deleted. All transaction, inventory, and payment history must remain permanently traceable.');
        }

        if ($sale->isHeld()) {
            app(\App\Services\PosSaleService::class)->cancelHeldSale($sale, Auth::id());

            return redirect()->route('sales.index')
                ->with('success', "Held sale #{$sale->invoice_number} cancelled.");
        }

        return redirect()->route('sales.index')
            ->with('error', 'Action not allowed on this sale record.');
    }
}
