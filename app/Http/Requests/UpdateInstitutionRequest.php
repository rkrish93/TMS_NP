<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInstitutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $institutionId = $this->route('institution') ? $this->route('institution')->id : null;

        return [
            'name'              => ['required', 'string', 'max:255'],
            'finance_code'      => [
                'required',
                'string',
                'max:50',
                Rule::unique('institutions', 'finance_code')->ignore($institutionId),
                Rule::unique('institutions', 'code')->ignore($institutionId),
            ],
            'address'           => ['required', 'string', 'max:500'],
            'email'             => ['required', 'email', 'max:191'],
            'phone_number'      => ['required', 'string', 'max:50'],
            'bank_name'         => ['required', 'string', 'max:191'],
            'bank_account_name' => ['required', 'string', 'max:191'],
            'account_number'    => ['required', 'string', 'max:100'],
            'is_active'         => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'              => 'Institution Name is required.',
            'finance_code.required'      => 'Finance / Treasury Code is required.',
            'finance_code.unique'        => 'This Finance Code is already registered with another institution.',
            'address.required'           => 'Official Physical/Postal Address is required.',
            'email.required'             => 'Official Email Address is required.',
            'email.email'                => 'Please provide a valid email address.',
            'phone_number.required'      => 'Phone Number is required.',
            'bank_name.required'         => 'Bank Name is required.',
            'bank_account_name.required' => 'Bank Account Name is required.',
            'account_number.required'    => 'Bank Account Number is required.',
        ];
    }
}
