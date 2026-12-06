<?php

namespace App\Modules\Stock\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Stock;
use App\Modules\Stock\Requests\UpdateStockRequest;
use App\Modules\Stock\Resources\StockResource;
use App\Modules\Stock\Services\StockService;

class UpdateStockController extends Controller
{
    public function __invoke(UpdateStockRequest $request, Stock $stock, StockService $service): StockResource
    {
        return new StockResource($service->update($stock, $request->validated()));
    }
}
