<?php

namespace App\Modules\Car\Models;

use App\Modules\Dealer\Models\Dealer;
use App\Modules\Manufacturer\Models\Manufacturer;
use App\Modules\Stock\Models\Stock;
use Database\Factories\CarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $manufacturer_id
 * @property string $name
 * @property CarSize $size
 * @property CarColor $color
 * @property EngineType $engine_type
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $dealers_count list only: the car's stock rows
 * @property-read int|null $min_price_cents list only: cheapest matching stock row
 * @property-read int $stock_count list only: units over all of the car's stock rows, 0 without any
 * @property-read bool|null $has_matching_stock list sorted by price only, hidden: a stock row matches the filters
 */
#[Fillable(['manufacturer_id', 'name', 'size', 'color', 'engine_type'])]
#[Hidden(['manufacturer_id', 'created_at', 'updated_at', 'has_matching_stock'])]
#[UseFactory(CarFactory::class)]
class Car extends Model
{
    /** @use HasFactory<CarFactory> */
    use HasFactory;

    protected $perPage = 20;

    protected function casts(): array
    {
        return [
            'size' => CarSize::class,
            'color' => CarColor::class,
            'engine_type' => EngineType::class,
            'min_price_cents' => 'integer',
        ];
    }

    /** `withSum` gives null when no stock row is summed; the API reports 0. */
    protected function stockCount(): Attribute
    {
        return Attribute::get(fn (int|string|null $value): int => (int) $value);
    }

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }

    public function stock(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function dealers(): BelongsToMany
    {
        return $this->belongsToMany(Dealer::class, 'car_dealer')
            ->using(Stock::class)
            ->withPivot(['id', 'count', 'price_cents']);
    }
}
