<?php

namespace App\Modules\Car\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Car\Requests\CreateCarRequest;
use App\Modules\Car\Resources\CarResource;
use App\Modules\Car\Services\CarService;
use Illuminate\Http\JsonResponse;

class CreateCarController extends Controller
{
    public function __invoke(CreateCarRequest $request, CarService $service): JsonResponse
    {
        return (new CarResource($service->create($request->validated())))
            ->response()
            ->setStatusCode(201);
    }
}
