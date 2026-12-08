<?php

namespace App\Modules\Stock\Actions;

use App\Http\Action;
use App\Modules\Car\Models\Car;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Stock\Models\Stock;
use App\Modules\Stock\Requests\ListDealerStockRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ListDealerStockAction extends Action
{
    public function __invoke(ListDealerStockRequest $request, Dealer $dealer): LengthAwarePaginator
    {
        $query = Stock::query()
            /**
             * @see Car::$id
             * @see Stock::$car_id
             */
            ->join('cars', 'cars.id', '=', 'car_dealer.car_id')
            ->select('car_dealer.*')
            /** @see Stock::$dealer_id */
            ->where('car_dealer.dealer_id', $dealer->id)
            ->with('car.manufacturer');

        $this->filter($query, $request->validated());

        /**
         * @see Car::$name
         * @see Stock::$id
         */
        $query->orderBy('cars.name')->orderBy('car_dealer.id');

        return $query->paginate($request->validated('per_page'))->withQueryString();
    }

    /** @param array<string, mixed> $filters */
    private function filter(Builder $query, array $filters): void
    {
        $query
            /** @see Stock::$car_id */
            ->when($filters['car_id'] ?? null, fn (Builder $q, $id) => $q->where('car_dealer.car_id', $id))
            /** @see Car::$name */
            ->when(($filters['search'] ?? '') !== '', fn (Builder $q) => $q->where('cars.name', 'like', '%'.addcslashes($filters['search'], '\\%_').'%'));
    }
}
