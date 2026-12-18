<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'trigger_event',
        'threshold_days',
        'threshold_value',
        'is_active',
    ];

    protected $casts = [
        'threshold_days' => 'integer',
        'threshold_value' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
