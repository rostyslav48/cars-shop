<?php

namespace App\Modules\Stock\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Modules\Stock\Requests\ListDealerStockRequest;
use App\Modules\Stock\Resources\StockResource;
use App\Modules\Stock\Services\StockService;

class ListDealerStockController extends Controller
{
    public function __invoke(ListDealerStockRequest $request, Dealer $dealer, StockService $service)
    {
        return StockResource::collection($service->paginate($dealer, $request->validated()));
    }
}
