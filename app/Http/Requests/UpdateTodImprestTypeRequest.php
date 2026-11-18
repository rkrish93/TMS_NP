<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTodImprestTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $typeId = $this->route('tod_imprest_type') ? $this->route('tod_imprest_type')->id : null;

        return [
            'name'        => ['required', 'string', 'max:255'],
            'code'        => ['required', 'string', 'max:50', Rule::unique('tod_imprest_types', 'code')->ignore($typeId)],
            'parent_id'   => ['nullable', 'exists:tod_imprest_types,id'],
            'category'    => ['required', 'string', 'in:recurrent,capital,line_ministry_capital,other'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active'   => ['nullable', 'boolean'],
            'sort_order'  => ['nullable', 'integer', 'min:0'],
        ];
    }
}
