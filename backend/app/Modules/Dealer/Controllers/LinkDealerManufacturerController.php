<?php

namespace App\Modules\Dealer\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Modules\Dealer\Requests\LinkDealerManufacturerRequest;
use App\Modules\Dealer\Services\DealerService;
use App\Modules\Manufacturer\Resources\ManufacturerResource;
use Illuminate\Http\JsonResponse;

class LinkDealerManufacturerController extends Controller
{
    public function __invoke(LinkDealerManufacturerRequest $request, Dealer $dealer, DealerService $service): JsonResponse
    {
        return (new ManufacturerResource($service->linkManufacturer($dealer, $request->validated('manufacturer_id'))))
            ->response()
            ->setStatusCode(201);
    }
}
