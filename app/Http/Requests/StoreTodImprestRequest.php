<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTodImprestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'financial_year_id'   => ['required', 'exists:financial_years,id'],
            'imprest_type_id'     => ['nullable', 'exists:tod_imprest_types,id'],
            'imprest_sub_type_id' => ['nullable', 'exists:tod_imprest_types,id'],
            'vote_id'             => ['required', 'exists:votes,id'],
            'financial_head_id' => ['required', 'exists:financial_heads,id'],
            'month'             => ['required', 'integer', 'between:1,12'],
            'requested_amount'  => ['required', 'numeric', 'min:1'],
            'description'       => ['required', 'string', 'max:1000'],
            'submitted_at'      => ['required', 'date'],
            'reference_no'      => ['nullable', 'string', 'max:100', 'unique:imprest_requests,reference_no'],
            'remarks'           => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'financial_year_id.required' => 'Please select the financial year.',
            'vote_id.required'           => 'Please select a budget vote.',
            'financial_head_id.required' => 'Please select a financial head.',
            'month.required'             => 'Please select the month.',
            'requested_amount.required'  => 'Requested amount is required.',
            'requested_amount.min'       => 'Requested amount must be at least LKR 1.00.',
            'description.required'       => 'Purpose & justification for requisition to TOD is required.',
            'submitted_at.required'      => 'Date of submission to TOD is required.',
        ];
    }
}
