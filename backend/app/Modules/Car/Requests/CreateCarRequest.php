<?php

namespace App\Modules\Car\Requests;

use App\Modules\Car\Models\Car;
use App\Modules\Car\Models\CarColor;
use App\Modules\Car\Models\CarSize;
use App\Modules\Car\Models\EngineType;
use App\Modules\Manufacturer\Models\Manufacturer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateCarRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            /** @see Manufacturer::$id */
            'manufacturer_id' => ['required', 'integer', Rule::exists('manufacturers', 'id')],
            'name' => [
                'required', 'string', 'max:100',
                /**
                 * @see Car::$name
                 * @see Car::$manufacturer_id
                 * @see Car::$color
                 * @see Car::$engine_type
                 */
                Rule::unique('cars', 'name')
                    ->where('manufacturer_id', $this->input('manufacturer_id'))
                    ->where('color', $this->input('color'))
                    ->where('engine_type', $this->input('engine_type')),
            ],
            'size' => ['required', Rule::enum(CarSize::class)],
            'color' => ['required', Rule::enum(CarColor::class)],
            'engine_type' => ['required', Rule::enum(EngineType::class)],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'This manufacturer already has a car with this name, colour and engine type.'];
    }
}
