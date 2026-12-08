<?php

namespace App\Modules\Car\Requests;

use App\Modules\Car\Models\Car;
use App\Modules\Car\Models\CarColor;
use App\Modules\Car\Models\CarSize;
use App\Modules\Car\Models\EngineType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCarRequest extends FormRequest
{
    /** `manufacturer_id` is not a rule, so it never reaches `validated()` (D5). */
    public function rules(): array
    {
        /** @var Car $car */
        $car = $this->route('car');

        return [
            'name' => [
                'required', 'string', 'max:100',
                /**
                 * @see Car::$name
                 * @see Car::$manufacturer_id
                 * @see Car::$color
                 * @see Car::$engine_type
                 */
                Rule::unique('cars', 'name')
                    ->where('manufacturer_id', $car->manufacturer_id)
                    ->where('color', $this->input('color'))
                    ->where('engine_type', $this->input('engine_type'))
                    ->ignore($car->id),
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
