<?php

namespace App\Modules\Car\Requests;

use App\Modules\Car\Models\CarColor;
use App\Modules\Car\Models\CarSize;
use App\Modules\Car\Models\EngineType;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Manufacturer\Models\Manufacturer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListCarsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            /** @see Manufacturer::$id */
            'manufacturer_id' => ['nullable', 'integer', Rule::exists('manufacturers', 'id')],
            /** @see Dealer::$id */
            'dealer_id' => ['nullable', 'integer', Rule::exists('dealers', 'id')],
            'size' => ['nullable', Rule::enum(CarSize::class)],
            'color' => ['nullable', Rule::enum(CarColor::class)],
            'engine_type' => ['nullable', Rule::enum(EngineType::class)],
            'in_stock' => ['nullable', 'boolean'],
            'price_min_cents' => ['nullable', 'integer', 'min:0'],
            'price_max_cents' => ['nullable', 'integer', 'min:0', Rule::when($this->filled('price_min_cents'), 'gte:price_min_cents')],
            'sort' => ['nullable', 'string', 'in:name,-name,price,-price,created_at,-created_at'],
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
