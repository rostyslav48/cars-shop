<?php

namespace App\Modules\Stock\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStockRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'count' => ['required_without:price_cents', 'integer', 'min:0', 'max:4294967295'],
            'price_cents' => ['required_without:count', 'integer', 'min:0', 'max:4294967295'],
        ];
    }

    public function messages(): array
    {
        return [
            'count.required_without' => 'Provide count or price_cents.',
            'price_cents.required_without' => 'Provide count or price_cents.',
        ];
    }
}
