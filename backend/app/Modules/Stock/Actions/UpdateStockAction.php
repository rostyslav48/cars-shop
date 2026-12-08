<?php

namespace App\Modules\Stock\Actions;

use App\Http\Action;
use App\Modules\Stock\Models\Stock;
use App\Modules\Stock\Requests\UpdateStockRequest;

class UpdateStockAction extends Action
{
    public function __invoke(UpdateStockRequest $request, Stock $stock): Stock
    {
        $stock->update($request->validated());

        return $stock->load('car.manufacturer');
    }
}
