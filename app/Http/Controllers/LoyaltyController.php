<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\LoyaltyTransaction;
use App\Models\Setting;
use App\Services\AuditService;
use App\Services\LoyaltyService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoyaltyController extends Controller
{
    /**
     * Loyalty Dashboard & Transactions Overview.
     */
    public function index(Request $request)
    {
        $query = LoyaltyTransaction::with(['customer', 'sale']);

        if ($request->filled('type')) {
            $query->where('transaction_type', $request->type);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                  ->orWhereHas('customer', fn($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
            });
        }

        $transactions = $query->orderByDesc('id')->paginate(15)->withQueryString();

        $metrics = [
            'is_enabled' => LoyaltyService::isEnabled(),
            'total_earned' => (int) LoyaltyTransaction::where('transaction_type', 'earn')->sum('points_earned'),
            'total_redeemed' => (int) LoyaltyTransaction::where('transaction_type', 'redeem')->sum('points_redeemed'),
            'total_reversed' => (int) LoyaltyTransaction::where('transaction_type', 'reverse')->sum('points_redeemed'),
            'active_points_in_market' => (int) Customer::sum('loyalty_points'),
            'loyalty_members' => Customer::where('loyalty_points', '>', 0)->count(),
        ];

        $topCustomers = Customer::where('loyalty_points', '>', 0)
            ->orderByDesc('loyalty_points')
            ->take(5)
            ->get();

        $settings = [
            'enabled' => (bool) Setting::get('loyalty_enabled', true),
            'spend_per_point' => (float) Setting::get('loyalty_spend_per_point', 100.0),
            'point_value' => (float) Setting::get('loyalty_point_redemption_value', 1.00),
            'min_points' => (int) Setting::get('loyalty_min_redemption_points', 10),
            'max_points' => (int) Setting::get('loyalty_max_redemption_points', 500),
        ];

        return view('loyalty.index', compact('transactions', 'metrics', 'topCustomers', 'settings'));
    }

    /**
     * Customer Loyalty Ledger.
     */
    public function customerLedger(Customer $customer)
    {
        $transactions = LoyaltyTransaction::where('customer_id', $customer->id)
            ->with('sale')
            ->orderByDesc('id')
            ->paginate(15);

        return view('loyalty.customer', compact('customer', 'transactions'));
    }

    /**
     * Update Loyalty Program Configuration Rules.
     */
    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'loyalty_enabled' => ['nullable', 'boolean'],
            'loyalty_spend_per_point' => ['required', 'numeric', 'min:1'],
            'loyalty_point_redemption_value' => ['required', 'numeric', 'min:0.01'],
            'loyalty_min_redemption_points' => ['required', 'integer', 'min:1'],
            'loyalty_max_redemption_points' => ['required', 'integer', 'min:1'],
        ]);

        Setting::set('loyalty_enabled', $request->boolean('loyalty_enabled'), 'loyalty', 'boolean', 'Enable customer loyalty rewards program');
        Setting::set('loyalty_spend_per_point', (float) $validated['loyalty_spend_per_point'], 'loyalty', 'float', 'Spend amount required to earn 1 point');
        Setting::set('loyalty_point_redemption_value', (float) $validated['loyalty_point_redemption_value'], 'loyalty', 'float', 'Currency discount value of 1 point');
        Setting::set('loyalty_min_redemption_points', (int) $validated['loyalty_min_redemption_points'], 'loyalty', 'integer', 'Minimum points required to redeem');
        Setting::set('loyalty_max_redemption_points', (int) $validated['loyalty_max_redemption_points'], 'loyalty', 'integer', 'Maximum points allowed to redeem per sale');

        AuditService::log('update', 'settings', null, null, [
            'action' => 'loyalty_settings_updated',
            'enabled' => $request->boolean('loyalty_enabled'),
            'spend_per_point' => $validated['loyalty_spend_per_point'],
        ]);

        return redirect()->back()
            ->with('success', 'Loyalty reward rules and configuration updated successfully.');
    }

    /**
     * Admin manual adjustment of customer loyalty points.
     */
    public function adjustPoints(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'adjustment_type' => ['required', 'in:credit,debit'],
            'points' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $points = (int) $validated['points'];
        $type = $validated['adjustment_type'];

        DB::transaction(function () use ($customer, $points, $type, $validated) {
            /** @var Customer $cust */
            $cust = Customer::where('id', $customer->id)->lockForUpdate()->firstOrFail();

            if ($type === 'debit') {
                $newBalance = max(0, $cust->loyalty_points - $points);
                $cust->update(['loyalty_points' => $newBalance]);

                LoyaltyTransaction::create([
                    'customer_id' => $cust->id,
                    'points_earned' => 0,
                    'points_redeemed' => $points,
                    'points_balance' => $newBalance,
                    'transaction_type' => 'adjustment',
                    'notes' => 'Manual deduction: ' . $validated['reason'],
                    'created_at' => Carbon::now(),
                ]);
            } else {
                $newBalance = $cust->loyalty_points + $points;
                $cust->update(['loyalty_points' => $newBalance]);

                LoyaltyTransaction::create([
                    'customer_id' => $cust->id,
                    'points_earned' => $points,
                    'points_redeemed' => 0,
                    'points_balance' => $newBalance,
                    'transaction_type' => 'adjustment',
                    'notes' => 'Manual credit: ' . $validated['reason'],
                    'created_at' => Carbon::now(),
                ]);
            }
        });

        AuditService::log('update', 'loyalty', $customer, null, [
            'customer_id' => $customer->id,
            'type' => $type,
            'points' => $points,
            'reason' => $validated['reason'],
        ]);

        return redirect()->back()
            ->with('success', "Loyalty points for {$customer->name} adjusted successfully.");
    }
}
