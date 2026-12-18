<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SalesReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('sales-return.create')
            || $this->user()->can('sales.return')
            || $this->user()->hasRole('super_admin');
    }

    public function rules(): array
    {
        return [
            'reason' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.sale_item_id' => 'required|exists:sale_items,id',
            'items.*.return_quantity' => 'required|numeric|min:0.01',
            'items.*.disposition' => 'nullable|string|in:restock,damaged,expired,quarantine,waste',
            'items.*.reason' => 'nullable|string|max:255',
            'payment_method_id' => 'nullable|exists:payment_methods,id',
            'account_id' => 'nullable|exists:accounts,id',
            'reference_number' => 'nullable|string|max:100',
            'refund_notes' => 'nullable|string|max:500',
        ];
    }
}
