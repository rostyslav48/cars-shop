<?php

namespace App\Modules\Stock\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Stock;
use Illuminate\Http\Response;

class DeleteStockController extends Controller
{
    public function __invoke(Stock $stock): Response
    {
        $stock->delete();

        return response()->noContent();
    }
}
