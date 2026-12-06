<?php

namespace App\Modules\Manufacturer\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Manufacturer;
use App\Modules\Manufacturer\Services\ManufacturerService;
use Illuminate\Http\Response;

class DeleteManufacturerController extends Controller
{
    public function __invoke(Manufacturer $manufacturer, ManufacturerService $service): Response
    {
        $service->delete($manufacturer);

        return response()->noContent();
    }
}
