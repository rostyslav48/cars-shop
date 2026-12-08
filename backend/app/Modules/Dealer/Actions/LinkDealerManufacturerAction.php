<?php

namespace App\Modules\Dealer\Actions;

use App\Http\Action;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Dealer\Requests\LinkDealerManufacturerRequest;
use App\Modules\Manufacturer\Models\Manufacturer;

class LinkDealerManufacturerAction extends Action
{
    protected int $status = 201;

    public function __invoke(LinkDealerManufacturerRequest $request, Dealer $dealer): Manufacturer
    {
        $manufacturer = Manufacturer::findOrFail($request->validated('manufacturer_id'));
        $dealer->manufacturers()->attach($manufacturer->id);

        return $manufacturer;
    }
}
