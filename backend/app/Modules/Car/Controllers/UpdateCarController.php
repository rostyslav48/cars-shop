<?php

namespace App\Modules\Car\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Modules\Car\Requests\UpdateCarRequest;
use App\Modules\Car\Resources\CarResource;
use App\Modules\Car\Services\CarService;

class UpdateCarController extends Controller
{
    public function __invoke(UpdateCarRequest $request, Car $car, CarService $service): CarResource
    {
        return new CarResource($service->update($car, $request->validated()));
    }
}
