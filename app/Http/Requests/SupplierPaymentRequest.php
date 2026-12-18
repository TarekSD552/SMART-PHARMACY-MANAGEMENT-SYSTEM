<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SupplierPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_id' => ['nullable', 'exists:purchases,id'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_id.required' => 'Supplier is required for payment disbursement.',
            'payment_method_id.required' => 'Please select a valid payment method.',
            'amount.required' => 'Payment amount is required.',
            'amount.gt' => 'Payment amount must be greater than zero.',
            'payment_date.required' => 'Payment settlement date is required.',
        ];
    }
}
