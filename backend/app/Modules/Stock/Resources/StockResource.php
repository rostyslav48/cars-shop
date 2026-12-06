<?php

namespace App\Modules\Stock\Resources;

use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Stock */
class StockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'count' => $this->count,
            'price_cents' => $this->price_cents,
            'car' => [
                'id' => $this->car->id,
                'name' => $this->car->name,
                'size' => $this->car->size->value,
                'color' => $this->car->color->value,
                'engine_type' => $this->car->engine_type->value,
                'manufacturer' => ['id' => $this->car->manufacturer->id, 'name' => $this->car->manufacturer->name],
            ],
        ];
    }
}
