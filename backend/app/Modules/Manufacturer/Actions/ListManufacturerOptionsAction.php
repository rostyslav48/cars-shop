<?php

namespace App\Modules\Manufacturer\Actions;

use App\Http\Action;
use App\Modules\Manufacturer\Models\Manufacturer;
use Illuminate\Database\Eloquent\Collection;

class ListManufacturerOptionsAction extends Action
{
    /** @return Collection<int, Manufacturer> */
    public function __invoke(): Collection
    {
        /**
         * @see Manufacturer::$name
         * @see Manufacturer::$id
         */
        return Manufacturer::query()->orderBy('name')->orderBy('id')->get(['id', 'name']);
    }
}
