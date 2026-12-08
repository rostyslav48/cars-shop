<?php

namespace App\Modules\Car\Actions;

use App\Http\Action;
use App\Modules\Car\Models\Car;

class ShowCarAction extends Action
{
    public function __invoke(Car $car): Car
    {
        return $car->load('manufacturer');
    }
}
