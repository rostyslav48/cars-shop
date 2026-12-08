<?php

namespace App\Modules\Car\Actions;

use App\Http\Action;
use App\Modules\Car\Models\Car;
use App\Modules\Car\Requests\CreateCarRequest;

class CreateCarAction extends Action
{
    protected int $status = 201;

    public function __invoke(CreateCarRequest $request): Car
    {
        return Car::create($request->validated())->load('manufacturer');
    }
}
