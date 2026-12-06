<?php

namespace App\Modules\Manufacturer\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Manufacturer\Resources\ManufacturerResource;
use App\Modules\Manufacturer\Services\ManufacturerService;

class ListManufacturerOptionsController extends Controller
{
    public function __invoke(ManufacturerService $service)
    {
        return ManufacturerResource::collection($service->options());
    }
}
