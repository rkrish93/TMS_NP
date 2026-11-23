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

    protected function prepareForValidation(): void
    {
        $headNo = $this->input('head_no') ?? $this->input('vote_code') ?? $this->input('finance_code');
        if ($headNo) {
            $this->merge([
                'head_no'   => $headNo,
                'vote_code' => $headNo,
            ]);
        }
        if (!$this->filled('hod_designation') && $this->filled('head_title')) {
            $this->merge(['hod_designation' => $this->input('head_title')]);
        }
    }

    public function rules(): array
    {
        $institutionId = $this->route('institution') ? $this->route('institution')->id : null;

        return [
            'name'              => ['required', 'string', 'max:255'],
            'head_no'           => ['nullable', 'string', 'max:50', Rule::unique('institutions', 'head_no')->ignore($institutionId)],
            'institution_type'  => ['nullable', 'in:provincial_ministry,provincial_department,cs_cluster,governor_cluster,ministry,department'],
            'parent_id'         => ['nullable', 'integer', 'exists:institutions,id'],
            'hod_designation'   => ['nullable', 'string', 'max:100'],
            'address'           => ['nullable', 'string', 'max:500'],
            'email'             => ['nullable', 'email', 'max:191'],
            'phone_number'      => ['nullable', 'string', 'max:50'],
            'bank_name'         => ['nullable', 'string', 'in:Bank of Ceylon,People\'s Bank'],
            'branch_name'       => ['nullable', 'string', 'max:100'],
            'bank_account_name' => ['nullable', 'string', 'max:191'],
            'account_number'    => ['nullable', 'string', 'max:100'],
            'is_active'         => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'        => 'Institution Name is required.',
            'head_no.unique'       => 'This Financial Head No is already assigned to another institution.',
            'email.email'          => 'Please provide a valid email address.',
            'parent_id.exists'     => 'The selected parent institution does not exist.',
            'institution_type.in'  => 'Invalid institution type selected.',
        ];
    }
}
