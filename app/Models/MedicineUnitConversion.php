<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineUnitConversion extends Model
{
    use HasFactory;

    protected $fillable = [
        'medicine_id',
        'unit_id',
        'conversion_factor',
        'is_purchase_unit',
        'is_sale_unit',
        'unit_barcode',
        'selling_price',
    ];

    protected $casts = [
        'conversion_factor' => 'decimal:4',
        'is_purchase_unit' => 'boolean',
        'is_sale_unit' => 'boolean',
        'selling_price' => 'decimal:2',
    ];

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
