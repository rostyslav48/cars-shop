<?php

namespace App\Modules\Car\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Modules\Car\Services\CarService;
use Illuminate\Http\Response;

class DeleteCarController extends Controller
{
    public function __invoke(Car $car, CarService $service): Response
    {
        $service->delete($car);

        return response()->noContent();
    }
}
