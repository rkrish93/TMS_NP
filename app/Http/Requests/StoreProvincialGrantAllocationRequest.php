<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProvincialGrantAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'financial_year_id'     => ['required', 'exists:financial_years,id'],
            'statute_reference'      => ['required', 'string', 'max:100'],
            'circular_reference'     => ['nullable', 'string', 'max:100'],
            'allocation_date'        => ['required', 'date'],
            'block_grant_amount'     => ['required', 'numeric', 'min:0'],
            'psdg_amount'            => ['required', 'numeric', 'min:0'],
            'cbg_amount'             => ['required', 'numeric', 'min:0'],
            'other_approved_amount'  => ['required', 'numeric', 'min:0'],
            'status'                 => ['required', 'in:draft,submitted,approved'],
            'remarks'                => ['nullable', 'string', 'max:1000'],
            'descriptions'           => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'financial_year_id.required'  => 'Please select the Financial Year.',
            'statute_reference.required'  => 'NPC Appropriation Statute reference number is required.',
            'allocation_date.required'     => 'Allocation date is required.',
            'block_grant_amount.required' => 'Block Grant allocation amount is required.',
            'psdg_amount.required'        => 'PSDG allocation amount is required.',
            'cbg_amount.required'         => 'CBG allocation amount is required.',
            'other_approved_amount.required' => 'Other approved grants allocation amount is required.',
        ];
    }
}
