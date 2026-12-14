<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTodImprestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user && ($user->isRestrictedToInstitution() || !$user->isCentralTreasury())) {
            return false;
        }
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Backwards compatibility if a single-item payload is submitted without an `items` array
        if (!$this->has('items') && ($this->filled('imprest_type_id') || $this->filled('received_amount'))) {
            $this->merge([
                'items' => [
                    [
                        'imprest_type_id'     => $this->input('imprest_type_id'),
                        'imprest_sub_type_id' => $this->input('imprest_sub_type_id'),
                        'amount'              => $this->input('received_amount'),
                    ],
                ],
            ]);
        }
    }

    public function rules(): array
    {
        $receiptParam = $this->route('tod_imprest');
        $receiptId = is_object($receiptParam) ? $receiptParam->id : $receiptParam;

        return [
            'reference_no'                 => [
                'required',
                'string',
                'max:100',
                Rule::unique('imprest_receipts', 'reference_no')->ignore($receiptId),
            ],
            'receipt_number'               => [
                'required',
                'string',
                'max:100',
                Rule::unique('imprest_receipts', 'receipt_number')->ignore($receiptId),
            ],
            'received_at'                  => ['required', 'date'],
            'financial_year_id'            => ['nullable', 'exists:financial_years,id'],
            'remarks'                      => ['nullable', 'string', 'max:1000'],
            'items'                        => ['required', 'array', 'min:1'],
            'items.*.imprest_type_id'      => ['required', 'exists:tod_imprest_types,id'],
            'items.*.imprest_sub_type_id'  => ['nullable', 'exists:tod_imprest_types,id'],
            'items.*.amount'               => ['required', 'numeric', 'min:0.01'],
            'items.*.remarks'              => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'reference_no.required'            => 'Reference number is required.',
            'reference_no.unique'              => 'This reference number has already been recorded.',
            'receipt_number.required'          => 'Receipt number is required.',
            'receipt_number.unique'            => 'This receipt number has already been recorded.',
            'received_at.required'             => 'Received date is required.',
            'items.required'                   => 'Please add at least one imprest type and amount.',
            'items.min'                        => 'Please add at least one imprest type and amount.',
            'items.*.imprest_type_id.required' => 'Please select the type of imprest for each row.',
            'items.*.amount.required'          => 'Please enter the received amount for each row.',
            'items.*.amount.min'               => 'Each imprest amount must be greater than zero.',
        ];
    }
}
