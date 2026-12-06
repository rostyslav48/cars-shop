<?php

namespace App\Modules\Stock\Services;

use App\Models\Car;
use App\Models\Manufacturer;
use App\Models\Stock;
use App\Modules\Stock\Exceptions\StockBlockedException;
use Illuminate\Support\Collection;

class StockBlockingService
{
    /** Every stock row (count 0 included) of the manufacturer's cars, with `car` and `dealer`. */
    public function forManufacturer(Manufacturer $manufacturer): Collection
    {
        return Stock::query()
            ->whereHas('car', fn ($query) => $query->where('manufacturer_id', $manufacturer->id))
            ->with(['car', 'dealer'])
            ->orderBy('id')
            ->get();
    }

    public function ensureManufacturerNotInStock(Manufacturer $manufacturer): void
    {
        $rows = $this->forManufacturer($manufacturer);

        if ($rows->isNotEmpty()) {
            throw new StockBlockedException('This manufacturer has cars in stock. Remove the stock first.', $rows);
        }
    }

    /** Every stock row (count 0 included) of the car, with `car` and `dealer`. */
    public function forCar(Car $car): Collection
    {
        return Stock::query()->where('car_id', $car->id)->with(['car', 'dealer'])->orderBy('id')->get();
    }

    public function ensureCarNotInStock(Car $car): void
    {
        $rows = $this->forCar($car);

        if ($rows->isNotEmpty()) {
            throw new StockBlockedException('This car is in stock at dealers. Remove the stock first.', $rows);
        }
    }
}
