<?php

namespace App\Http\Requests\MasterData;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DosageFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isSuperAdmin() || $this->user()->hasPermission('medicines.edit') || $this->user()->hasPermission('medicines.create'));
    }

    public function rules(): array
    {
        $id = $this->route('dosage_form') ? ($this->route('dosage_form')->id ?? $this->route('dosage_form')) : null;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('dosage_forms', 'name')->ignore($id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The dosage form name is required (e.g. Tablet, Syrup).',
            'name.unique' => 'This dosage form already exists.',
        ];
    }
}
