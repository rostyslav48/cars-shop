<?php

namespace App\Modules\Dealer\Actions;

use App\Http\Action;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Dealer\Requests\CreateDealerRequest;

class CreateDealerAction extends Action
{
    protected int $status = 201;

    public function __invoke(CreateDealerRequest $request): Dealer
    {
        return Dealer::create($request->validated())->loadDetail();
    }
}
