<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medicine extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'generic_id',
        'manufacturer_id',
        'dosage_form_id',
        'base_unit_id',
        'name',
        'slug',
        'sku',
        'barcode',
        'internal_code',
        'strength',
        'shelf_location',
        'reorder_level',
        'min_stock',
        'max_stock',
        'preferred_reorder_quantity',
        'purchase_price',
        'selling_price',
        'mrp',
        'tax_rate',
        'is_prescription_required',
        'is_taxable',
        'is_narcotic',
        'status',
        'image',
        'notes',
    ];

    protected $casts = [
        'reorder_level' => 'decimal:2',
        'min_stock' => 'decimal:2',
        'max_stock' => 'decimal:2',
        'preferred_reorder_quantity' => 'decimal:2',
        'purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'mrp' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'is_prescription_required' => 'boolean',
        'is_taxable' => 'boolean',
        'is_narcotic' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(MedicineCategory::class, 'category_id');
    }

    public function generic(): BelongsTo
    {
        return $this->belongsTo(GenericName::class, 'generic_id');
    }

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class, 'manufacturer_id');
    }

    public function dosageForm(): BelongsTo
    {
        return $this->belongsTo(DosageForm::class, 'dosage_form_id');
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'base_unit_id');
    }

    public function unitConversions(): HasMany
    {
        return $this->hasMany(MedicineUnitConversion::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * Calculate current total stock derived from active batches.
     */
    public function getTotalStockAttribute(): float
    {
        return $this->sellable_stock;
    }

    /**
     * Sellable stock: available > 0, unexpired, non-blocked, non-recalled.
     */
    public function getSellableStockAttribute(): float
    {
        return (float) $this->batches()
            ->where('available_quantity', '>', 0)
            ->where('is_blocked', false)
            ->where('is_recalled', false)
            ->whereNotIn('status', ['expired', 'recalled', 'depleted', 'blocked'])
            ->whereDate('expiry_date', '>', now()->toDateString())
            ->sum('available_quantity');
    }

    /**
     * Total physical inventory stored in pharmacy (regardless of disposition).
     */
    public function getPhysicalStockAttribute(): float
    {
        return (float) $this->batches()->sum('available_quantity');
    }

    public function isOutOfStock(): bool
    {
        return $this->sellable_stock <= 0.0001;
    }

    public function isLowStock(): bool
    {
        return $this->sellable_stock > 0.0001 && $this->sellable_stock <= (float) $this->reorder_level;
    }

    public function getIsOutOfStockAttribute(): bool
    {
        return $this->isOutOfStock();
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->isLowStock();
    }

    public function getStockStatusAttribute(): string
    {
        if ($this->isOutOfStock()) {
            return 'out_of_stock';
        }
        if ($this->isLowStock()) {
            return 'low_stock';
        }
        return 'in_stock';
    }
}
