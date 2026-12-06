<?php

namespace App\Modules\Manufacturer\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Manufacturer\Requests\CreateManufacturerRequest;
use App\Modules\Manufacturer\Resources\ManufacturerResource;
use App\Modules\Manufacturer\Services\ManufacturerService;
use Illuminate\Http\JsonResponse;

class CreateManufacturerController extends Controller
{
    public function __invoke(CreateManufacturerRequest $request, ManufacturerService $service): JsonResponse
    {
        return (new ManufacturerResource($service->create($request->validated())))
            ->response()
            ->setStatusCode(201);
    }
}
