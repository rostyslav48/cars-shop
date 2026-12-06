<?php

namespace Database\Seeders;

use App\Enums\CarColor;
use App\Enums\CarSize;
use App\Enums\EngineType;
use App\Models\Dealer;
use App\Models\Manufacturer;
use App\Models\Stock;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** brand => [[model, size, engine, colour, base price in USD], ...] */
    private const CATALOG = [
        'Toyota' => [
            ['Corolla', CarSize::M, EngineType::Petrol, CarColor::White, 23_500],
            ['Camry Hybrid', CarSize::M, EngineType::Hybrid, CarColor::Silver, 29_000],
            ['RAV4', CarSize::L, EngineType::Hybrid, CarColor::DarkGreen, 34_500],
            ['Prius', CarSize::M, EngineType::Hybrid, CarColor::Red, 28_500],
            ['Yaris', CarSize::S, EngineType::Petrol, CarColor::LightBlue, 18_500],
        ],
        'Ford' => [
            ['F-150', CarSize::L, EngineType::Petrol, CarColor::Black, 41_000],
            ['Mustang', CarSize::M, EngineType::Petrol, CarColor::Red, 33_000],
            ['Mustang Mach-E', CarSize::L, EngineType::Electric, CarColor::Gray, 46_000],
            ['Escape', CarSize::M, EngineType::Hybrid, CarColor::Blue, 31_000],
            ['Transit', CarSize::L, EngineType::Diesel, CarColor::White, 44_000],
        ],
        'Volkswagen' => [
            ['Golf', CarSize::S, EngineType::Petrol, CarColor::Gray, 24_500],
            ['Passat', CarSize::M, EngineType::Diesel, CarColor::Black, 30_500],
            ['ID.4', CarSize::L, EngineType::Electric, CarColor::White, 42_000],
            ['Tiguan', CarSize::L, EngineType::Petrol, CarColor::DarkBlue, 32_500],
            ['Polo', CarSize::S, EngineType::Petrol, CarColor::Yellow, 17_500],
        ],
        'BMW' => [
            ['3 Series', CarSize::M, EngineType::Petrol, CarColor::Black, 46_000],
            ['X5', CarSize::L, EngineType::Diesel, CarColor::Silver, 66_000],
            ['i4', CarSize::M, EngineType::Electric, CarColor::Blue, 54_000],
            ['X3', CarSize::L, EngineType::Hybrid, CarColor::White, 51_000],
            ['M2', CarSize::S, EngineType::Petrol, CarColor::Orange, 64_000],
        ],
        'Tesla' => [
            ['Model 3', CarSize::M, EngineType::Electric, CarColor::White, 39_000],
            ['Model Y', CarSize::L, EngineType::Electric, CarColor::Gray, 44_000],
            ['Model S', CarSize::L, EngineType::Electric, CarColor::Red, 78_000],
            ['Model X', CarSize::L, EngineType::Electric, CarColor::Black, 82_000],
            ['Model 3 Performance', CarSize::M, EngineType::Electric, CarColor::Blue, 53_000],
        ],
        'Honda' => [
            ['Civic', CarSize::M, EngineType::Petrol, CarColor::Silver, 24_000],
            ['Accord Hybrid', CarSize::M, EngineType::Hybrid, CarColor::Black, 33_000],
            ['CR-V', CarSize::L, EngineType::Petrol, CarColor::Maroon, 31_500],
            ['Fit', CarSize::S, EngineType::Petrol, CarColor::Orange, 17_000],
            ['Pilot', CarSize::L, EngineType::Petrol, CarColor::Beige, 42_000],
        ],
        'Chevrolet' => [
            ['Silverado', CarSize::L, EngineType::Diesel, CarColor::Gray, 45_000],
            ['Bolt EV', CarSize::S, EngineType::Electric, CarColor::LightBlue, 28_000],
            ['Camaro', CarSize::M, EngineType::Petrol, CarColor::Yellow, 36_000],
            ['Equinox', CarSize::M, EngineType::Petrol, CarColor::White, 29_500],
            ['Spark', CarSize::S, EngineType::Petrol, CarColor::Red, 15_500],
        ],
        'Mercedes-Benz' => [
            ['C-Class', CarSize::M, EngineType::Diesel, CarColor::Silver, 48_000],
            ['EQE', CarSize::L, EngineType::Electric, CarColor::White, 76_000],
            ['GLC', CarSize::L, EngineType::Hybrid, CarColor::Black, 57_000],
            ['A-Class', CarSize::S, EngineType::Petrol, CarColor::Gray, 37_000],
            ['E-Class', CarSize::M, EngineType::Petrol, CarColor::DarkBlue, 63_000],
        ],
    ];

    /** name, city, brands the dealer has a contract with */
    private const DEALERS = [
        ['Bayside Auto Group', 'San Francisco', ['Toyota', 'Honda', 'Tesla']],
        ['Lone Star Motors', 'Austin', ['Ford', 'Chevrolet', 'Toyota']],
        ['Liberty Premium Cars', 'New York', ['BMW', 'Mercedes-Benz', 'Volkswagen']],
        ['Windy City Auto', 'Chicago', ['Ford', 'Chevrolet', 'Honda', 'Volkswagen']],
        ['Sunshine Wheels', 'Miami', ['Toyota', 'Tesla', 'BMW']],
        ['Rainier Motor Co.', 'Seattle', ['Tesla', 'Honda', 'Volkswagen']],
        ['Peachtree Autos', 'Atlanta', ['Ford', 'Toyota', 'Chevrolet', 'Honda']],
        ['Rocky Mountain Cars', 'Denver', ['Volkswagen', 'Toyota', 'Ford']],
        ['Desert Drive', 'Phoenix', ['Chevrolet', 'Ford', 'Mercedes-Benz']],
        ['Harbor Luxury Motors', 'Boston', ['BMW', 'Mercedes-Benz', 'Tesla', 'Volkswagen']],
    ];

    public function run(): void
    {
        mt_srand(2026);

        $manufacturers = [];
        $cars = [];
        $basePrice = [];

        foreach (self::CATALOG as $brand => $models) {
            $manufacturers[$brand] = Manufacturer::create(['name' => $brand]);

            foreach ($models as [$model, $size, $engine, $color, $usd]) {
                $car = $manufacturers[$brand]->cars()->create([
                    'name' => $model,
                    'size' => $size,
                    'color' => $color,
                    'engine_type' => $engine,
                ]);
                $cars[$brand][] = $car;
                $basePrice[$car->id] = $usd * 100;
            }
        }

        foreach (self::DEALERS as $i => [$name, $city, $brands]) {
            $dealer = Dealer::create([
                'name' => $name,
                'city' => $city,
                'country' => 'United States',
                'employees_count' => 12 + (($i * 17) % 90),
            ]);

            $dealer->manufacturers()->attach(array_map(fn (string $b) => $manufacturers[$b]->id, $brands));

            foreach ($brands as $brand) {
                foreach ($cars[$brand] as $car) {
                    if (mt_rand(1, 100) > 65) {
                        continue;
                    }

                    // per-dealer price within +-8% of the base, rounded to $10
                    $price = (int) round($basePrice[$car->id] * mt_rand(92, 108) / 100, -3);

                    Stock::create([
                        'dealer_id' => $dealer->id,
                        'car_id' => $car->id,
                        'count' => mt_rand(1, 100) <= 15 ? 0 : mt_rand(1, 14),
                        'price_cents' => $price,
                    ]);
                }
            }
        }
    }
}
