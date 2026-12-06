<?php

namespace App\Modules\Dealer\Resources;

use Illuminate\Http\Request;

/** A dealer in the list: `stock_count` as `cars_count` and the matching `min_price_cents`. */
class DealerListResource extends DealerResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'cars_count' => (int) $this->stock_count,
            'min_price_cents' => $this->min_price_cents === null ? null : (int) $this->min_price_cents,
        ];
    }
}
