<?php

namespace App\Modules\Car\Actions;

use App\Http\Action;
use App\Modules\Car\Models\Car;
use App\Modules\Car\Requests\UpdateCarRequest;

class UpdateCarAction extends Action
{
    public function __invoke(UpdateCarRequest $request, Car $car): Car
    {
        $car->update($request->validated());

        return $car->load('manufacturer');
    }
}
