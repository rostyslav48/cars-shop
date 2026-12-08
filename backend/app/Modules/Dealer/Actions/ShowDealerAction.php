<?php

namespace App\Modules\Dealer\Actions;

use App\Http\Action;
use App\Modules\Dealer\Models\Dealer;

class ShowDealerAction extends Action
{
    public function __invoke(Dealer $dealer): Dealer
    {
        return $dealer->loadDetail();
    }
}
