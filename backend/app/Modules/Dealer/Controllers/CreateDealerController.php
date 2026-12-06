<?php

namespace App\Modules\Dealer\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dealer\Requests\CreateDealerRequest;
use App\Modules\Dealer\Resources\DealerDetailResource;
use App\Modules\Dealer\Services\DealerService;
use Illuminate\Http\JsonResponse;

class CreateDealerController extends Controller
{
    public function __invoke(CreateDealerRequest $request, DealerService $service): JsonResponse
    {
        $dealer = $service->create($request->validated());

        return (new DealerDetailResource($service->detail($dealer)))
            ->response()
            ->setStatusCode(201);
    }
}
