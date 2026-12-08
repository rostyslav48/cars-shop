<?php

namespace Database\Factories;

use App\Modules\Dealer\Models\Dealer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Dealer> */
class DealerFactory extends Factory
{
    protected $model = Dealer::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company().' Motors',
            'city' => fake()->city(),
            'country' => 'United States',
            'employees_count' => fake()->numberBetween(5, 120),
        ];
    }
}
