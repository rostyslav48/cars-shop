<?php

namespace Database\Factories;

use App\Modules\Car\Models\Car;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Stock\Models\Stock;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Stock> */
class StockFactory extends Factory
{
    protected $model = Stock::class;

    public function definition(): array
    {
        return [
            'dealer_id' => Dealer::factory(),
            'car_id' => Car::factory(),
            'count' => fake()->numberBetween(0, 12),
            'price_cents' => fake()->numberBetween(1_500_000, 9_000_000),
        ];
    }
}
