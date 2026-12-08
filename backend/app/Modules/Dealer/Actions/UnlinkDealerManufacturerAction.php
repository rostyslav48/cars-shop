<?php

namespace App\Modules\Dealer\Actions;

use App\Http\Action;
use App\Modules\Car\Models\Car;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Manufacturer\Models\Manufacturer;
use App\Modules\Stock\Exceptions\StockBlockedException;
use App\Modules\Stock\Models\Stock;
use Illuminate\Support\Facades\DB;

class UnlinkDealerManufacturerAction extends Action
{
    public function __invoke(Dealer $dealer, Manufacturer $manufacturer): void
    {
        DB::transaction(function () use ($dealer, $manufacturer) {
            if (! $dealer->manufacturers()->whereKey($manufacturer->id)->exists()) {
                abort(404, 'This manufacturer is not linked to the dealer.');
            }

            // Every stock row of this manufacturer's cars at the dealer blocks the unlink, count 0 included.
            $blocking = Stock::query()
                /** @see Stock::$dealer_id */
                ->where('dealer_id', $dealer->id)
                /** @see Car::$manufacturer_id */
                ->whereHas('car', fn ($query) => $query->where('manufacturer_id', $manufacturer->id))
                ->with(['car', 'dealer'])
                ->get();

            if ($blocking->isNotEmpty()) {
                throw new StockBlockedException('This dealer has cars of this manufacturer in stock. Remove the stock first.', $blocking);
            }

            $dealer->manufacturers()->detach($manufacturer->id);
        });
    }
}
