<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\DB;

class StockCount extends Model
{
    use HasFactory;

    protected $fillable = [
        'count_number',
        'count_date',
        'scope',
        'scope_id',
        'counted_by',
        'approved_by',
        'applied_by',
        'applied_at',
        'status',
        'total_gain_amount',
        'total_loss_amount',
        'net_difference_amount',
        'notes',
    ];

    protected $casts = [
        'count_date' => 'date',
        'applied_at' => 'datetime',
        'total_gain_amount' => 'decimal:2',
        'total_loss_amount' => 'decimal:2',
        'net_difference_amount' => 'decimal:2',
    ];

    public static function generateCountNumber(): string
    {
        return DB::transaction(function () {
            $prefix = 'SC-' . date('Ymd') . '-';
            $last = self::where('count_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderBy('id', 'desc')
                ->first();

            $seq = 1;
            if ($last && preg_match('/-(\d+)$/', $last->count_number, $matches)) {
                $seq = (int) $matches[1] + 1;
            }

            return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockCountItem::class);
    }

    public function countedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function appliedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applied_by');
    }

    public function approvalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'approvable');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isInProgress(): bool
    {
        return in_array($this->status, ['in_progress', 'counting']);
    }

    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function canBeApplied(): bool
    {
        return in_array($this->status, ['draft', 'in_progress', 'submitted', 'approved']);
    }
}
