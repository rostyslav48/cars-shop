<?php

namespace App\Modules\Manufacturer\Actions;

use App\Http\Action;
use App\Modules\Manufacturer\Models\Manufacturer;
use App\Modules\Manufacturer\Requests\ListManufacturersRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ListManufacturersAction extends Action
{
    public function __invoke(ListManufacturersRequest $request): LengthAwarePaginator
    {
        $query = Manufacturer::query();

        $this->filter($query, $request->validated('search'));

        /**
         * @see Manufacturer::$name
         * @see Manufacturer::$id
         */
        $query->orderBy('name', $request->validated('sort') === '-name' ? 'desc' : 'asc')->orderBy('id');

        return $query->paginate($request->validated('per_page'))->withQueryString();
    }

    private function filter(Builder $query, ?string $search): void
    {
        /** @see Manufacturer::$name */
        $query->when(($search ?? '') !== '', fn (Builder $q) => $q->where('name', 'like', '%'.addcslashes($search, '\\%_').'%'));
    }
}
