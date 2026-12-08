<?php

namespace Database\Seeders;

use App\Modules\Car\Models\Car;
use App\Modules\Car\Models\CarColor;
use App\Modules\Car\Models\CarSize;
use App\Modules\Car\Models\EngineType;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Manufacturer\Models\Manufacturer;
use App\Modules\Stock\Models\Stock;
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

    /** name, city, country, brands the dealer has a contract with, brands under contract but never stocked */
    private const DEALERS = [
        ['Bayside Auto Group', 'San Francisco', 'United States', ['Toyota', 'Honda', 'Tesla'], []],
        ['Lone Star Motors', 'Austin', 'United States', ['Ford', 'Chevrolet', 'Toyota'], []],
        ['Liberty Premium Cars', 'New York', 'United States', ['BMW', 'Mercedes-Benz', 'Volkswagen'], []],
        ['Windy City Auto', 'Chicago', 'United States', ['Ford', 'Chevrolet', 'Honda', 'Volkswagen'], []],
        ['Sunshine Wheels', 'Miami', 'United States', ['Toyota', 'Tesla', 'BMW'], []],
        ['Rainier Motor Co.', 'Seattle', 'United States', ['Tesla', 'Honda', 'Volkswagen'], []],
        ['Peachtree Autos', 'Atlanta', 'United States', ['Ford', 'Toyota', 'Chevrolet', 'Honda'], []],
        ['Rocky Mountain Cars', 'Denver', 'United States', ['Volkswagen', 'Toyota', 'Ford'], []],
        ['Desert Drive', 'Phoenix', 'United States', ['Chevrolet', 'Ford', 'Mercedes-Benz'], ['Mercedes-Benz']],
        ['Harbor Luxury Motors', 'Boston', 'United States', ['BMW', 'Mercedes-Benz', 'Tesla', 'Volkswagen'], []],
        ['Maple Leaf Motors', 'Toronto', 'Canada', ['Toyota', 'Honda', 'Ford', 'Tesla'], []],
        ['Pacific Rim Auto', 'Vancouver', 'Canada', ['Tesla', 'Toyota', 'Honda'], []],
        ['Bavaria Premium Automobile', 'Munich', 'Germany', ['BMW', 'Mercedes-Benz', 'Volkswagen'], []],
        ['Rhein Auto Haus', 'Cologne', 'Germany', ['Volkswagen', 'Ford', 'Tesla'], []],
        // newly opened: contracts signed, nothing in stock yet
        ['Great Lakes Motors', 'Cleveland', 'United States', ['Honda', 'Ford'], ['Honda', 'Ford']],
    ];

    /** dealer, brand, model, count, price in USD: fixed rows so the demo always has these cases */
    private const FIXED_STOCK = [
        // Corolla: five fixed dealers with five prices (the random stock fill brings it to seven): "where is it cheapest"
        ['Bayside Auto Group', 'Toyota', 'Corolla', 6, 23_900],
        ['Lone Star Motors', 'Toyota', 'Corolla', 3, 22_400],
        ['Sunshine Wheels', 'Toyota', 'Corolla', 9, 24_700],
        ['Peachtree Autos', 'Toyota', 'Corolla', 2, 22_950],
        ['Maple Leaf Motors', 'Toyota', 'Corolla', 4, 25_300],
        // sold out, expected again
        ['Bayside Auto Group', 'Tesla', 'Model 3', 0, 39_990],
        ['Liberty Premium Cars', 'BMW', 'X5', 0, 67_500],
        ['Bavaria Premium Automobile', 'Mercedes-Benz', 'EQE', 0, 74_900],
        ['Windy City Auto', 'Honda', 'Civic', 0, 24_300],
    ];

    public function run(): void
    {
        mt_srand(2026);

        $manufacturers = [];
        $cars = [];
        $basePrice = [];

        $carIndex = 0;

        foreach (self::CATALOG as $brand => $models) {
            $manufacturers[$brand] = Manufacturer::create(['name' => $brand]);

            foreach ($models as [$model, $size, $engine, $color, $usd]) {
                $car = $manufacturers[$brand]->cars()->forceCreate([
                    'name' => $model,
                    'size' => $size,
                    'color' => $color,
                    'engine_type' => $engine,
                    // Shuffled creation days so "newest first" differs from the name order; the minutes keep
                    // every car distinct. No mt_rand() here, which would shift the seeded prices and counts.
                    'created_at' => now()->subDays(($carIndex * 17) % 60)->subMinutes($carIndex++),
                ]);
                $cars[$brand][] = $car;
                $basePrice[$car->id] = $usd * 100;
            }
        }

        foreach (self::DEALERS as $i => [$name, $city, $country, $brands, $unstocked]) {
            $dealer = Dealer::create([
                'name' => $name,
                'city' => $city,
                'country' => $country,
                'employees_count' => 12 + (($i * 17) % 90),
            ]);

            $dealer->manufacturers()->attach(array_map(fn (string $b) => $manufacturers[$b]->id, $brands));

            foreach (array_diff($brands, $unstocked) as $brand) {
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

        foreach (self::FIXED_STOCK as [$dealerName, $brand, $model, $count, $usd]) {
            Stock::updateOrCreate(
                [
                    /** @see Dealer::$name */
                    'dealer_id' => Dealer::where('name', $dealerName)->value('id'),
                    /** @see Car::$name */
                    'car_id' => $manufacturers[$brand]->cars()->where('name', $model)->value('id'),
                ],
                ['count' => $count, 'price_cents' => $usd * 100],
            );
        }
    }
}
