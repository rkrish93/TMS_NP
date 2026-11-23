<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBudgetAllocationRequest extends FormRequest
{
    public function authorize()
    {
        return true; // permission handled by controller middleware
    }

    public function rules()
    {
        return [
            'financial_year_id'   => 'required|exists:financial_years,id',
            'vote_id'             => 'required|exists:votes,id',
            'financial_head_id'   => 'required|exists:financial_heads,id',
            'grant_type'          => 'nullable|string|max:50',
            'amount'              => 'required|numeric|min:0',
            'reference_no'        => 'required|string|unique:budget_allocations,reference_no',
            'recorded_at'         => 'required|date',
            'description'         => 'nullable|string|max:1000',
            'remarks'             => 'nullable|string|max:1000',
        ];
    }
}
?>
