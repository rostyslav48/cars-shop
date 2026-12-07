<?php

namespace App\Modules\Dealer\Services;

use App\Models\Dealer;
use App\Models\Manufacturer;
use App\Modules\Stock\Services\StockBlockingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class DealerService
{
    public function __construct(private readonly StockBlockingService $blocking) {}

    /** @param array<string, mixed> $filters validated list params */
    public function paginate(array $filters): LengthAwarePaginator
    {
        // One stock row has to satisfy every car filter at once.
        $carFilterKeys = ['car_id', 'car_size', 'car_color', 'car_engine_type', 'price_min_cents', 'price_max_cents'];
        $hasCarFilter = ($filters['in_stock'] ?? false) || array_intersect_key($filters, array_flip($carFilterKeys)) !== [];

        $matchingStock = fn () => DB::table('car_dealer')
            ->whereColumn('car_dealer.dealer_id', 'dealers.id')
            ->when(isset($filters['car_size']) || isset($filters['car_color']) || isset($filters['car_engine_type']), fn ($q) => $q->join('cars', 'cars.id', '=', 'car_dealer.car_id'))
            ->when($filters['car_id'] ?? null, fn ($q, $v) => $q->where('car_dealer.car_id', $v))
            ->when($filters['car_size'] ?? null, fn ($q, $v) => $q->where('cars.size', $v))
            ->when($filters['car_color'] ?? null, fn ($q, $v) => $q->where('cars.color', $v))
            ->when($filters['car_engine_type'] ?? null, fn ($q, $v) => $q->where('cars.engine_type', $v))
            ->when($filters['in_stock'] ?? false, fn ($q) => $q->where('car_dealer.count', '>', 0))
            ->when(isset($filters['price_min_cents']), fn ($q) => $q->where('car_dealer.price_cents', '>=', $filters['price_min_cents']))
            ->when(isset($filters['price_max_cents']), fn ($q) => $q->where('car_dealer.price_cents', '<=', $filters['price_max_cents']));

        $sort = $filters['sort'] ?? 'name';
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $field = ltrim($sort, '-');

        $query = Dealer::query()
            ->withCount('stock')
            ->addSelect([
                'min_price_cents' => $matchingStock()->selectRaw('MIN(car_dealer.price_cents)'),
                'units_in_stock' => $matchingStock()->selectRaw('COALESCE(SUM(car_dealer.count), 0)'),
            ])
            ->when($hasCarFilter, fn (Builder $q) => $q->whereExists($matchingStock()->selectRaw('1')))
            ->when(($filters['search'] ?? '') !== '', function (Builder $q) use ($filters) {
                $q->where('dealers.name', 'like', '%'.addcslashes($filters['search'], '\\%_').'%');
            })
            ->when(($filters['country'] ?? '') !== '', fn (Builder $q) => $q->where('dealers.country', $filters['country']))
            ->when(($filters['city'] ?? '') !== '', fn (Builder $q) => $q->where('dealers.city', $filters['city']))
            ->when($filters['manufacturer_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('manufacturers', fn ($m) => $m->where('manufacturers.id', $id)))
            ->when(isset($filters['cars_min']), fn (Builder $q) => $q->has('stock', '>=', $filters['cars_min']))
            ->when(isset($filters['cars_max']), fn (Builder $q) => $q->has('stock', '<=', $filters['cars_max']));

        if ($field === 'price') {
            $query->orderByRaw('min_price_cents IS NULL')->orderBy('min_price_cents', $direction);
        } elseif ($field === 'cars_count') {
            $query->orderBy('stock_count', $direction);
        } elseif ($field === 'stock_count') {
            // `stock_count` in the API is the matching units (`units_in_stock`); ties go to the cheapest.
            $query->orderBy('units_in_stock', $direction)
                ->orderByRaw('min_price_cents IS NULL')
                ->orderBy('min_price_cents');
        } else {
            $query->orderBy("dealers.{$field}", $direction);
        }

        return $query
            ->orderBy('dealers.name')
            ->orderBy('dealers.id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();
    }

    /** @return array{countries: list<string>, cities: list<string>} */
    public function locations(?string $country): array
    {
        return [
            'countries' => Dealer::query()->distinct()->orderBy('country')->pluck('country')->all(),
            'cities' => Dealer::query()
                ->when(($country ?? '') !== '', fn (Builder $q) => $q->where('country', $country))
                ->distinct()->orderBy('city')->pluck('city')->all(),
        ];
    }

    /** @return Collection<int, Dealer> */
    public function options(?string $search): Collection
    {
        return Dealer::query()
            ->when(($search ?? '') !== '', fn (Builder $q) => $q->where('name', 'like', '%'.addcslashes($search, '\\%_').'%'))
            ->orderBy('name')->orderBy('id')
            ->limit(20)
            ->get(['id', 'name']);
    }

    public function detail(Dealer $dealer): Dealer
    {
        return $dealer->loadCount('stock')->load(['manufacturers' => fn ($q) => $q->orderBy('name')->orderBy('manufacturers.id')]);
    }

    /** @param array{name: string, city: string, country: string, employees_count: int} $data */
    public function create(array $data): Dealer
    {
        return Dealer::create($data);
    }

    /** @param array{name: string, city: string, country: string, employees_count: int} $data */
    public function update(Dealer $dealer, array $data): Dealer
    {
        $dealer->update($data);

        return $dealer;
    }

    public function delete(Dealer $dealer): void
    {
        $dealer->delete();
    }

    public function linkManufacturer(Dealer $dealer, int $manufacturerId): Manufacturer
    {
        $dealer->manufacturers()->attach($manufacturerId);

        return Manufacturer::findOrFail($manufacturerId);
    }

    public function unlinkManufacturer(Dealer $dealer, Manufacturer $manufacturer): void
    {
        DB::transaction(function () use ($dealer, $manufacturer) {
            if (! $dealer->manufacturers()->whereKey($manufacturer->id)->exists()) {
                abort(404, 'This manufacturer is not linked to the dealer.');
            }

            $this->blocking->ensureDealerManufacturerNotInStock($dealer, $manufacturer);
            $dealer->manufacturers()->detach($manufacturer->id);
        });
    }
}
