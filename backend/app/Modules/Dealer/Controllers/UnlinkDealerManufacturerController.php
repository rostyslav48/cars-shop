<?php

namespace App\Modules\Dealer\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Models\Manufacturer;
use App\Modules\Dealer\Services\DealerService;
use Illuminate\Http\Response;

class UnlinkDealerManufacturerController extends Controller
{
    public function __invoke(Dealer $dealer, Manufacturer $manufacturer, DealerService $service): Response
    {
        $service->unlinkManufacturer($dealer, $manufacturer);

        return response()->noContent();
    }
}
