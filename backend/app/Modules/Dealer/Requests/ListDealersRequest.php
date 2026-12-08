<?php

namespace App\Modules\Dealer\Requests;

use App\Modules\Car\Models\Car;
use App\Modules\Car\Models\CarColor;
use App\Modules\Car\Models\CarSize;
use App\Modules\Car\Models\EngineType;
use App\Modules\Manufacturer\Models\Manufacturer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListDealersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            /** @see Manufacturer::$id */
            'manufacturer_id' => ['nullable', 'integer', Rule::exists('manufacturers', 'id')],
            'cars_min' => ['nullable', 'integer', 'min:0'],
            'cars_max' => ['nullable', 'integer', 'min:0', Rule::when($this->filled('cars_min'), 'gte:cars_min')],
            /** @see Car::$id */
            'car_id' => ['nullable', 'integer', Rule::exists('cars', 'id')],
            'car_size' => ['nullable', Rule::enum(CarSize::class)],
            'car_color' => ['nullable', Rule::enum(CarColor::class)],
            'car_engine_type' => ['nullable', Rule::enum(EngineType::class)],
            'in_stock' => ['nullable', 'boolean'],
            'price_min_cents' => ['nullable', 'integer', 'min:0'],
            'price_max_cents' => ['nullable', 'integer', 'min:0', Rule::when($this->filled('price_min_cents'), 'gte:price_min_cents')],
            'sort' => ['nullable', 'string', 'in:name,-name,price,-price,city,-city,country,-country,cars_count,-cars_count,employees_count,-employees_count,stock_count,-stock_count'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** Validated filters with `in_stock` cast to a real boolean. */
    public function filters(): array
    {
        $filters = $this->validated();

        if (array_key_exists('in_stock', $filters)) {
            $filters['in_stock'] = $this->boolean('in_stock');
        }

        return $filters;
    }
}
