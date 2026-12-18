<?php

namespace App\Models;

use App\Enums\PurchaseStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'supplier_code',
        'company_name',
        'contact_person',
        'email',
        'phone',
        'address',
        'tax_number',
        'bank_account_details',
        'opening_balance',
        'credit_limit',
        'status',
        'notes',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'credit_limit' => 'decimal:2',
    ];

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function purchaseReturns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    /**
     * Total purchases sum (received/completed only)
     */
    public function getTotalPurchasesAttribute(): float
    {
        if (isset($this->attributes['total_purchased'])) {
            return (float) $this->attributes['total_purchased'];
        }
        if (isset($this->purchases_sum_grand_total)) {
            return (float) $this->purchases_sum_grand_total;
        }
        return (float) $this->purchases()
            ->whereIn('status', [PurchaseStatus::RECEIVED, PurchaseStatus::COMPLETED, 'received', 'completed'])
            ->sum('grand_total');
    }

    /**
     * Total payments made to this supplier
     */
    public function getTotalPaidAttribute(): float
    {
        if (isset($this->attributes['total_paid'])) {
            return (float) $this->attributes['total_paid'];
        }
        if (isset($this->purchases_sum_paid_amount)) {
            return (float) $this->purchases_sum_paid_amount;
        }
        $paymentSum = (float) $this->payments()->sum('amount');
        if ($paymentSum > 0) {
            return $paymentSum;
        }
        return (float) $this->purchases()
            ->whereIn('status', [PurchaseStatus::RECEIVED, PurchaseStatus::COMPLETED, 'received', 'completed'])
            ->sum('paid_amount');
    }

    /**
     * Transaction-driven outstanding due: Opening Balance + Received Purchases - Payments
     */
    public function getOutstandingDueAttribute(): float
    {
        $due = (float)$this->opening_balance + $this->total_purchases - $this->total_paid;
        return round($due, 2);
    }

    public function getLastPurchaseAttribute(): ?Purchase
    {
        return $this->purchases()
            ->whereIn('status', [PurchaseStatus::RECEIVED, PurchaseStatus::COMPLETED, 'received', 'completed'])
            ->latest('purchase_date')
            ->first();
    }

    public function getLastPaymentAttribute(): ?SupplierPayment
    {
        return $this->payments()->latest('payment_date')->first();
    }
}
