<?php

namespace App\Modules\Dealer\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Modules\Dealer\Services\DealerService;
use Illuminate\Http\Response;

class DeleteDealerController extends Controller
{
    public function __invoke(Dealer $dealer, DealerService $service): Response
    {
        $service->delete($dealer);

        return response()->noContent();
    }
}
