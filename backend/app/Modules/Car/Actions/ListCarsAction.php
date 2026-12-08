<?php

namespace App\Modules\Car\Actions;

use App\Http\Action;
use App\Modules\Car\Models\Car;
use App\Modules\Car\Requests\ListCarsRequest;
use App\Modules\Stock\Models\Stock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ListCarsAction extends Action
{
    public function __invoke(ListCarsRequest $request): LengthAwarePaginator
    {
        $filters = $request->filters();

        $query = Car::query()
            ->with('manufacturer')
            ->withCount('stock as dealers_count')
            /** @see Stock::$price_cents */
            ->withMin(['stock as min_price_cents' => fn (Builder $stock) => $this->matchingStock($stock, $filters)], 'price_cents')
            // Units over all of the car's rows, filters not applied (same scope as dealers_count).
            /** @see Stock::$count */
            ->withSum('stock as stock_count', 'count');

        $this->filter($query, $filters);
        $this->sort($query, $filters);

        return $query->paginate($filters['per_page'] ?? null)->withQueryString();
    }

    /** @param array<string, mixed> $filters */
    private function filter(Builder $query, array $filters): void
    {
        $hasStockFilter = isset($filters['dealer_id']) || ($filters['in_stock'] ?? false)
            || isset($filters['price_min_cents']) || isset($filters['price_max_cents']);

        $query
            ->when($hasStockFilter, fn (Builder $q) => $q->whereHas('stock', fn (Builder $stock) => $this->matchingStock($stock, $filters)))
            /** @see Car::$name */
            ->when(($filters['search'] ?? '') !== '', fn (Builder $q) => $q->where('cars.name', 'like', '%'.addcslashes($filters['search'], '\\%_').'%'))
            /** @see Car::$manufacturer_id */
            ->when($filters['manufacturer_id'] ?? null, fn (Builder $q, $id) => $q->where('cars.manufacturer_id', $id))
            /** @see Car::$size */
            ->when($filters['size'] ?? null, fn (Builder $q, $v) => $q->where('cars.size', $v))
            /** @see Car::$color */
            ->when($filters['color'] ?? null, fn (Builder $q, $v) => $q->where('cars.color', $v))
            /** @see Car::$engine_type */
            ->when($filters['engine_type'] ?? null, fn (Builder $q, $v) => $q->where('cars.engine_type', $v));
    }

    /** @param array<string, mixed> $filters */
    private function sort(Builder $query, array $filters): void
    {
        $sort = $filters['sort'] ?? 'name';
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $field = ltrim($sort, '-');

        if ($field === 'price') {
            // Cars without a matching stock row have no price and go last either way.
            $query->withExists(['stock as has_matching_stock' => fn (Builder $stock) => $this->matchingStock($stock, $filters)])
                ->orderByDesc('has_matching_stock')
                ->orderBy('min_price_cents', $direction);
        } else {
            /**
             * @see Car::$name
             * @see Car::$created_at
             */
            $query->orderBy("cars.{$field}", $direction);
        }

        /**
         * @see Car::$name
         * @see Car::$id
         */
        $query->orderBy('cars.name')->orderBy('cars.id');
    }

    /**
     * The car's stock rows that pass every stock filter: one row has to satisfy them all at once.
     *
     * @param  Builder<Stock>  $stock
     * @param  array<string, mixed>  $filters
     * @return Builder<Stock>
     */
    private function matchingStock(Builder $stock, array $filters): Builder
    {
        return $stock
            /** @see Stock::$dealer_id */
            ->when($filters['dealer_id'] ?? null, fn (Builder $q, $id) => $q->where('dealer_id', $id))
            /** @see Stock::$count */
            ->when($filters['in_stock'] ?? false, fn (Builder $q) => $q->where('count', '>', 0))
            /** @see Stock::$price_cents */
            ->when(isset($filters['price_min_cents']), fn (Builder $q) => $q->where('price_cents', '>=', $filters['price_min_cents']))
            /** @see Stock::$price_cents */
            ->when(isset($filters['price_max_cents']), fn (Builder $q) => $q->where('price_cents', '<=', $filters['price_max_cents']));
    }
}
