<?php

namespace App\Modules\Car\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Modules\Car\Resources\CarResource;

class ShowCarController extends Controller
{
    public function __invoke(Car $car): CarResource
    {
        return new CarResource($car->load('manufacturer'));
    }
}
