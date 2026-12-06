<?php

namespace App\Modules\Dealer\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dealer\Requests\ListDealerOptionsRequest;
use App\Modules\Dealer\Resources\DealerOptionResource;
use App\Modules\Dealer\Services\DealerService;

class ListDealerOptionsController extends Controller
{
    public function __invoke(ListDealerOptionsRequest $request, DealerService $service)
    {
        return DealerOptionResource::collection($service->options($request->validated('search')));
    }
}
