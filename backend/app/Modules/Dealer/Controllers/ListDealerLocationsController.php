<?php

namespace App\Modules\Dealer\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dealer\Requests\ListDealerLocationsRequest;
use App\Modules\Dealer\Services\DealerService;
use Illuminate\Http\JsonResponse;

class ListDealerLocationsController extends Controller
{
    public function __invoke(ListDealerLocationsRequest $request, DealerService $service): JsonResponse
    {
        return response()->json($service->locations($request->validated('country')));
    }
}
