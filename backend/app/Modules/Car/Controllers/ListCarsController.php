<?php

namespace App\Modules\Car\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Car\Requests\ListCarsRequest;
use App\Modules\Car\Resources\CarListResource;
use App\Modules\Car\Services\CarService;

class ListCarsController extends Controller
{
    public function __invoke(ListCarsRequest $request, CarService $service)
    {
        return CarListResource::collection($service->paginate($request->filters()));
    }
}
