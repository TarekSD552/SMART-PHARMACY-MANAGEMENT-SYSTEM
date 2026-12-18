<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_code',
        'user_id',
        'name',
        'phone',
        'email',
        'address',
        'date_of_birth',
        'gender',
        'blood_group',
        'opening_balance',
        'credit_limit',
        'loyalty_points',
        'is_loyalty_eligible',
        'status',
        'notes',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'opening_balance' => 'decimal:2',
        'credit_limit' => 'decimal:2',
        'is_loyalty_eligible' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CustomerPayment::class);
    }

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    public function getOutstandingDueAttribute(): float
    {
        $opening = (float) $this->opening_balance;
        $salesDue = (float) $this->sales()
            ->whereIn('status', ['completed', \App\Enums\SaleStatus::COMPLETED])
            ->sum('due_amount');

        // Customer payments that were not linked to a specific sale reduce opening/general due
        $unlinkedPayments = (float) $this->payments()
            ->whereNull('sale_id')
            ->sum('amount');

        return max(0.00, round($opening + $salesDue - $unlinkedPayments, 2));
    }

    public function getTotalSalesAttribute(): float
    {
        return (float) $this->sales()
            ->whereIn('status', ['completed', \App\Enums\SaleStatus::COMPLETED])
            ->sum('grand_total');
    }

    public function getTotalPaidAttribute(): float
    {
        $posPaid = (float) $this->sales()
            ->whereIn('status', ['completed', \App\Enums\SaleStatus::COMPLETED])
            ->sum('paid_amount');

        $unlinkedPayments = (float) $this->payments()
            ->whereNull('sale_id')
            ->sum('amount');

        return round($posPaid + $unlinkedPayments, 2);
    }

    public function getLastSaleAttribute(): ?Sale
    {
        return $this->sales()
            ->whereIn('status', ['completed', \App\Enums\SaleStatus::COMPLETED])
            ->latest('sale_date')
            ->first();
    }

    public function getLastPaymentAttribute(): ?CustomerPayment
    {
        return $this->payments()
            ->latest('payment_date')
            ->first();
    }
}
