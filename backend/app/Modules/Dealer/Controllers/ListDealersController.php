<?php

namespace App\Modules\Dealer\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dealer\Requests\ListDealersRequest;
use App\Modules\Dealer\Resources\DealerListResource;
use App\Modules\Dealer\Services\DealerService;

class ListDealersController extends Controller
{
    public function __invoke(ListDealersRequest $request, DealerService $service)
    {
        return DealerListResource::collection($service->paginate($request->filters()));
    }
}
