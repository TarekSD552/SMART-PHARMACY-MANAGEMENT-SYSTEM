<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashRegister extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'register_code',
        'location',
        'is_active',
        'assigned_user_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function assignedUser(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(CashShift::class);
    }

    public function activeShift(): ?CashShift
    {
        return $this->shifts()->where('status', 'open')->latest('opening_time')->first();
    }
}
