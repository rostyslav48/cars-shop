<?php

namespace App\Modules\Car\Resources;

use App\Models\Car;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Car */
class CarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'size' => $this->size->value,
            'color' => $this->color->value,
            'engine_type' => $this->engine_type->value,
            'manufacturer' => ['id' => $this->manufacturer->id, 'name' => $this->manufacturer->name],
        ];
    }
}
