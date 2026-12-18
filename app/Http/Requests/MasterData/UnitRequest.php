<?php

namespace App\Http\Requests\MasterData;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isSuperAdmin() || $this->user()->hasPermission('medicines.edit') || $this->user()->hasPermission('medicines.create'));
    }

    public function rules(): array
    {
        $id = $this->route('unit') ? ($this->route('unit')->id ?? $this->route('unit')) : null;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('units', 'name')->ignore($id),
            ],
            'symbol' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The unit name is required (e.g. Box, Strip, Tablet).',
            'name.unique' => 'This unit already exists.',
        ];
    }
}
