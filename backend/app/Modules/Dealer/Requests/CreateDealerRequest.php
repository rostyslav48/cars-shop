<?php

namespace App\Modules\Dealer\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateDealerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'employees_count' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
