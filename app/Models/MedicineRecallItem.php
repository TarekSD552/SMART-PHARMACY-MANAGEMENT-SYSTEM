<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineRecallItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'medicine_recall_id',
        'medicine_id',
        'batch_id',
        'recalled_quantity',
        'status',
        'notes',
    ];

    protected $casts = [
        'recalled_quantity' => 'decimal:2',
    ];

    public function recall(): BelongsTo
    {
        return $this->belongsTo(MedicineRecall::class, 'medicine_recall_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MedicineBatch::class);
    }
}
