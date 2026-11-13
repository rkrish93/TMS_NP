<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AllocationRevisionUpdateRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $revisionId = $this->route('allocation_revision');
        return [
            'budget_allocation_id' => 'required|exists:budget_allocations,id',
            'revised_amount'       => 'required|numeric|min:0',
            'reference_no'         => 'required|string|unique:allocation_revisions,reference_no,' . $revisionId,
            'revised_at'           => 'required|date',
            'description'          => 'nullable|string',
            'remarks'              => 'nullable|string',
        ];
    }
}
?>
