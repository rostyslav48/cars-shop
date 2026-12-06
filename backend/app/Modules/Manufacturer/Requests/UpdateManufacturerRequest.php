<?php

namespace App\Modules\Manufacturer\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateManufacturerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('manufacturers', 'name')->ignore($this->route('manufacturer')),
            ],
        ];
    }
}
