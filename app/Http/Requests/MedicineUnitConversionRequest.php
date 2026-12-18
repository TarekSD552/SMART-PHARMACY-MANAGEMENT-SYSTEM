<?php

namespace App\Http\Requests;

use App\Models\Medicine;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicineUnitConversionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isSuperAdmin() || $this->user()->hasPermission('medicines.edit'));
    }

    public function rules(): array
    {
        $medicineId = $this->input('medicine_id');
        $medicine = Medicine::find($medicineId);
        $baseUnitId = $medicine?->base_unit_id;

        return [
            'medicine_id' => ['required', 'exists:medicines,id'],
            'unit_id' => [
                'required',
                'exists:units,id',
                // Cannot be the same as base unit
                function ($attribute, $value, $fail) use ($baseUnitId) {
                    if ($baseUnitId && (int)$value === (int)$baseUnitId) {
                        $fail('The packaging unit cannot be the same as the base unit.');
                    }
                },
                // Cannot duplicate existing conversion for this medicine
                Rule::unique('medicine_unit_conversions', 'unit_id')->where('medicine_id', $medicineId),
            ],
            'conversion_factor' => ['required', 'numeric', 'gt:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'unit_barcode' => ['nullable', 'string', 'max:255'],
            'is_purchase_unit' => ['nullable', 'boolean'],
            'is_sale_unit' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'unit_id.required' => 'Please select the packaging unit to convert.',
            'unit_id.unique' => 'A conversion rule for this unit already exists on this medicine.',
            'conversion_factor.required' => 'Conversion factor is required.',
            'conversion_factor.gt' => 'Conversion factor must be greater than zero.',
        ];
    }
}
