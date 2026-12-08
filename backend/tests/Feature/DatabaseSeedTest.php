<?php

namespace Tests\Feature;

use App\Modules\Car\Models\Car;
use App\Modules\Car\Models\CarColor;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Manufacturer\Models\Manufacturer;
use App\Modules\Stock\Models\Stock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_and_seeder_run(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, Manufacturer::count());
        $this->assertSame(40, Car::count());
        $this->assertSame(15, Dealer::count());
        $this->assertGreaterThan(0, Stock::count());
        $this->assertInstanceOf(CarColor::class, Car::first()->color);
    }

    public function test_stock_only_for_brands_the_dealer_is_linked_to(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (Stock::with('car', 'dealer.manufacturers')->get() as $row) {
            $this->assertTrue(
                $row->dealer->manufacturers->contains('id', $row->car->manufacturer_id),
            );
        }
    }

    public function test_seed_covers_the_demo_cases(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertEqualsCanonicalizing(['United States', 'Canada', 'Germany'], Dealer::distinct()->pluck('country')->all());
        $this->assertCount(3, Car::distinct()->pluck('size'));
        $this->assertCount(4, Car::distinct()->pluck('engine_type'));
        $this->assertGreaterThanOrEqual(8, Car::distinct()->pluck('color')->count());

        $this->assertTrue(Dealer::doesntHave('stock')->exists());
        $this->assertGreaterThanOrEqual(4, Stock::where('count', 0)->count());

        $corolla = Car::where('name', 'Corolla')->firstOrFail();
        $this->assertGreaterThanOrEqual(3, Stock::where('car_id', $corolla->id)->distinct()->count('price_cents'));

        $unstocked = Dealer::with('manufacturers')->get()->filter(
            fn (Dealer $d) => $d->manufacturers->contains(
                fn ($m) => ! Stock::where('dealer_id', $d->id)->whereIn('car_id', $m->cars()->select('id'))->exists(),
            ),
        );
        $this->assertTrue($unstocked->isNotEmpty());
    }

    public function test_seeded_cars_have_distinct_creation_times(): void
    {
        $this->seed(DatabaseSeeder::class);

        // B19: "newest first" must not fall back to the name order.
        /** @see Car::$created_at */
        $this->assertSame(Car::count(), Car::distinct()->count('created_at'));
        /**
         * @see Car::$created_at
         * @see Car::$name
         */
        $this->assertNotSame(Car::orderByDesc('created_at')->pluck('name')->all(), Car::orderBy('name')->pluck('name')->all());
    }

    public function test_car_in_stock_cannot_be_deleted(): void
    {
        $stock = Stock::factory()->create()->load('car');

        $this->expectException(QueryException::class);
        $stock->car->delete();
    }

    public function test_api_responds_with_cors_for_the_frontend_origin(): void
    {
        $this->withHeaders(['Origin' => 'http://localhost:5174'])
            ->get('/up')
            ->assertOk();

        $this->withHeaders([
            'Origin' => 'http://localhost:5174',
            'Access-Control-Request-Method' => 'GET',
        ])->options('/api/anything')
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5174');
    }
}
