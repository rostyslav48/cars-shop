<?php

namespace App\Modules\Manufacturer\Actions;

use App\Http\Action;
use App\Modules\Car\Models\Car;
use App\Modules\Manufacturer\Models\Manufacturer;
use App\Modules\Stock\Exceptions\StockBlockedException;
use App\Modules\Stock\Models\Stock;
use Illuminate\Support\Facades\DB;

class DeleteManufacturerAction extends Action
{
    public function __invoke(Manufacturer $manufacturer): void
    {
        DB::transaction(function () use ($manufacturer) {
            // B2: lock the brand and its cars first. A concurrent car or stock insert needs a shared lock on
            // them for its foreign key, so it either committed before (and is found below) or waits for the delete.
            Manufacturer::query()->whereKey($manufacturer->id)->lockForUpdate()->first();
            /** @see Car::$manufacturer_id */
            Car::query()->where('manufacturer_id', $manufacturer->id)->lockForUpdate()->get();

            // Every stock row of the manufacturer's cars blocks the delete, count 0 included.
            $blocking = Stock::query()
                /** @see Car::$manufacturer_id */
                ->whereHas('car', fn ($query) => $query->where('manufacturer_id', $manufacturer->id))
                ->with(['car', 'dealer'])
                ->lockForUpdate()
                ->get();

            if ($blocking->isNotEmpty()) {
                throw new StockBlockedException('This manufacturer has cars in stock. Remove the stock first.', $blocking);
            }

            $manufacturer->delete();
        });
    }
}
