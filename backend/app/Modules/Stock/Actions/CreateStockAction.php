<?php

namespace App\Modules\Stock\Actions;

use App\Http\Action;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Stock\Models\Stock;
use App\Modules\Stock\Requests\CreateStockRequest;

class CreateStockAction extends Action
{
    protected int $status = 201;

    public function __invoke(CreateStockRequest $request, Dealer $dealer): Stock
    {
        return $dealer->stock()->create($request->validated())->load('car.manufacturer');
    }
}
