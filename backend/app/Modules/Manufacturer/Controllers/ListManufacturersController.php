<?php

namespace App\Modules\Manufacturer\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Manufacturer\Requests\ListManufacturersRequest;
use App\Modules\Manufacturer\Resources\ManufacturerResource;
use App\Modules\Manufacturer\Services\ManufacturerService;

class ListManufacturersController extends Controller
{
    public function __invoke(ListManufacturersRequest $request, ManufacturerService $service)
    {
        return ManufacturerResource::collection($service->paginate($request->validated()));
    }
}
