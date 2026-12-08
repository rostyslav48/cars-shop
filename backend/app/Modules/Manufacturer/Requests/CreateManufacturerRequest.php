<?php

namespace App\Modules\Manufacturer\Requests;

use App\Modules\Manufacturer\Models\Manufacturer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateManufacturerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            /** @see Manufacturer::$name */
            'name' => ['required', 'string', 'max:100', Rule::unique('manufacturers', 'name')],
        ];
    }
}
