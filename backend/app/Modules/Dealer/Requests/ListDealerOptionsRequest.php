<?php

namespace App\Modules\Dealer\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListDealerOptionsRequest extends FormRequest
{
    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:100']];
    }
}
