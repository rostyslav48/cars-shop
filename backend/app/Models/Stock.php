<?php

namespace App\Models;

use Database\Factories\StockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** One row of `car_dealer`: how many of a car a dealer holds, and at what price. */
#[Fillable(['dealer_id', 'car_id', 'count', 'price_cents'])]
class Stock extends Pivot
{
    /** @use HasFactory<StockFactory> */
    use HasFactory;

    protected $table = 'car_dealer';

    public $incrementing = true;

    public $timestamps = false;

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
