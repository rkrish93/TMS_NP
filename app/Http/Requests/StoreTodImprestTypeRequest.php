<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTodImprestTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'code'        => ['required', 'string', 'max:50', 'unique:tod_imprest_types,code'],
            'parent_id'   => ['nullable', 'exists:tod_imprest_types,id'],
            'category'    => ['required', 'string', 'in:recurrent,capital,line_ministry_capital,other'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active'   => ['nullable', 'boolean'],
            'sort_order'  => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'     => 'Imprest type name is required.',
            'code.required'     => 'Type code is required.',
            'code.unique'       => 'This type code is already in use.',
            'category.required' => 'Please select an imprest category.',
            'parent_id.exists'  => 'The selected parent type does not exist.',
        ];
    }
}
