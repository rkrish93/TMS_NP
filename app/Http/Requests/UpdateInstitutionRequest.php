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
            'vote_code'         => ['nullable', 'string', 'max:20'],
            'finance_code'      => ['nullable', 'string', 'max:50'],
            'institution_type'  => ['nullable', 'in:secretariat,commission,ministry,department,office,council'],
            'parent_id'         => ['nullable', 'integer', 'exists:institutions,id'],
            'head_title'        => ['nullable', 'string', 'max:100'],
            'head_name'         => ['nullable', 'string', 'max:191'],
            'address'           => ['nullable', 'string', 'max:500'],
            'email'             => ['nullable', 'email', 'max:191'],
            'phone_number'      => ['nullable', 'string', 'max:50'],
            'bank_name'         => ['nullable', 'string', 'max:191'],
            'bank_account_name' => ['nullable', 'string', 'max:191'],
            'account_number'    => ['nullable', 'string', 'max:100'],
            'is_active'         => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'        => 'Institution Name is required.',
            'email.email'          => 'Please provide a valid email address.',
            'parent_id.exists'     => 'The selected parent institution does not exist.',
            'institution_type.in'  => 'Invalid institution type selected.',
        ];
    }
}
