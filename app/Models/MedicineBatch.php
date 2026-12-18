<?php

namespace App\Models;

use App\Enums\BatchStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicineBatch extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'medicine_id',
        'supplier_id',
        'batch_number',
        'manufacturing_date',
        'expiry_date',
        'purchase_cost',
        'selling_price',
        'mrp',
        'received_quantity',
        'available_quantity',
        'is_recalled',
        'is_blocked',
        'blocked_reason',
        'blocked_at',
        'blocked_by',
        'status',
        'created_by',
    ];

    protected $casts = [
        'manufacturing_date' => 'date',
        'expiry_date' => 'date',
        'blocked_at' => 'datetime',
        'purchase_cost' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'mrp' => 'decimal:2',
        'received_quantity' => 'decimal:2',
        'available_quantity' => 'decimal:2',
        'is_recalled' => 'boolean',
        'is_blocked' => 'boolean',
        'status' => BatchStatus::class,
    ];

    protected $appends = [
        'medicine_name',
    ];

    public function getMedicineNameAttribute(): ?string
    {
        return $this->medicine?->name;
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'batch_id');
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class, 'batch_id');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class, 'batch_id');
    }

    public function isExpired(): bool
    {
        return $this->expiry_date->isPast();
    }

    public function isNearExpiry(int $daysThreshold = 90): bool
    {
        return ! $this->isExpired() && $this->expiry_date->diffInDays(now()) <= $daysThreshold;
    }

    public function blockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public function isQuarantined(): bool
    {
        return (bool) $this->is_blocked;
    }

    public function isSellable(): bool
    {
        return (float) $this->available_quantity > 0
            && ! $this->is_blocked
            && ! $this->is_recalled
            && ! $this->isExpired()
            && ! in_array($this->status, [BatchStatus::EXPIRED, BatchStatus::RECALLED, BatchStatus::DEPLETED, 'expired', 'recalled', 'depleted']);
    }

    /**
     * Backward compatibility accessor for available quantity.
     */
    public function getQuantityAttribute(): float
    {
        return (float) ($this->available_quantity ?? 0);
    }
}
