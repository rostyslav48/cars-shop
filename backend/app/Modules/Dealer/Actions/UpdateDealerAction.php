<?php

namespace App\Modules\Dealer\Actions;

use App\Http\Action;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Dealer\Requests\UpdateDealerRequest;

class UpdateDealerAction extends Action
{
    public function __invoke(UpdateDealerRequest $request, Dealer $dealer): Dealer
    {
        $dealer->update($request->validated());

        return $dealer->loadDetail();
    }
}
