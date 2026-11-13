<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFinancialYearRequest extends FormRequest
{
    public function authorize()
    {
        // Authorization handled by Spatie permission middleware
        return true;
    }

    public function rules()
    {
        return [
            'year' => 'required|integer|unique:financial_years,year',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ];
    }
}
?>
