<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreImprestRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'institution_id'    => ['required', 'exists:institutions,id'],
            'financial_year_id' => ['required', 'exists:financial_years,id'],
            'vote_id'           => ['required', 'exists:votes,id'],
            'financial_head_id' => ['required', 'exists:financial_heads,id'],
            'month'             => ['required', 'integer', 'between:1,12'],
            'requested_amount'  => ['required', 'numeric', 'min:1'],
            'description'       => ['required', 'string', 'max:1000'],
            'submitted_at'      => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'institution_id.required'    => 'Please select an institution.',
            'financial_year_id.required' => 'Please select the financial year.',
            'vote_id.required'           => 'Please select a budget vote.',
            'financial_head_id.required' => 'Please select a financial head.',
            'month.required'             => 'Please select the imprest month.',
            'requested_amount.required'  => 'Requested amount is required.',
            'requested_amount.min'       => 'Requested amount must be at least LKR 1.00.',
            'description.required'       => 'Official purpose / justification for the imprest request is required.',
        ];
    }
}
