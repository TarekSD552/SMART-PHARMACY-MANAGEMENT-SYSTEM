<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('purchase-return.create')
            || $this->user()->can('purchases.return')
            || $this->user()->hasRole('super_admin');
    }

    public function rules(): array
    {
        return [
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.purchase_item_id' => 'required|exists:purchase_items,id',
            'items.*.quantity' => 'nullable|numeric|min:0',
            'items.*.free_quantity' => 'nullable|numeric|min:0',
            'items.*.reason' => 'nullable|string|max:255',
            'refund_received' => 'nullable|boolean',
            'payment_method_id' => 'nullable|exists:payment_methods,id',
            'account_id' => 'nullable|exists:accounts,id',
            'reference_number' => 'nullable|string|max:100',
            'refund_notes' => 'nullable|string|max:500',
        ];
    }
}
