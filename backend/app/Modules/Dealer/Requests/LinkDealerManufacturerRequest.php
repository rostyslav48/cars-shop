<?php

namespace App\Modules\Dealer\Requests;

use App\Modules\Dealer\Models\Dealer;
use App\Modules\Manufacturer\Models\Manufacturer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LinkDealerManufacturerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'manufacturer_id' => [
                /** @see Manufacturer::$id */
                'required', 'integer', Rule::exists('manufacturers', 'id'),
                /** @see Dealer::manufacturers() */
                Rule::unique('dealer_manufacturer', 'manufacturer_id')->where('dealer_id', $this->route('dealer')->getKey()),
            ],
        ];
    }

    public function messages(): array
    {
        return ['manufacturer_id.unique' => 'This manufacturer is already linked to the dealer.'];
    }
}
