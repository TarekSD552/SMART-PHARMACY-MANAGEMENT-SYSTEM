<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicineBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isSuperAdmin() || $this->user()->hasPermission('inventory.create') || $this->user()->hasPermission('medicines.edit'));
    }

    public function rules(): array
    {
        $medicineId = $this->input('medicine_id');

        return [
            'medicine_id' => ['required', 'exists:medicines,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'batch_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('medicine_batches', 'batch_number')->where('medicine_id', $medicineId),
            ],
            'manufacturing_date' => ['nullable', 'date', 'before_or_equal:expiry_date'],
            'expiry_date' => ['required', 'date'],
            'purchase_cost' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'mrp' => ['nullable', 'numeric', 'min:0'],
            'quantity' => ['required', 'numeric', 'min:0'], // Opening / Initial quantity
            'is_blocked' => ['nullable', 'boolean'],
            'is_recalled' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'batch_number.required' => 'Batch / Lot number is required.',
            'batch_number.unique' => 'This batch number already exists for this medicine.',
            'expiry_date.required' => 'Expiration date is required for medical safety compliance.',
            'manufacturing_date.before_or_equal' => 'Manufacturing date cannot be after the expiration date.',
            'purchase_cost.min' => 'Purchase cost cannot be negative.',
            'selling_price.min' => 'Selling price cannot be negative.',
            'quantity.min' => 'Batch quantity cannot be negative.',
        ];
    }
}
