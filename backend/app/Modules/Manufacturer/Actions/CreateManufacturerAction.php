<?php

namespace App\Modules\Manufacturer\Actions;

use App\Http\Action;
use App\Modules\Manufacturer\Models\Manufacturer;
use App\Modules\Manufacturer\Requests\CreateManufacturerRequest;

class CreateManufacturerAction extends Action
{
    protected int $status = 201;

    public function __invoke(CreateManufacturerRequest $request): Manufacturer
    {
        return Manufacturer::create($request->validated());
    }
}
