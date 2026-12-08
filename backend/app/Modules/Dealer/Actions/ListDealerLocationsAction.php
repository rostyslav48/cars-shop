<?php

namespace App\Modules\Dealer\Actions;

use App\Http\Action;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Dealer\Requests\ListDealerLocationsRequest;
use Illuminate\Database\Eloquent\Builder;

class ListDealerLocationsAction extends Action
{
    public function __invoke(ListDealerLocationsRequest $request): array
    {
        $country = $request->validated('country');

        return [
            /** @see Dealer::$country */
            'countries' => Dealer::query()->distinct()->orderBy('country')->pluck('country'),
            'cities' => Dealer::query()
                /** @see Dealer::$country */
                ->when(($country ?? '') !== '', fn (Builder $q) => $q->where('country', $country))
                /** @see Dealer::$city */
                ->distinct()->orderBy('city')->pluck('city'),
        ];
    }
}
