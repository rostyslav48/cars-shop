<?php

namespace Database\Factories;

use App\Modules\Car\Models\Car;
use App\Modules\Car\Models\CarColor;
use App\Modules\Car\Models\CarSize;
use App\Modules\Car\Models\EngineType;
use App\Modules\Manufacturer\Models\Manufacturer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Car> */
class CarFactory extends Factory
{
    protected $model = Car::class;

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
