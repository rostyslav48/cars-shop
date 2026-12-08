<?php

namespace App\Modules\Car\Actions;

use App\Http\Action;
use App\Modules\Car\Models\Car;
use App\Modules\Stock\Exceptions\StockBlockedException;
use App\Modules\Stock\Models\Stock;
use Illuminate\Support\Facades\DB;

class DeleteCarAction extends Action
{
    public function __invoke(Car $car): void
    {
        DB::transaction(function () use ($car) {
            // Same race as the manufacturer delete (B2): a concurrent stock insert waits on this lock.
            Car::query()->whereKey($car->id)->lockForUpdate()->first();

            // Every stock row of the car blocks the delete, count 0 included.
            /** @see Stock::$car_id */
            $blocking = Stock::query()->where('car_id', $car->id)->with(['car', 'dealer'])->lockForUpdate()->get();

            if ($blocking->isNotEmpty()) {
                throw new StockBlockedException('This car is in stock at dealers. Remove the stock first.', $blocking);
            }

            $car->delete();
        });
    }
}
