<?php

namespace App\Modules\Manufacturer\Services;

use App\Models\Manufacturer;
use App\Modules\Stock\Services\StockBlockingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ManufacturerService
{
    public function __construct(private readonly StockBlockingService $blocking) {}

    /** @param array{search?: ?string, sort?: ?string, per_page?: ?int} $filters */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $descending = ($filters['sort'] ?? 'name') === '-name';

        return Manufacturer::query()
            ->when(($filters['search'] ?? '') !== '', function ($query) use ($filters) {
                $escaped = addcslashes($filters['search'], '\\%_');
                $query->where('name', 'like', "%{$escaped}%");
            })
            ->orderBy('name', $descending ? 'desc' : 'asc')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();
    }

    /** @return Collection<int, Manufacturer> */
    public function options(): Collection
    {
        return Manufacturer::query()->orderBy('name')->orderBy('id')->get(['id', 'name']);
    }

    /** @param array{name: string} $data */
    public function create(array $data): Manufacturer
    {
        return Manufacturer::create($data);
    }

    /** @param array{name: string} $data */
    public function update(Manufacturer $manufacturer, array $data): Manufacturer
    {
        $manufacturer->update($data);

        return $manufacturer;
    }

    public function delete(Manufacturer $manufacturer): void
    {
        DB::transaction(function () use ($manufacturer) {
            $this->blocking->ensureManufacturerNotInStock($manufacturer);
            $manufacturer->delete();
        });
    }
}
