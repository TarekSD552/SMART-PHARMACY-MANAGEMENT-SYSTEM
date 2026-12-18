<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\PurchaseStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Purchase extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'purchase_number',
        'invoice_number',
        'supplier_id',
        'purchase_order_id',
        'purchase_date',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'shipping_cost',
        'grand_total',
        'paid_amount',
        'due_amount',
        'payment_status',
        'status',
        'return_status',
        'created_by',
        'received_by',
        'received_at',
        'notes',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'received_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'payment_status' => PaymentStatus::class,
        'status' => PurchaseStatus::class,
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function isDraft(): bool
    {
        return $this->status === PurchaseStatus::DRAFT;
    }

    public function isReceived(): bool
    {
        return in_array($this->status, [PurchaseStatus::RECEIVED, PurchaseStatus::COMPLETED], true);
    }

    public function isPartiallyReturned(): bool
    {
        return $this->return_status === 'partially_returned';
    }

    public function isFullyReturned(): bool
    {
        return $this->return_status === 'fully_returned';
    }

    public function canBeReturned(): bool
    {
        return $this->isReceived() && !$this->isFullyReturned();
    }

    public function canBeEdited(): bool
    {
        return $this->isDraft();
    }

    public function canBeDeleted(): bool
    {
        return $this->isDraft();
    }

    public function canBeReceived(): bool
    {
        return in_array($this->status, [PurchaseStatus::DRAFT, PurchaseStatus::PENDING], true);
    }

    /**
     * Generate a concurrency-safe unique purchase number: PUR-YYYYMMDD-XXXXX
     */
    public static function generatePurchaseNumber(): string
    {
        $prefix = 'PUR-' . date('Ymd') . '-';
        $latest = self::withTrashed()
            ->where('purchase_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('purchase_number');

        if ($latest && preg_match('/' . preg_quote($prefix, '/') . '(\d+)/', $latest, $matches)) {
            $sequence = (int)$matches[1] + 1;
        } else {
            $sequence = 1;
        }

        $number = $prefix . str_pad((string)$sequence, 5, '0', STR_PAD_LEFT);

        while (self::withTrashed()->where('purchase_number', $number)->exists()) {
            $sequence++;
            $number = $prefix . str_pad((string)$sequence, 5, '0', STR_PAD_LEFT);
        }

        return $number;
    }
}
