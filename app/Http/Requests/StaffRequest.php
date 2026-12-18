<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isSuperAdmin() || $this->user()->hasPermission('staff.create') || $this->user()->hasPermission('staff.edit'));
    }

    public function rules(): array
    {
        $staffUser = $this->route('staff');
        $userId = $staffUser ? ($staffUser->id ?? $staffUser) : null;
        $profileId = $staffUser && is_object($staffUser) && $staffUser->staffProfile ? $staffUser->staffProfile->id : null;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'role_id' => ['required', 'exists:roles,id'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            
            // Staff Profile attributes
            'employee_code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('staff_profiles', 'employee_code')->ignore($profileId),
            ],
            'department_id' => ['nullable', 'exists:departments,id'],
            'designation_id' => ['nullable', 'exists:designations,id'],
            'joining_date' => ['nullable', 'date'],
            'emergency_contact' => ['nullable', 'string', 'max:50'],
            'national_id' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'salary' => ['nullable', 'numeric', 'min:0'],
        ];

        if ($this->isMethod('post')) {
            $rules['password'] = ['required', 'string', Password::min(8)];
        } else {
            $rules['password'] = ['nullable', 'string', Password::min(8)];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Staff full legal name is required.',
            'email.required' => 'Official email address is required.',
            'email.unique' => 'This email address is already associated with an existing account.',
            'employee_code.required' => 'Employee ID / Staff Code is required.',
            'employee_code.unique' => 'This employee code is already taken.',
            'role_id.required' => 'Please select a system access role.',
        ];
    }
}
