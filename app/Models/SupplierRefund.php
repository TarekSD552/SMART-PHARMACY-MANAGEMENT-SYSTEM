<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierRefund extends Model
{
    use HasFactory;

    protected $fillable = [
        'refund_number',
        'purchase_return_id',
        'supplier_id',
        'payment_method_id',
        'account_id',
        'amount',
        'refund_date',
        'processed_by',
        'reference_number',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'refund_date' => 'datetime',
    ];

    public static function generateRefundNumber(): string
    {
        $prefix = 'SRF-' . date('Ymd') . '-';
        $latest = static::where('refund_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->lockForUpdate()
            ->first();

        $nextSeq = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest->refund_number, $matches)) {
            $nextSeq = (int)$matches[1] + 1;
        }

        return $prefix . str_pad((string)$nextSeq, 5, '0', STR_PAD_LEFT);
    }

    public function purchaseReturn(): BelongsTo
    {
        return $this->belongsTo(PurchaseReturn::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
