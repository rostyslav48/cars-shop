<?php

namespace App\Modules\Stock\Models;

use App\Modules\Car\Models\Car;
use App\Modules\Dealer\Models\Dealer;
use Database\Factories\StockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * One row of `car_dealer`: how many of a car a dealer holds, and at what price.
 *
 * @property int $id
 * @property int $dealer_id
 * @property int $car_id
 * @property int $count
 * @property int $price_cents
 */
#[Fillable(['dealer_id', 'car_id', 'count', 'price_cents'])]
#[Hidden(['dealer_id', 'car_id'])]
#[UseFactory(StockFactory::class)]
class Stock extends Pivot
{
    /** @use HasFactory<StockFactory> */
    use HasFactory;

    protected $table = 'car_dealer';

    public $incrementing = true;

    public $timestamps = false;

    protected $perPage = 20;

    protected function casts(): array
    {
        return ['count' => 'integer', 'price_cents' => 'integer'];
    }

    public function dealer(): BelongsTo
    {
        return $this->belongsTo(Dealer::class);
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }
}
