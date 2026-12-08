<?php

namespace App\Modules\Dealer\Models;

use App\Modules\Car\Models\Car;
use App\Modules\Manufacturer\Models\Manufacturer;
use App\Modules\Stock\Models\Stock;
use Database\Factories\DealerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $city
 * @property string $country
 * @property int $employees_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $cars_count the dealer's stock rows (list and detail)
 * @property-read int|null $min_price_cents list only: cheapest stock row matching the car filters
 * @property-read int $stock_count list only: units over the stock rows matching the car filters, 0 without any
 * @property-read bool|null $has_matching_stock list sorted by price or stock only, hidden: a stock row matches the car filters
 */
#[Fillable(['name', 'city', 'country', 'employees_count'])]
#[Hidden(['created_at', 'updated_at', 'has_matching_stock'])]
#[UseFactory(DealerFactory::class)]
class Dealer extends Model
{
    /** @use HasFactory<DealerFactory> */
    use HasFactory;

    protected $perPage = 20;

    protected function casts(): array
    {
        return ['min_price_cents' => 'integer'];
    }

    /** `withSum` gives null when no stock row is summed; the API reports 0. */
    protected function stockCount(): Attribute
    {
        return Attribute::get(fn (int|string|null $value): int => (int) $value);
    }

    public function manufacturers(): BelongsToMany
    {
        return $this->belongsToMany(Manufacturer::class, 'dealer_manufacturer');
    }

    public function stock(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function cars(): BelongsToMany
    {
        return $this->belongsToMany(Car::class, 'car_dealer')
            ->using(Stock::class)
            ->withPivot(['id', 'count', 'price_cents']);
    }

    /** The detail shape: `cars_count` and the linked manufacturers by name. */
    public function loadDetail(): static
    {
        return $this->loadCount('stock as cars_count')->load([
            /**
             * @see Manufacturer::$name
             * @see Manufacturer::$id
             */
            'manufacturers' => fn ($query) => $query->orderBy('name')->orderBy('manufacturers.id'),
        ]);
    }
}
