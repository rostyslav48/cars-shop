<?php

namespace App\Modules\Dealer\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LinkDealerManufacturerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'manufacturer_id' => [
                'required', 'integer', Rule::exists('manufacturers', 'id'),
                Rule::unique('dealer_manufacturer', 'manufacturer_id')->where('dealer_id', $this->route('dealer')->getKey()),
            ],
        ];
    }

    public function messages(): array
    {
        return ['manufacturer_id.unique' => 'This manufacturer is already linked to the dealer.'];
    }
}
