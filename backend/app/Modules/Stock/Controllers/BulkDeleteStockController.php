<?php

namespace App\Modules\Stock\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Stock\Requests\BulkDeleteStockRequest;
use App\Modules\Stock\Services\StockService;
use Illuminate\Http\Response;

class BulkDeleteStockController extends Controller
{
    public function __invoke(BulkDeleteStockRequest $request, StockService $service): Response
    {
        $service->bulkDelete($request->validated('ids'));

        return response()->noContent();
    }
}
