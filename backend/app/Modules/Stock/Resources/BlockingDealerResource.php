<?php

namespace App\Modules\Stock\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One dealer's blocking stock rows; the resource wraps a collection of rows of the same dealer. */
class BlockingDealerResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        $dealer = $this->resource->first()->dealer;

        return [
            'dealer' => ['id' => $dealer->id, 'name' => $dealer->name],
            'stock' => $this->resource->map(fn ($row) => [
                'id' => $row->id,
                'count' => $row->count,
                'price_cents' => $row->price_cents,
                'car' => [
                    'id' => $row->car->id,
                    'name' => $row->car->name,
                    'size' => $row->car->size->value,
                    'color' => $row->car->color->value,
                    'engine_type' => $row->car->engine_type->value,
                ],
            ])->values(),
        ];
    }
}
