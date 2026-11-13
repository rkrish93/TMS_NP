<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AllocationRevisionStoreRequest extends FormRequest
{
    public function authorize()
    {
        return true; // handled by controller permissions
    }

    public function rules()
    {
        return [
            'budget_allocation_id' => 'required|exists:budget_allocations,id',
            'revised_amount'       => 'required|numeric|min:0',
            'reference_no'         => 'required|string|unique:allocation_revisions,reference_no',
            'revised_at'           => 'required|date',
            'description'          => 'nullable|string',
            'remarks'              => 'nullable|string',
        ];
    }
}
?>
