<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\LoyaltyTransaction;
use App\Models\Sale;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class LoyaltyService
{
    /**
     * Check if loyalty program is currently enabled.
     */
    public static function isEnabled(): bool
    {
        return (bool) Setting::get('loyalty_enabled', true);
    }

    /**
     * Calculate points that can be earned for a given spend amount.
     */
    public static function calculatePointsEarned(float $amount): int
    {
        if (!self::isEnabled() || $amount <= 0) {
            return 0;
        }

        $spendPerPoint = (float) Setting::get('loyalty_spend_per_point', 100.0);
        if ($spendPerPoint <= 0) {
            $spendPerPoint = 100.0;
        }

        return (int) floor($amount / $spendPerPoint);
    }

    /**
     * Award loyalty points for an eligible completed sale.
     */
    public static function earnPointsForSale(Sale $sale): ?LoyaltyTransaction
    {
        if (!self::isEnabled() || !$sale->customer_id) {
            return null;
        }

        $pointsToEarn = self::calculatePointsEarned((float) $sale->final_amount);
        if ($pointsToEarn <= 0) {
            return null;
        }

        return DB::transaction(function () use ($sale, $pointsToEarn) {
            /** @var Customer $customer */
            $customer = Customer::where('id', $sale->customer_id)
                ->lockForUpdate()
                ->firstOrFail();

            $newBalance = $customer->loyalty_points + $pointsToEarn;
            $customer->update(['loyalty_points' => $newBalance]);

            return LoyaltyTransaction::create([
                'customer_id' => $customer->id,
                'sale_id' => $sale->id,
                'points_earned' => $pointsToEarn,
                'points_redeemed' => 0,
                'points_balance' => $newBalance,
                'transaction_type' => 'earn',
                'notes' => "Earned {$pointsToEarn} points on Invoice #{$sale->invoice_number}",
                'created_at' => Carbon::now(),
            ]);
        });
    }

    /**
     * Reverse loyalty points when an item or sale is returned.
     */
    public static function reversePointsForReturn(int $customerId, float $refundAmount, ?int $saleId = null, ?string $reference = null): ?LoyaltyTransaction
    {
        if (!self::isEnabled() || $customerId <= 0 || $refundAmount <= 0) {
            return null;
        }

        $pointsToReverse = self::calculatePointsEarned($refundAmount);
        if ($pointsToReverse <= 0) {
            return null;
        }

        return DB::transaction(function () use ($customerId, $pointsToReverse, $saleId, $reference) {
            /** @var Customer $customer */
            $customer = Customer::where('id', $customerId)
                ->lockForUpdate()
                ->firstOrFail();

            // Reverse points without allowing negative balance if possible
            $pointsDeducted = min($customer->loyalty_points, $pointsToReverse);
            $newBalance = max(0, $customer->loyalty_points - $pointsDeducted);
            $customer->update(['loyalty_points' => $newBalance]);

            return LoyaltyTransaction::create([
                'customer_id' => $customer->id,
                'sale_id' => $saleId,
                'points_earned' => 0,
                'points_redeemed' => $pointsDeducted,
                'points_balance' => $newBalance,
                'transaction_type' => 'reverse',
                'notes' => "Reversed {$pointsDeducted} points on refund" . ($reference ? " ({$reference})" : ''),
                'created_at' => Carbon::now(),
            ]);
        });
    }

    /**
     * Redeem customer loyalty points for a discount value.
     */
    public static function redeemPoints(int $customerId, int $pointsToRedeem, ?int $saleId = null): array
    {
        if (!self::isEnabled()) {
            throw new RuntimeException('Loyalty system is currently disabled.');
        }

        if ($pointsToRedeem <= 0) {
            throw new InvalidArgumentException('Points to redeem must be greater than zero.');
        }

        $minPoints = (int) Setting::get('loyalty_min_redemption_points', 10);
        $maxPoints = (int) Setting::get('loyalty_max_redemption_points', 500);

        if ($pointsToRedeem < $minPoints) {
            throw new InvalidArgumentException("Minimum redemption threshold is {$minPoints} points.");
        }

        if ($maxPoints > 0 && $pointsToRedeem > $maxPoints) {
            throw new InvalidArgumentException("Maximum redemption limit per transaction is {$maxPoints} points.");
        }

        $pointValue = (float) Setting::get('loyalty_point_redemption_value', 1.00);

        return DB::transaction(function () use ($customerId, $pointsToRedeem, $pointValue, $saleId) {
            /** @var Customer $customer */
            $customer = Customer::where('id', $customerId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($customer->loyalty_points < $pointsToRedeem) {
                throw new RuntimeException("Insufficient loyalty points balance (Available: {$customer->loyalty_points}, Requested: {$pointsToRedeem}).");
            }

            $discountAmount = round($pointsToRedeem * $pointValue, 2);
            $newBalance = $customer->loyalty_points - $pointsToRedeem;
            $customer->update(['loyalty_points' => $newBalance]);

            $tx = LoyaltyTransaction::create([
                'customer_id' => $customer->id,
                'sale_id' => $saleId,
                'points_earned' => 0,
                'points_redeemed' => $pointsToRedeem,
                'points_balance' => $newBalance,
                'transaction_type' => 'redeem',
                'notes' => "Redeemed {$pointsToRedeem} points for ৳" . number_format($discountAmount, 2) . " discount",
                'created_at' => Carbon::now(),
            ]);

            return [
                'transaction' => $tx,
                'points_redeemed' => $pointsToRedeem,
                'discount_amount' => $discountAmount,
                'new_balance' => $newBalance,
            ];
        });
    }
}
