<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSupplementaryAllocationRequest extends FormRequest
{
    public function authorize()
    {
        return true; // permission handled by controller middleware
    }

    public function rules()
    {
        $allocId = $this->route('supplementary_allocation');
        return [
            'financial_year_id' => 'required|exists:financial_years,id',
            'vote_id'           => 'required|exists:votes,id',
            'financial_head_id' => 'required|exists:financial_heads,id',
            'source'            => 'required|in:treasury,ministry',
            'ministry_id'       => 'nullable|exists:ministries,id',
            'amount'            => 'required|numeric|min:0',
            'reference_no'      => 'required|string|unique:supplementary_allocations,reference_no,' . $allocId,
            'received_at'       => 'required|date',
            'description'       => 'nullable|string',
            'remarks'           => 'nullable|string',
            'status'            => 'required|in:draft,submitted,under_review,approved,rejected,cancelled',
            'document_path'     => 'sometimes|file|max:5120', // 5 MB max
        ];
    }
}
?>
