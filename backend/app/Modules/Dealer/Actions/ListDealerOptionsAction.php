<?php

namespace App\Modules\Dealer\Actions;

use App\Http\Action;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Dealer\Requests\ListDealerOptionsRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ListDealerOptionsAction extends Action
{
    /** @return Collection<int, Dealer> */
    public function __invoke(ListDealerOptionsRequest $request): Collection
    {
        $search = $request->validated('search');

        return Dealer::query()
            /** @see Dealer::$name */
            ->when(($search ?? '') !== '', fn (Builder $q) => $q->where('name', 'like', '%'.addcslashes($search, '\\%_').'%'))
            /**
             * @see Dealer::$name
             * @see Dealer::$id
             */
            ->orderBy('name')->orderBy('id')
            ->limit(20)
            /**
             * @see Dealer::$id
             * @see Dealer::$name
             */
            ->get(['id', 'name']);
    }
}
