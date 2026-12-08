<?php

namespace App\Modules\Stock\Requests;

use App\Modules\Car\Models\Car;
use App\Modules\Manufacturer\Models\Manufacturer;
use App\Modules\Stock\Models\Stock;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateStockRequest extends FormRequest
{
    public function rules(): array
    {
        $dealerId = $this->route('dealer')->getKey();

        return [
            'car_id' => [
                /** @see Car::$id */
                'bail', 'required', 'integer', Rule::exists('cars', 'id'),
                /**
                 * @see Stock::$car_id
                 * @see Stock::$dealer_id
                 */
                Rule::unique('car_dealer', 'car_id')->where('dealer_id', $dealerId),
                // D5: the car's manufacturer must be linked to the dealer.
                function (string $attribute, mixed $value, \Closure $fail) use ($dealerId): void {
                    $linked = Car::query()->whereKey($value)
                        /** @see Manufacturer::dealers() */
                        ->whereHas('manufacturer.dealers', fn ($dealers) => $dealers->whereKey($dealerId))
                        ->exists();

                    if (! $linked) {
                        $fail('This car\'s manufacturer is not linked to the dealer.');
                    }
                },
            ],
            'count' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ];
    }

    public function messages(): array
    {
        return ['car_id.unique' => 'This dealer already has this car in stock.'];
    }
}
