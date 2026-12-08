<?php

namespace App\Modules\Manufacturer\Actions;

use App\Http\Action;
use App\Modules\Manufacturer\Models\Manufacturer;

class ShowManufacturerAction extends Action
{
    public function __invoke(Manufacturer $manufacturer): Manufacturer
    {
        return $manufacturer;
    }
}
