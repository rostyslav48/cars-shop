<?php

namespace App\Modules\Manufacturer\Requests;

use App\Modules\Manufacturer\Models\Manufacturer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateManufacturerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:100',
                /** @see Manufacturer::$name */
                Rule::unique('manufacturers', 'name')->ignore($this->route('manufacturer')),
            ],
        ];
    }
}
