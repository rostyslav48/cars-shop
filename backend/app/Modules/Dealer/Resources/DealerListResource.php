<?php

namespace App\Modules\Dealer\Resources;

use Illuminate\Http\Request;

/** A dealer in the list: `stock_count` (rows) as `cars_count`, the matching `min_price_cents` and the matching `units_in_stock` as `stock_count`. */
class DealerListResource extends DealerResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'cars_count' => (int) $this->stock_count,
            'min_price_cents' => $this->min_price_cents === null ? null : (int) $this->min_price_cents,
            'stock_count' => (int) $this->units_in_stock,
        ];
    }
}
