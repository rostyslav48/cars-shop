<?php

namespace App\Modules\Car\Services;

use App\Models\Car;
use App\Modules\Stock\Services\StockBlockingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CarService
{
    public function __construct(private readonly StockBlockingService $blocking) {}

    /** @param array<string, mixed> $filters validated list params */
    public function paginate(array $filters): LengthAwarePaginator
    {
        // One stock row has to satisfy every stock filter at once.
        $matchingStock = fn () => DB::table('car_dealer')
            ->whereColumn('car_dealer.car_id', 'cars.id')
            ->when($filters['dealer_id'] ?? null, fn ($q, $id) => $q->where('car_dealer.dealer_id', $id))
            ->when($filters['in_stock'] ?? false, fn ($q) => $q->where('car_dealer.count', '>', 0))
            ->when(isset($filters['price_min_cents']), fn ($q) => $q->where('car_dealer.price_cents', '>=', $filters['price_min_cents']))
            ->when(isset($filters['price_max_cents']), fn ($q) => $q->where('car_dealer.price_cents', '<=', $filters['price_max_cents']));

        $hasStockFilter = isset($filters['dealer_id']) || ($filters['in_stock'] ?? false)
            || isset($filters['price_min_cents']) || isset($filters['price_max_cents']);

        $sort = $filters['sort'] ?? 'name';
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $field = ltrim($sort, '-');

        $query = Car::query()
            ->with('manufacturer')
            ->withCount('stock')
            ->addSelect([
                'min_price_cents' => $matchingStock()->selectRaw('MIN(car_dealer.price_cents)'),
                // Units over all of the car's rows, filters not applied (same scope as dealers_count).
                'units_in_stock' => DB::table('car_dealer')->whereColumn('car_dealer.car_id', 'cars.id')->selectRaw('COALESCE(SUM(car_dealer.count), 0)'),
            ])
            ->when($hasStockFilter, fn (Builder $q) => $q->whereExists($matchingStock()->selectRaw('1')))
            ->when(($filters['search'] ?? '') !== '', function (Builder $q) use ($filters) {
                $q->where('cars.name', 'like', '%'.addcslashes($filters['search'], '\\%_').'%');
            })
            ->when($filters['manufacturer_id'] ?? null, fn (Builder $q, $id) => $q->where('cars.manufacturer_id', $id))
            ->when($filters['size'] ?? null, fn (Builder $q, $v) => $q->where('cars.size', $v))
            ->when($filters['color'] ?? null, fn (Builder $q, $v) => $q->where('cars.color', $v))
            ->when($filters['engine_type'] ?? null, fn (Builder $q, $v) => $q->where('cars.engine_type', $v));

        if ($field === 'price') {
            $query->orderByRaw('min_price_cents IS NULL')->orderBy('min_price_cents', $direction);
        } else {
            $query->orderBy("cars.{$field}", $direction);
        }

        return $query
            ->orderBy('cars.name')
            ->orderBy('cars.id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();
    }

    /** @param array{manufacturer_id: int, name: string, size: string, color: string, engine_type: string} $data */
    public function create(array $data): Car
    {
        return Car::create($data)->load('manufacturer');
    }

    /** @param array{name: string, size: string, color: string, engine_type: string} $data */
    public function update(Car $car, array $data): Car
    {
        $car->update($data);

        return $car->load('manufacturer');
    }

    public function delete(Car $car): void
    {
        DB::transaction(function () use ($car) {
            $this->blocking->ensureCarNotInStock($car);
            $car->delete();
        });
    }
}
