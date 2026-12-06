<?php

namespace App\Modules\Dealer\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListDealerLocationsRequest extends FormRequest
{
    public function rules(): array
    {
        return ['country' => ['nullable', 'string', 'max:100']];
    }
}
