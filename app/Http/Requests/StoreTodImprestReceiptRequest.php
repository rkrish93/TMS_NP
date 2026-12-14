<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTodImprestReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user && ($user->isRestrictedToInstitution() || !$user->isCentralTreasury())) {
            return false;
        }
        return true;
    }

    public function rules(): array
    {
        return [
            'received_amount' => ['required', 'numeric', 'min:1'],
            'received_at'     => ['required', 'date'],
            'reference_no'    => ['nullable', 'string', 'max:100', 'unique:imprest_receipts,reference_no'],
            'receipt_method'  => ['required', 'string', 'max:100'],
            'bank_name'       => ['required', 'string', 'max:191'],
            'account_number'  => ['required', 'string', 'max:100'],
            'remarks'         => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'received_amount.required' => 'Received amount is required.',
            'received_amount.min'      => 'Received amount must be at least LKR 1.00.',
            'received_at.required'     => 'Receipt date from TOD is required.',
            'receipt_method.required'  => 'Payment / transfer method is required.',
            'bank_name.required'       => 'Treasury settlement bank name is required.',
            'account_number.required'  => 'Settlement account number is required.',
        ];
    }
}
