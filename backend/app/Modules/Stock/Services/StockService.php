<?php

namespace App\Modules\Stock\Services;

use App\Models\Dealer;
use App\Models\Stock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StockService
{
    /** @param array<string, mixed> $filters validated list params */
    public function paginate(Dealer $dealer, array $filters): LengthAwarePaginator
    {
        return Stock::query()
            ->join('cars', 'cars.id', '=', 'car_dealer.car_id')
            ->select('car_dealer.*')
            ->where('car_dealer.dealer_id', $dealer->id)
            ->when($filters['car_id'] ?? null, fn ($q, $id) => $q->where('car_dealer.car_id', $id))
            ->when(($filters['search'] ?? '') !== '', function ($q) use ($filters) {
                $q->where('cars.name', 'like', '%'.addcslashes($filters['search'], '\\%_').'%');
            })
            ->with('car.manufacturer')
            ->orderBy('cars.name')
            ->orderBy('car_dealer.id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();
    }

    /** @param array{car_id: int, count: int, price_cents: int} $data */
    public function create(Dealer $dealer, array $data): Stock
    {
        return $dealer->stock()->create($data)->load('car.manufacturer');
    }

    /** @param array{count?: int, price_cents?: int} $data */
    public function update(Stock $stock, array $data): Stock
    {
        $stock->update($data);

        return $stock->load('car.manufacturer');
    }

    /** @param list<int> $ids */
    public function bulkDelete(array $ids): void
    {
        DB::transaction(fn () => Stock::query()->whereKey($ids)->delete());
    }
}
