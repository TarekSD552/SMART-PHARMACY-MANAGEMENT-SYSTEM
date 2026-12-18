<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'purchase_number' => ['nullable', 'string', 'max:50'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'action' => ['nullable', 'string', 'in:draft,receive'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'exists:medicines,id'],
            'items.*.unit_id' => ['required', 'exists:units,id'],
            'items.*.batch_number' => ['required', 'string', 'max:100'],
            'items.*.manufacturing_date' => ['nullable', 'date'],
            'items.*.expiry_date' => ['required', 'date'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.free_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.selling_price' => ['required', 'numeric', 'min:0'],
            'items.*.mrp' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],

            'pay_now' => ['nullable', 'boolean'],
            'payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method_id' => ['nullable', 'required_if:pay_now,true', 'exists:payment_methods,id'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'payment_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'At least one medicine item is required for purchase entry.',
            'items.min' => 'At least one medicine item must be added.',
            'items.*.medicine_id.required' => 'Please select a valid medicine for each row.',
            'items.*.batch_number.required' => 'Batch number is required for medicine batch traceability.',
            'items.*.expiry_date.required' => 'Expiry date is required for regulatory compliance.',
            'items.*.quantity.gt' => 'Item quantity must be greater than zero.',
            'items.*.unit_cost.min' => 'Purchase unit cost cannot be negative.',
            'items.*.selling_price.min' => 'Selling price cannot be negative.',
        ];
    }
}
