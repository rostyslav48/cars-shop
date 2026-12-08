<?php

namespace App\Modules\Stock\Actions;

use App\Http\Action;
use App\Modules\Stock\Models\Stock;

class DeleteStockAction extends Action
{
    public function __invoke(Stock $stock): void
    {
        $stock->delete();
    }
}
