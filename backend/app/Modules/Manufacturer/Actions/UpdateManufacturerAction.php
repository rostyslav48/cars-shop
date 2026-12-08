<?php

namespace App\Modules\Manufacturer\Actions;

use App\Http\Action;
use App\Modules\Manufacturer\Models\Manufacturer;
use App\Modules\Manufacturer\Requests\UpdateManufacturerRequest;

class UpdateManufacturerAction extends Action
{
    public function __invoke(UpdateManufacturerRequest $request, Manufacturer $manufacturer): Manufacturer
    {
        $manufacturer->update($request->validated());

        return $manufacturer;
    }
}
