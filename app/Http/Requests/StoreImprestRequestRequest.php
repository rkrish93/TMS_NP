<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreImprestRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user || !$user->canRequestImprest()) {
            return false;
        }

        if ($this->filled('institution_id') && (int) $this->input('institution_id') !== (int) $user->institution_id) {
            return false;
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->input('items'))) {
            $items = $this->input('items');
            foreach ($items as $idx => $item) {
                if (isset($item['requested_amount']) && is_string($item['requested_amount'])) {
                    $items[$idx]['requested_amount'] = str_replace(',', '', trim($item['requested_amount']));
                }
            }
            $this->merge(['items' => $items]);
        }
    }

    public function rules(): array
    {
        // New multi-item Settings-based Imprest Request form
        if ($this->has('items') || $this->filled('request_type')) {
            return [
                'institution_id'                   => ['required', 'exists:institutions,id'],
                'financial_year_id'                => ['required', 'exists:financial_years,id'],
                'month'                            => ['required', 'integer', 'between:1,12'],
                'request_type'                     => ['required', 'in:recurrent,capital,line_ministry'],
                'items'                            => ['required', 'array', 'min:1'],
                'items.*.imprest_type_setting_id'  => ['required', 'distinct', 'exists:imprest_type_settings,id'],
                'items.*.requested_amount'         => ['required', 'numeric', 'min:0.01'],
                'items.*.remarks'                  => ['nullable', 'string', 'max:1000'],
                'description'                      => ['nullable', 'string', 'max:1000'],
                'submitted_at'                     => ['nullable', 'date'],
            ];
        }

        // Backwards-compatible legacy single-vote request
        return [
            'institution_id'    => ['required', 'exists:institutions,id'],
            'financial_year_id' => ['required', 'exists:financial_years,id'],
            'vote_id'           => ['required', 'exists:votes,id'],
            'financial_head_id' => ['required', 'exists:object_code,id'],
            'month'             => ['required', 'integer', 'between:1,12'],
            'requested_amount'  => ['required', 'numeric', 'min:1'],
            'description'       => ['required', 'string', 'max:1000'],
            'submitted_at'      => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'institution_id.required'                  => 'Please select an institution.',
            'financial_year_id.required'               => 'Please select the financial year.',
            'month.required'                           => 'Please select the imprest month.',
            'request_type.required'                    => 'Please select the Imprest Request Type (Recurrent, Capital, or Line Ministry).',
            'items.required'                           => 'Please add at least one imprest item.',
            'items.*.imprest_type_setting_id.required' => 'Please select an imprest item for each row.',
            'items.*.imprest_type_setting_id.distinct' => 'The same imprest item cannot be selected more than once.',
            'items.*.requested_amount.required'        => 'Please enter the request amount for each row.',
            'items.*.requested_amount.min'             => 'Each requested amount must be greater than zero.',
            'vote_id.required'                         => 'Please select a budget vote.',
            'financial_head_id.required'               => 'Please select a financial head.',
            'requested_amount.required'                => 'Requested amount is required.',
            'description.required'                     => 'Official purpose / justification for the imprest request is required.',
        ];
    }
}
