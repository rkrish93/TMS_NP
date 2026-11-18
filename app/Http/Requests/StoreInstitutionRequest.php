<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInstitutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'              => ['required', 'string', 'max:255'],
            'vote_code'         => ['nullable', 'string', 'max:20'],
            'finance_code'      => ['required', 'string', 'max:50', 'unique:institutions,finance_code', 'unique:institutions,code'],
            'institution_type'  => ['nullable', 'in:secretariat,commission,ministry,department,office,council'],
            'parent_id'         => ['nullable', 'integer', 'exists:institutions,id'],
            'head_title'        => ['nullable', 'string', 'max:100'],
            'head_name'         => ['nullable', 'string', 'max:191'],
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
            'parent_id.exists'           => 'The selected parent institution does not exist.',
            'institution_type.in'        => 'Invalid institution type selected.',
        ];
    }
}
