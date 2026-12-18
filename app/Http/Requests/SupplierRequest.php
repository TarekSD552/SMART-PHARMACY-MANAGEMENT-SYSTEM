<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isSuperAdmin() || $this->user()->hasPermission('suppliers.create') || $this->user()->hasPermission('suppliers.edit'));
    }

    public function rules(): array
    {
        $supplierId = $this->route('supplier') ? ($this->route('supplier')->id ?? $this->route('supplier')) : null;

        return [
            'company_name' => ['required', 'string', 'max:255'],
            'supplier_code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('suppliers', 'supplier_code')->ignore($supplierId),
            ],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'bank_account_details' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'company_name.required' => 'Supplier company name is required.',
            'phone.required' => 'Primary contact phone number is required.',
            'supplier_code.unique' => 'This supplier code is already in use.',
        ];
    }
}
