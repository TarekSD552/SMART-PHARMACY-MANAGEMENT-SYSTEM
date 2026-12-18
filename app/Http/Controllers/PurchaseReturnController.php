<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseReturnRequest;
use App\Http\Requests\SupplierRefundRequest;
use App\Models\Account;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Services\PurchaseReturnService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PurchaseReturnController extends Controller
{
    public function __construct(
        protected PurchaseReturnService $returnService
    ) {}

    /**
     * Display a listing of purchase returns with summary cards.
     */
    public function index(Request $request)
    {
        $today = Carbon::today();

        $metrics = [
            'today_returns' => PurchaseReturn::whereDate('return_date', $today)->count(),
            'total_return_amount' => (float) PurchaseReturn::where('status', 'completed')->sum('total_amount'),
            'today_return_amount' => (float) PurchaseReturn::whereDate('return_date', $today)->where('status', 'completed')->sum('total_amount'),
            'pending_returns' => PurchaseReturn::where('status', 'pending_approval')->count(),
            'completed_returns' => PurchaseReturn::where('status', 'completed')->count(),
            'total_due_adjusted' => (float) PurchaseReturn::where('status', 'completed')->sum('due_adjusted'),
            'total_refund_receivable' => (float) PurchaseReturn::where('status', 'completed')->sum('refund_amount'),
        ];

        $query = PurchaseReturn::with(['purchase', 'supplier', 'creator', 'items.medicine', 'refunds']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('return_number', 'like', "%{$search}%")
                    ->orWhereHas('purchase', fn($pq) => $pq->where('purchase_number', 'like', "%{$search}%")->orWhere('invoice_number', 'like', "%{$search}%"))
                    ->orWhereHas('supplier', fn($sq) => $sq->where('company_name', 'like', "%{$search}%"));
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

        return view('returns.purchases.index', compact('returns', 'metrics'));
    }

    /**
     * Show form to initiate a purchase return for a specific purchase.
     */
    public function create(Request $request)
    {
        $purchase = null;
        $returnableData = null;

        if ($purchaseId = $request->input('purchase_id')) {
            $purchase = Purchase::find($purchaseId);
        } elseif ($purNum = $request->input('purchase_number')) {
            $purchase = Purchase::where('purchase_number', trim($purNum))->first();
        }

        if ($purchase) {
            if (!$purchase->isReceived()) {
                return redirect()->route('returns.purchases.create')->with('error', 'Purchase is not marked as received and cannot be returned.');
            }
            if ($purchase->isFullyReturned()) {
                return redirect()->route('returns.purchases.create')->with('error', 'Purchase #' . $purchase->purchase_number . ' has already been fully returned.');
            }

            $returnableData = $this->returnService->getReturnablePurchaseDetails($purchase);
        }

        $paymentMethods = PaymentMethod::where('is_active', true)->get();
        $accounts = Account::where('is_active', true)->get();

        return view('returns.purchases.create', compact('purchase', 'returnableData', 'paymentMethods', 'accounts'));
    }

    /**
     * Store and finalize a purchase return.
     */
    public function store(PurchaseReturnRequest $request)
    {
        $purchase = Purchase::findOrFail($request->input('purchase_id'));

        $purchaseReturn = $this->returnService->processReturn(
            $purchase,
            $request->validated(),
            Auth::id() ?? 1
        );

        return redirect()->route('returns.purchases.show', $purchaseReturn)
            ->with('success', "Purchase Return #{$purchaseReturn->return_number} processed successfully.");
    }

    /**
     * Show purchase return details with exact batch deductions and supplier accounts.
     */
    public function show(PurchaseReturn $purchaseReturn)
    {
        $purchaseReturn->loadMissing([
            'purchase.receiver',
            'supplier',
            'creator',
            'approver',
            'items.medicine',
            'items.batch',
            'items.unit',
            'items.purchaseItem',
            'refunds.paymentMethod',
            'refunds.account',
            'refunds.processor',
        ]);

        $paymentMethods = PaymentMethod::where('is_active', true)->get();
        $accounts = Account::where('is_active', true)->get();

        $alreadyRefunded = (float) $purchaseReturn->refunds()->sum('amount');
        $remainingRefundable = max(0.00, round((float) $purchaseReturn->refund_amount - $alreadyRefunded, 2));

        return view('returns.purchases.show', compact('purchaseReturn', 'paymentMethods', 'accounts', 'remainingRefundable'));
    }

    /**
     * Record supplier refund receipt.
     */
    public function storeSupplierRefund(PurchaseReturn $purchaseReturn, SupplierRefundRequest $request)
    {
        $supplierRefund = $this->returnService->recordSupplierRefund(
            $purchaseReturn,
            $request->validated(),
            Auth::id() ?? 1
        );

        return redirect()->route('returns.purchases.show', $purchaseReturn)
            ->with('success', "Supplier refund #{$supplierRefund->refund_number} of ৳{$supplierRefund->amount} recorded successfully.");
    }

    /**
     * Completed returns must not be edited.
     */
    public function edit(PurchaseReturn $purchaseReturn)
    {
        abort(403, 'Completed purchase returns cannot be edited.');
    }

    public function update(Request $request, PurchaseReturn $purchaseReturn)
    {
        abort(403, 'Completed purchase returns cannot be edited.');
    }

    /**
     * Completed returns must not be deleted.
     */
    public function destroy(PurchaseReturn $purchaseReturn)
    {
        abort(403, 'Completed purchase returns cannot be deleted. History must remain traceable.');
    }
}
