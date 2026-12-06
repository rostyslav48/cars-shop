<?php

namespace App\Modules\Manufacturer\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Manufacturer;
use App\Modules\Manufacturer\Requests\UpdateManufacturerRequest;
use App\Modules\Manufacturer\Resources\ManufacturerResource;
use App\Modules\Manufacturer\Services\ManufacturerService;

class UpdateManufacturerController extends Controller
{
    public function __invoke(UpdateManufacturerRequest $request, Manufacturer $manufacturer, ManufacturerService $service): ManufacturerResource
    {
        return new ManufacturerResource($service->update($manufacturer, $request->validated()));
    }
}
