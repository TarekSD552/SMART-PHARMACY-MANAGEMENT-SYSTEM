<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\DB;

class MedicineRecall extends Model
{
    use HasFactory;

    protected $fillable = [
        'recall_number',
        'recall_date',
        'reason',
        'initiated_by',
        'status',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'recall_date' => 'date',
    ];

    public static function generateRecallNumber(): string
    {
        return DB::transaction(function () {
            $prefix = 'REC-' . date('Ymd') . '-';
            $last = self::where('recall_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderBy('id', 'desc')
                ->first();

            $seq = 1;
            if ($last && preg_match('/-(\d+)$/', $last->recall_number, $matches)) {
                $seq = (int) $matches[1] + 1;
            }

            return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(MedicineRecallItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'approvable');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isResolved(): bool
    {
        return $this->status === 'resolved';
    }
}
