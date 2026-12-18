<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_prefix',
        'purchase_prefix',
        'return_prefix',
        'paper_size',
        'header_text',
        'footer_text',
        'show_logo',
        'show_tax_number',
        'show_barcode',
        'show_qr_code',
        'terms_conditions',
    ];

    protected $casts = [
        'show_logo' => 'boolean',
        'show_tax_number' => 'boolean',
        'show_barcode' => 'boolean',
        'show_qr_code' => 'boolean',
    ];
}
