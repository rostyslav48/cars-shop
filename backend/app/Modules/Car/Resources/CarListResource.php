<?php

namespace App\Modules\Car\Resources;

use Illuminate\Http\Request;

/** A car in the list: the car plus `stock_count` as `dealers_count` and the matching `min_price_cents`. */
class CarListResource extends CarResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'dealers_count' => (int) $this->stock_count,
            'min_price_cents' => $this->min_price_cents === null ? null : (int) $this->min_price_cents,
        ];
    }
}
