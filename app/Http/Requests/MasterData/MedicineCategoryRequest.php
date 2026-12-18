<?php

namespace App\Http\Requests\MasterData;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicineCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isSuperAdmin() || $this->user()->hasPermission('medicines.edit') || $this->user()->hasPermission('medicines.create'));
    }

    public function rules(): array
    {
        $categoryId = $this->route('category') ? ($this->route('category')->id ?? $this->route('category')) : null;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('medicine_categories', 'name')->ignore($categoryId),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The category name is required.',
            'name.unique' => 'A medicine category with this name already exists.',
        ];
    }
}
