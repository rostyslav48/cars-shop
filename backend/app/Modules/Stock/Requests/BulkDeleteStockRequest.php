<?php

namespace App\Modules\Stock\Requests;

use App\Modules\Stock\Models\Stock;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkDeleteStockRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'list', 'min:1', 'max:500'],
            /** @see Stock::$id */
            'ids.*' => ['required', 'integer', 'distinct', Rule::exists('car_dealer', 'id')],
        ];
    }
}
