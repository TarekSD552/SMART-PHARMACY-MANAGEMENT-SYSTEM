<?php

namespace App\Http\Requests\MasterData;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenericNameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isSuperAdmin() || $this->user()->hasPermission('medicines.edit') || $this->user()->hasPermission('medicines.create'));
    }

    public function rules(): array
    {
        $genericId = $this->route('generic') ? ($this->route('generic')->id ?? $this->route('generic')) : null;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('generic_names', 'name')->ignore($genericId),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'side_effects' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The generic chemical/formulation name is required.',
            'name.unique' => 'This generic name is already registered.',
        ];
    }
}
