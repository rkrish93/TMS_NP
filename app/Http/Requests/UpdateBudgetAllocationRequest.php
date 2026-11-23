<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBudgetAllocationRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $allocationId = $this->route('budget_allocation');
        return [
            'financial_year_id'   => 'required|exists:financial_years,id',
            'vote_id'             => 'required|exists:votes,id',
            'financial_head_id'   => 'required|exists:financial_heads,id',
            'grant_type'          => 'nullable|string|max:50',
            'amount'              => 'required|numeric|min:0',
            'reference_no'        => 'required|string|unique:budget_allocations,reference_no,' . $allocationId,
            'recorded_at'         => 'required|date',
            'description'         => 'nullable|string',
            'remarks'             => 'nullable|string',
            'status'              => 'required|in:draft,submitted,under_review,approved,rejected,cancelled',
        ];
    }
}
?>
