<?php

namespace App\Modules\Stock\Actions;

use App\Http\Action;
use App\Modules\Stock\Models\Stock;
use App\Modules\Stock\Requests\BulkDeleteStockRequest;

class BulkDeleteStockAction extends Action
{
    public function __invoke(BulkDeleteStockRequest $request): void
    {
        Stock::query()->whereKey($request->validated('ids'))->delete();
    }
}
