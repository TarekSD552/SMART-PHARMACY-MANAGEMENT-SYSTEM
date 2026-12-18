<?php

namespace App\Http\Controllers;

use App\Http\Requests\SalesReturnRequest;
use App\Models\Account;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\SalesReturn;
use App\Services\SalesReturnService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SalesReturnController extends Controller
{
    public function __construct(
        protected SalesReturnService $returnService
    ) {}

    /**
     * Display a listing of sales returns with 5 KPI summary cards.
     */
    public function index(Request $request)
    {
        $today = Carbon::today();

        $metrics = [
            'today_returns' => SalesReturn::whereDate('return_date', $today)->count(),
            'total_return_amount' => (float) SalesReturn::where('status', 'completed')->sum('total_refund_amount'),
            'today_return_amount' => (float) SalesReturn::whereDate('return_date', $today)->where('status', 'completed')->sum('total_refund_amount'),
            'pending_returns' => SalesReturn::where('status', 'pending_approval')->count(),
            'completed_returns' => SalesReturn::where('status', 'completed')->count(),
            'total_refund_paid' => (float) SalesReturn::where('status', 'completed')->sum('refunded_amount'),
            'total_due_adjusted' => (float) SalesReturn::where('status', 'completed')->sum('due_adjusted'),
        ];

        $query = SalesReturn::with(['sale', 'customer', 'creator', 'items.medicine', 'refunds']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('return_number', 'like', "%{$search}%")
                    ->orWhereHas('sale', fn($sq) => $sq->where('invoice_number', 'like', "%{$search}%"))
                    ->orWhereHas('customer', fn($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($fromDate = $request->input('from_date')) {
            $query->whereDate('return_date', '>=', $fromDate);
        }

        if ($toDate = $request->input('to_date')) {
            $query->whereDate('return_date', '<=', $toDate);
        }

        $returns = $query->orderByDesc('id')->paginate(15)->withQueryString();

        return view('returns.sales.index', compact('returns', 'metrics'));
    }

    /**
     * Show form to initiate a sales return for a specific invoice.
     */
    public function create(Request $request)
    {
        $sale = null;
        $returnableData = null;

        if ($saleId = $request->input('sale_id')) {
            $sale = Sale::find($saleId);
        } elseif ($invoice = $request->input('invoice_number')) {
            $sale = Sale::where('invoice_number', trim($invoice))->first();
        }

        if ($sale) {
            if (!$sale->isCompleted()) {
                return redirect()->route('returns.sales.create')->with('error', 'Sale is not in a completed status and cannot be returned.');
            }
            if ($sale->isFullyReturned()) {
                return redirect()->route('returns.sales.create')->with('error', 'Invoice #' . $sale->invoice_number . ' has already been fully returned.');
            }

            $returnableData = $this->returnService->getReturnableSaleDetails($sale);
        }

        $paymentMethods = PaymentMethod::where('is_active', true)->get();
        $accounts = Account::where('is_active', true)->get();

        return view('returns.sales.create', compact('sale', 'returnableData', 'paymentMethods', 'accounts'));
    }

    /**
     * Store and finalize a sales return.
     */
    public function store(SalesReturnRequest $request)
    {
        $sale = Sale::findOrFail($request->input('sale_id'));

        $salesReturn = $this->returnService->processReturn(
            $sale,
            $request->validated(),
            Auth::id() ?? 1
        );

        return redirect()->route('returns.sales.show', $salesReturn)
            ->with('success', "Sales Return #{$salesReturn->return_number} has been processed successfully.");
    }

    /**
     * Show sales return details with item batches, stock movements, and financial settlements.
     */
    public function show(SalesReturn $salesReturn)
    {
        $salesReturn->loadMissing([
            'sale.cashier',
            'customer',
            'creator',
            'approver',
            'items.medicine',
            'items.batch',
            'items.unit',
            'items.saleItem',
            'refunds.paymentMethod',
            'refunds.account',
            'refunds.processor',
        ]);

        return view('returns.sales.show', compact('salesReturn'));
    }

    /**
     * Print standard return/credit note receipt.
     */
    public function printReceipt(SalesReturn $salesReturn)
    {
        $salesReturn->loadMissing([
            'sale.cashier',
            'customer',
            'creator',
            'items.medicine',
            'items.batch',
            'items.unit',
            'refunds.paymentMethod',
        ]);

        return view('returns.sales.receipt', compact('salesReturn'));
    }

    /**
     * Completed returns must not be edited.
     */
    public function edit(SalesReturn $salesReturn)
    {
        abort(403, 'Completed sales returns cannot be edited to maintain financial and inventory integrity.');
    }

    public function update(Request $request, SalesReturn $salesReturn)
    {
        abort(403, 'Completed sales returns cannot be edited.');
    }

    /**
     * Completed returns must not be deleted.
     */
    public function destroy(SalesReturn $salesReturn)
    {
        abort(403, 'Completed sales returns cannot be deleted. History must remain traceable.');
    }
}
