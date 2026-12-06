<?php

namespace App\Models;

use App\Enums\CarColor;
use App\Enums\CarSize;
use App\Enums\EngineType;
use Database\Factories\CarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['manufacturer_id', 'name', 'size', 'color', 'engine_type'])]
class Car extends Model
{
    /** @use HasFactory<CarFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'size' => CarSize::class,
            'color' => CarColor::class,
            'engine_type' => EngineType::class,
        ];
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
