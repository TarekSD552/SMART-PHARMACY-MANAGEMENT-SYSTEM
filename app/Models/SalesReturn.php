<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class SalesReturn extends Model
{
    use HasFactory;

    protected $fillable = [
        'return_number',
        'sale_id',
        'customer_id',
        'return_date',
        'subtotal',
        'tax_refund',
        'total_refund_amount',
        'due_adjusted',
        'refunded_amount',
        'reason',
        'status',
        'created_by',
        'approved_by',
        'notes',
    ];

    protected $casts = [
        'return_date' => 'datetime',
        'subtotal' => 'decimal:2',
        'tax_refund' => 'decimal:2',
        'total_refund_amount' => 'decimal:2',
        'due_adjusted' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
    ];

    public static function generateReturnNumber(): string
    {
        $setting = InvoiceSetting::first();
        $prefixStr = $setting?->return_prefix ?? 'SR-';
        $prefix = rtrim($prefixStr, '-') . '-' . date('Ymd') . '-';

        $latest = static::where('return_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->lockForUpdate()
            ->first();

        $nextSeq = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest->return_number, $matches)) {
            $nextSeq = (int)$matches[1] + 1;
        }

        return $prefix . str_pad((string)$nextSeq, 5, '0', STR_PAD_LEFT);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isPendingApproval(): bool
    {
        return $this->status === 'pending_approval';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesReturnItem::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function approvalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'reference');
    }
}
