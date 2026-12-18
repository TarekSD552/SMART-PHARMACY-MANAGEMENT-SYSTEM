<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    /**
     * List all coupons.
     */
    public function index(Request $request)
    {
        $query = Coupon::query();

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where('code', 'like', "%{$search}%");
        }

        $coupons = $query->orderByDesc('id')->paginate(15)->withQueryString();

        $metrics = [
            'total' => Coupon::count(),
            'active' => Coupon::where('is_active', true)->whereDate('valid_until', '>=', Carbon::today())->count(),
            'total_redemptions' => (int) Coupon::sum('usage_count'),
        ];

        return view('coupons.index', compact('coupons', 'metrics'));
    }

    /**
     * Store new coupon.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:coupons,code'],
            'discount_type' => ['required', 'in:fixed,percentage'],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'min_purchase' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $coupon = Coupon::create([
            'code' => strtoupper(trim($validated['code'])),
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_purchase' => $validated['min_purchase'] ?? 0,
            'max_discount' => $validated['max_discount'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'usage_count' => 0,
            'valid_from' => $validated['valid_from'],
            'valid_until' => $validated['valid_until'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditService::log('create', 'coupons', $coupon, null, [
            'code' => $coupon->code,
            'discount_type' => $coupon->discount_type,
            'discount_value' => $coupon->discount_value,
        ]);

        return redirect()->route('coupons.index')
            ->with('success', "Coupon '{$coupon->code}' created successfully.");
    }

    /**
     * Update coupon.
     */
    public function update(Request $request, Coupon $coupon)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('coupons', 'code')->ignore($coupon->id)],
            'discount_type' => ['required', 'in:fixed,percentage'],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'min_purchase' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $oldValues = $coupon->toArray();

        $coupon->update([
            'code' => strtoupper(trim($validated['code'])),
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_purchase' => $validated['min_purchase'] ?? 0,
            'max_discount' => $validated['max_discount'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'valid_from' => $validated['valid_from'],
            'valid_until' => $validated['valid_until'],
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditService::log('update', 'coupons', $coupon, $oldValues, [
            'code' => $coupon->code,
            'is_active' => $coupon->is_active,
        ]);

        return redirect()->route('coupons.index')
            ->with('success', "Coupon '{$coupon->code}' updated successfully.");
    }

    /**
     * Delete coupon.
     */
    public function destroy(Coupon $coupon)
    {
        $code = $coupon->code;
        $coupon->delete();

        AuditService::log('delete', 'coupons', null, ['code' => $code], null);

        return redirect()->route('coupons.index')
            ->with('success', "Coupon '{$code}' deleted successfully.");
    }

    /**
     * Validate coupon code for POS / Checkout API.
     */
    public function apiValidate(Request $request): JsonResponse
    {
        $code = strtoupper(trim($request->input('code', '')));
        $subtotal = (float) $request->input('subtotal', 0);

        if (empty($code)) {
            return response()->json(['valid' => false, 'message' => 'Please provide a coupon code.'], 422);
        }

        $coupon = Coupon::where('code', $code)->first();
        if (!$coupon) {
            return response()->json(['valid' => false, 'message' => 'Invalid or unrecognized coupon code.'], 404);
        }

        if (!$coupon->is_active) {
            return response()->json(['valid' => false, 'message' => 'This coupon has been disabled.'], 400);
        }

        $today = Carbon::today()->format('Y-m-d');
        if ($coupon->valid_from && $today < $coupon->valid_from->format('Y-m-d')) {
            return response()->json(['valid' => false, 'message' => 'This coupon is not active yet.'], 400);
        }

        if ($coupon->valid_until && $today > $coupon->valid_until->format('Y-m-d')) {
            return response()->json(['valid' => false, 'message' => 'This coupon has expired.'], 400);
        }

        if ($coupon->usage_limit !== null && $coupon->usage_count >= $coupon->usage_limit) {
            return response()->json(['valid' => false, 'message' => 'This coupon has reached its maximum total usage limit.'], 400);
        }

        if ($coupon->min_purchase > 0 && $subtotal < $coupon->min_purchase) {
            return response()->json([
                'valid' => false,
                'message' => "Minimum purchase of ৳" . number_format($coupon->min_purchase, 2) . " required to apply this coupon.",
            ], 400);
        }

        // Calculate discount
        $discountAmount = 0.0;
        if ($coupon->discount_type === 'percentage') {
            $discountAmount = round($subtotal * ($coupon->discount_value / 100), 2);
            if ($coupon->max_discount > 0 && $discountAmount > $coupon->max_discount) {
                $discountAmount = (float) $coupon->max_discount;
            }
        } else {
            $discountAmount = min($subtotal, (float) $coupon->discount_value);
        }

        return response()->json([
            'valid' => true,
            'coupon_id' => $coupon->id,
            'code' => $coupon->code,
            'discount_type' => $coupon->discount_type,
            'discount_value' => (float) $coupon->discount_value,
            'discount_amount' => $discountAmount,
            'message' => "Coupon '{$coupon->code}' applied successfully!",
        ]);
    }
}
