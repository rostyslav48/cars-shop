<?php

namespace App\Modules\Dealer\Actions;

use App\Http\Action;
use App\Modules\Car\Models\Car;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Dealer\Requests\ListDealersRequest;
use App\Modules\Manufacturer\Models\Manufacturer;
use App\Modules\Stock\Models\Stock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ListDealersAction extends Action
{
    public function __invoke(ListDealersRequest $request): LengthAwarePaginator
    {
        $filters = $request->filters();

        $query = Dealer::query()
            ->withCount('stock as cars_count')
            /** @see Stock::$price_cents */
            ->withMin(['stock as min_price_cents' => fn (Builder $stock) => $this->matchingStock($stock, $filters)], 'price_cents')
            /** @see Stock::$count */
            ->withSum(['stock as stock_count' => fn (Builder $stock) => $this->matchingStock($stock, $filters)], 'count');

        $this->filter($query, $filters);
        $this->sort($query, $filters);

        return $query->paginate($filters['per_page'] ?? null)->withQueryString();
    }

    /** @param array<string, mixed> $filters */
    private function filter(Builder $query, array $filters): void
    {
        $carFilterKeys = ['car_id', 'car_size', 'car_color', 'car_engine_type', 'price_min_cents', 'price_max_cents'];
        $hasCarFilter = ($filters['in_stock'] ?? false) || array_intersect_key($filters, array_flip($carFilterKeys)) !== [];

        $query
            ->when($hasCarFilter, fn (Builder $q) => $q->whereHas('stock', fn (Builder $stock) => $this->matchingStock($stock, $filters)))
            /** @see Dealer::$name */
            ->when(($filters['search'] ?? '') !== '', fn (Builder $q) => $q->where('dealers.name', 'like', '%'.addcslashes($filters['search'], '\\%_').'%'))
            /** @see Dealer::$country */
            ->when(($filters['country'] ?? '') !== '', fn (Builder $q) => $q->where('dealers.country', $filters['country']))
            /** @see Dealer::$city */
            ->when(($filters['city'] ?? '') !== '', fn (Builder $q) => $q->where('dealers.city', $filters['city']))
            /** @see Manufacturer::$id */
            ->when($filters['manufacturer_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('manufacturers', fn ($m) => $m->where('manufacturers.id', $id)))
            ->when(isset($filters['cars_min']), fn (Builder $q) => $q->has('stock', '>=', $filters['cars_min']))
            ->when(isset($filters['cars_max']), fn (Builder $q) => $q->has('stock', '<=', $filters['cars_max']));
    }

    /** @param array<string, mixed> $filters */
    private function sort(Builder $query, array $filters): void
    {
        $sort = $filters['sort'] ?? 'name';
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $field = ltrim($sort, '-');

        if ($field === 'price' || $field === 'stock_count') {
            // Dealers without a matching stock row have no price, so they sort after the priced ones.
            $query->withExists(['stock as has_matching_stock' => fn (Builder $stock) => $this->matchingStock($stock, $filters)]);
        }

        if ($field === 'price') {
            $query->orderByDesc('has_matching_stock')->orderBy('min_price_cents', $direction);
        } elseif ($field === 'cars_count') {
            $query->orderBy('cars_count', $direction);
        } elseif ($field === 'stock_count') {
            // Ties go to the cheapest.
            $query->orderBy('stock_count', $direction)
                ->orderByDesc('has_matching_stock')
                ->orderBy('min_price_cents');
        } else {
            /**
             * @see Dealer::$name
             * @see Dealer::$city
             * @see Dealer::$country
             * @see Dealer::$employees_count
             */
            $query->orderBy("dealers.{$field}", $direction);
        }

        /**
         * @see Dealer::$name
         * @see Dealer::$id
         */
        $query->orderBy('dealers.name')->orderBy('dealers.id');
    }

    /**
     * The dealer's stock rows that pass every car filter: one row has to satisfy them all at once.
     *
     * @param  Builder<Stock>  $stock
     * @param  array<string, mixed>  $filters
     * @return Builder<Stock>
     */
    private function matchingStock(Builder $stock, array $filters): Builder
    {
        $hasCarAttributeFilter = isset($filters['car_size']) || isset($filters['car_color']) || isset($filters['car_engine_type']);

        return $stock
            /** @see Stock::$car_id */
            ->when($filters['car_id'] ?? null, fn (Builder $q, $v) => $q->where('car_id', $v))
            ->when($hasCarAttributeFilter, fn (Builder $q) => $q->whereHas('car', fn (Builder $car) => $car
                /** @see Car::$size */
                ->when($filters['car_size'] ?? null, fn (Builder $c, $v) => $c->where('size', $v))
                /** @see Car::$color */
                ->when($filters['car_color'] ?? null, fn (Builder $c, $v) => $c->where('color', $v))
                /** @see Car::$engine_type */
                ->when($filters['car_engine_type'] ?? null, fn (Builder $c, $v) => $c->where('engine_type', $v))))
            /** @see Stock::$count */
            ->when($filters['in_stock'] ?? false, fn (Builder $q) => $q->where('count', '>', 0))
            /** @see Stock::$price_cents */
            ->when(isset($filters['price_min_cents']), fn (Builder $q) => $q->where('price_cents', '>=', $filters['price_min_cents']))
            /** @see Stock::$price_cents */
            ->when(isset($filters['price_max_cents']), fn (Builder $q) => $q->where('price_cents', '<=', $filters['price_max_cents']));
    }
}
