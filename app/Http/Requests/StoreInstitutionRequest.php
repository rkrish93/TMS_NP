<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInstitutionRequest extends FormRequest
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
        return [
            'name'              => ['required', 'string', 'max:255'],
            'head_no'           => ['required', 'string', 'max:50', 'unique:institutions,head_no'],
            'vote_code'         => ['nullable', 'string', 'max:50'],
            'institution_type'  => ['nullable', 'in:provincial_ministry,provincial_department,cs_cluster,governor_cluster,ministry,department'],
            'parent_id'         => ['nullable', 'integer', 'exists:institutions,id'],
            'hod_designation'   => ['nullable', 'string', 'max:100'],
            'address'           => ['required', 'string', 'max:500'],
            'email'             => ['required', 'email', 'max:191'],
            'phone_number'      => ['required', 'string', 'max:50'],
            'bank_name'         => ['required', 'string', 'in:Bank of Ceylon,People\'s Bank'],
            'branch_name'       => ['nullable', 'string', 'max:100'],
            'bank_account_name' => ['required', 'string', 'max:191'],
            'account_number'    => ['required', 'string', 'max:100'],
            'is_active'         => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'              => 'Institution Name is required.',
            'head_no.required'           => 'Financial Head No is required.',
            'head_no.unique'             => 'This Financial Head No is already registered with another institution.',
            'address.required'           => 'Official Postal Address is required.',
            'email.required'             => 'Official Email Address is required.',
            'email.email'                => 'Please provide a valid email address.',
            'phone_number.required'      => 'Phone Number is required.',
            'bank_name.required'         => 'Bank Name is required.',
            'bank_name.in'               => "Bank Name must be either Bank of Ceylon or People's Bank.",
            'bank_account_name.required' => 'Account Holder Name is required.',
            'account_number.required'    => 'Account Number is required.',
            'parent_id.exists'           => 'The selected parent institution does not exist.',
            'institution_type.in'        => 'Invalid institution type selected.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->has('head_no')) {
                $msg = $validator->errors()->first('head_no');
                $validator->errors()->add('vote_code', $msg);
                $validator->errors()->add('finance_code', $msg);
            }
        });
    }
}
