<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AllocationDistributionStoreRequest extends FormRequest
{
    public function authorize()
    {
        return true; // permission handled by controller middleware
    }

    public function rules()
    {
        return [
            'financial_year_id'    => 'required|exists:financial_years,id',
            'source_allocation_id' => 'required|exists:budget_allocations,id|or_exists:supplementary_allocations,id',
            'institution_id'       => 'required|exists:institutions,id',
            'vote_id'              => 'required|exists:votes,id',
            'financial_head_id'    => 'required|exists:financial_heads,id',
            'amount'               => 'required|numeric|min:0.01',
            'reference_no'         => 'required|string|unique:allocation_distributions,reference_no',
            'distributed_at'       => 'required|date',
            'description'          => 'nullable|string',
            'remarks'              => 'nullable|string',
            'status'               => 'required|in:draft,submitted,under_review,approved,rejected,cancelled',
        ];
    }
}
?>
