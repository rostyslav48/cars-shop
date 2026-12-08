<?php

namespace App\Modules\Dealer\Actions;

use App\Http\Action;
use App\Modules\Dealer\Models\Dealer;

class DeleteDealerAction extends Action
{
    public function __invoke(Dealer $dealer): void
    {
        $dealer->delete();
    }
}
