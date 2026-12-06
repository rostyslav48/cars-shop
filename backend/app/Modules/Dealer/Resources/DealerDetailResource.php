<?php

namespace App\Modules\Dealer\Resources;

use Illuminate\Http\Request;

/** A single dealer with its linked manufacturers; needs `manufacturers` loaded and `stock_count`. */
class DealerDetailResource extends DealerResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'cars_count' => (int) $this->stock_count,
            'manufacturers' => $this->manufacturers
                ->map(fn ($m) => ['id' => $m->id, 'name' => $m->name])
                ->values(),
        ];
    }
}
