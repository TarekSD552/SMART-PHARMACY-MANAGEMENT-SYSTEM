<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'invoice_number',
        'customer_id',
        'cashier_id',
        'prescription_id',
        'sale_date',
        'subtotal',
        'discount_type',
        'discount_amount',
        'coupon_id',
        'tax_amount',
        'rounding_adjustment',
        'grand_total',
        'paid_amount',
        'due_amount',
        'change_amount',
        'payment_status',
        'status',
        'return_status',
        'notes',
        'verification_token',
        'cart_payload',
        'held_at',
        'cash_shift_id',
    ];

    /**
     * Ensure a secure verification token exists for public invoice QR verification.
     */
    public function ensureVerificationToken(): string
    {
        if (empty($this->verification_token)) {
            $this->verification_token = hash('sha256', $this->id . '-' . $this->invoice_number . '-' . ($this->created_at?->timestamp ?? time()) . '-' . config('app.key'));
            $this->saveQuietly();
        }
        return $this->verification_token;
    }

    public function getVerificationUrlAttribute(): string
    {
        $token = $this->ensureVerificationToken();
        return route('invoices.verify', ['token' => $token]);
    }

    protected $casts = [
        'sale_date' => 'datetime',
        'held_at' => 'datetime',
        'cart_payload' => 'array',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'rounding_adjustment' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'payment_status' => PaymentStatus::class,
        'status' => SaleStatus::class,
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(CashShift::class, 'cash_shift_id');
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturn::class);
    }

    public function customerPayments(): HasMany
    {
        return $this->hasMany(CustomerPayment::class);
    }

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    /**
     * Compute total gross profit across all line items of this sale.
     */
    public function getTotalProfitAttribute(): float
    {
        return (float) $this->items()->sum('profit_margin');
    }

    public function isCompleted(): bool
    {
        return $this->status === SaleStatus::COMPLETED || $this->status?->value === 'completed';
    }

    public function isHeld(): bool
    {
        return $this->status === SaleStatus::HELD || $this->status?->value === 'held';
    }

    public function isPartiallyReturned(): bool
    {
        return $this->return_status === 'partially_returned';
    }

    public function isFullyReturned(): bool
    {
        return $this->return_status === 'fully_returned' || $this->status === SaleStatus::RETURNED || $this->status?->value === 'returned';
    }

    public function canBeReturned(): bool
    {
        return $this->isCompleted() && !$this->isFullyReturned();
    }

    public function canBeResumed(): bool
    {
        return $this->isHeld();
    }

    public function canBeCancelled(): bool
    {
        return $this->isHeld();
    }

    /**
     * Generate concurrency-safe unique sale/invoice number: INV-YYYYMMDD-XXXXX
     */
    public static function generateInvoiceNumber(): string
    {
        $setting = InvoiceSetting::first();
        $prefixStr = ($setting && !empty($setting->invoice_prefix)) ? trim($setting->invoice_prefix) : 'INV';
        $prefix = rtrim($prefixStr, '-') . '-' . date('Ymd') . '-';

        $latest = self::withTrashed()
            ->where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('invoice_number');

        if ($latest && preg_match('/' . preg_quote($prefix, '/') . '(\d+)/', $latest, $matches)) {
            $sequence = (int)$matches[1] + 1;
        } else {
            $sequence = 1;
        }

        $number = $prefix . str_pad((string)$sequence, 5, '0', STR_PAD_LEFT);

        while (self::withTrashed()->where('invoice_number', $number)->exists()) {
            $sequence++;
            $number = $prefix . str_pad((string)$sequence, 5, '0', STR_PAD_LEFT);
        }

        return $number;
    }
}
