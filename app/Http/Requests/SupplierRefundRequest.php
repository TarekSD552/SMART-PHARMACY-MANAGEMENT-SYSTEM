<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SupplierRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('purchase-return.supplier-refund')
            || $this->user()->hasRole('super_admin');
    }

    public function rules(): array
    {
        return [
            'amount' => 'required|numeric|min:0.01',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id' => 'nullable|exists:accounts,id',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ];
    }
}
