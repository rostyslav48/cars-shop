<?php

namespace App\Modules\Dealer\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Modules\Dealer\Requests\UpdateDealerRequest;
use App\Modules\Dealer\Resources\DealerDetailResource;
use App\Modules\Dealer\Services\DealerService;

class UpdateDealerController extends Controller
{
    public function __invoke(UpdateDealerRequest $request, Dealer $dealer, DealerService $service): DealerDetailResource
    {
        return new DealerDetailResource($service->detail($service->update($dealer, $request->validated())));
    }
}
