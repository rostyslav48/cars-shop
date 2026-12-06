<?php

namespace App\Modules\Stock\Services;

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
            ->get();
    }

    public function ensureManufacturerNotInStock(Manufacturer $manufacturer): void
    {
        $rows = $this->forManufacturer($manufacturer);

        if ($rows->isNotEmpty()) {
            throw new StockBlockedException('This manufacturer has cars in stock. Remove the stock first.', $rows);
        }
    }
}
