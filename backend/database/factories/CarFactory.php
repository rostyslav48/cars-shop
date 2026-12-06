<?php

namespace Database\Factories;

use App\Enums\CarColor;
use App\Enums\CarSize;
use App\Enums\EngineType;
use App\Models\Car;
use App\Models\Manufacturer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Car> */
class CarFactory extends Factory
{
    public function definition(): array
    {
        return [
            'manufacturer_id' => Manufacturer::factory(),
            'name' => fake()->unique()->bothify('Model ??-###'),
            'size' => fake()->randomElement(CarSize::cases()),
            'color' => fake()->randomElement(CarColor::cases()),
            'engine_type' => fake()->randomElement(EngineType::cases()),
        ];
    }
}
