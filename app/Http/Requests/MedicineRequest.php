<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isSuperAdmin() || $this->user()->hasPermission('medicines.create') || $this->user()->hasPermission('medicines.edit'));
    }

    public function rules(): array
    {
        $medicineId = $this->route('medicine') ? ($this->route('medicine')->id ?? $this->route('medicine')) : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:medicine_categories,id'],
            'generic_id' => ['nullable', 'exists:generic_names,id'],
            'manufacturer_id' => ['nullable', 'exists:manufacturers,id'],
            'dosage_form_id' => ['nullable', 'exists:dosage_forms,id'],
            'base_unit_id' => ['required', 'exists:units,id'],
            'sku' => [
                'required',
                'string',
                'max:255',
                Rule::unique('medicines', 'sku')->ignore($medicineId),
            ],
            'barcode' => ['nullable', 'string', 'max:255'],
            'internal_code' => ['nullable', 'string', 'max:255'],
            'strength' => ['nullable', 'string', 'max:255'],
            'shelf_location' => ['nullable', 'string', 'max:255'],
            'reorder_level' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'max_stock' => ['nullable', 'numeric', 'gte:min_stock'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'mrp' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_prescription_required' => ['nullable', 'boolean'],
            'is_taxable' => ['nullable', 'boolean'],
            'is_narcotic' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['active', 'inactive', 'discontinued'])],
            'notes' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The medicine brand or commercial name is required.',
            'category_id.required' => 'Please select a valid therapeutic category.',
            'base_unit_id.required' => 'Base dispensable unit is required (e.g. Tablet, Piece).',
            'sku.required' => 'Unique medicine SKU is required.',
            'sku.unique' => 'This SKU is already assigned to another medicine.',
            'max_stock.gte' => 'Maximum stock must be greater than or equal to minimum stock.',
        ];
    }
}
