<?php

namespace App\Http\Controllers;

use App\Models\PurchaseReturn;
use App\Models\SalesReturn;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReturnsCenterController extends Controller
{
    /**
     * Display Returns & Refunds Command Center.
     */
    public function index(Request $request)
    {
        $today = Carbon::today();

        $metrics = [
            'today_sales_returns' => SalesReturn::whereDate('return_date', $today)->count(),
            'total_sales_refunded' => (float) SalesReturn::where('status', 'completed')->sum('total_refund_amount'),
            'today_purchase_returns' => PurchaseReturn::whereDate('return_date', $today)->count(),
            'total_purchase_returned' => (float) PurchaseReturn::where('status', 'completed')->sum('total_amount'),
            'total_cash_refunded' => (float) SalesReturn::where('status', 'completed')->sum('refunded_amount'),
            'total_supplier_receivable' => (float) PurchaseReturn::where('status', 'completed')->sum('refund_amount'),
        ];

        $recentSalesReturns = SalesReturn::with(['sale', 'customer', 'creator'])
            ->orderByDesc('id')
            ->take(8)
            ->get();

        $recentPurchaseReturns = PurchaseReturn::with(['purchase', 'supplier', 'creator'])
            ->orderByDesc('id')
            ->take(8)
            ->get();

        return view('returns.index', compact('metrics', 'recentSalesReturns', 'recentPurchaseReturns'));
    }
}
