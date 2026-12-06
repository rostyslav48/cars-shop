<?php

namespace App\Modules\Manufacturer\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Manufacturer;
use App\Modules\Manufacturer\Resources\ManufacturerResource;

class ShowManufacturerController extends Controller
{
    public function __invoke(Manufacturer $manufacturer): ManufacturerResource
    {
        return new ManufacturerResource($manufacturer);
    }
}
