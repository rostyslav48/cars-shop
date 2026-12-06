<?php

namespace App\Modules\Dealer\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Modules\Dealer\Resources\DealerDetailResource;
use App\Modules\Dealer\Services\DealerService;

class ShowDealerController extends Controller
{
    public function __invoke(Dealer $dealer, DealerService $service): DealerDetailResource
    {
        return new DealerDetailResource($service->detail($dealer));
    }
}
