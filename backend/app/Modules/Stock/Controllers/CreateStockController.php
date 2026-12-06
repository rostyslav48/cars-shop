<?php

namespace App\Modules\Stock\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Modules\Stock\Requests\CreateStockRequest;
use App\Modules\Stock\Resources\StockResource;
use App\Modules\Stock\Services\StockService;
use Illuminate\Http\JsonResponse;

class CreateStockController extends Controller
{
    public function __invoke(CreateStockRequest $request, Dealer $dealer, StockService $service): JsonResponse
    {
        return (new StockResource($service->create($dealer, $request->validated())))
            ->response()
            ->setStatusCode(201);
    }
}
