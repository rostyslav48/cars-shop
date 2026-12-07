<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\Dealer;
use App\Models\Manufacturer;
use App\Models\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DealerTest extends TestCase
{
    use RefreshDatabase;

    private function dealer(string $name, array $attrs = []): Dealer
    {
        return Dealer::factory()->create(['name' => $name] + $attrs);
    }

    private function stock(Car $car, Dealer $dealer, int $count, int $price): Stock
    {
        return Stock::factory()->create(['car_id' => $car->id, 'dealer_id' => $dealer->id, 'count' => $count, 'price_cents' => $price]);
    }

    private function names(string $url): array
    {
        return array_column($this->getJson($url)->assertOk()->json('data'), 'name');
    }

    public function test_list_shape_default_sort_and_pagination(): void
    {
        $a = $this->dealer('Beta', ['city' => 'Kyiv', 'country' => 'Ukraine', 'employees_count' => 7]);
        $this->dealer('Alpha');
        $this->dealer('Gamma');
        $this->stock(Car::factory()->create(), $a, 0, 500);

        $this->getJson('/api/dealers')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'city', 'country', 'employees_count', 'cars_count', 'min_price_cents', 'stock_count']], 'links', 'meta'])
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('data.0.name', 'Alpha')
            ->assertJsonPath('data.0.cars_count', 0)
            ->assertJsonPath('data.0.min_price_cents', null)
            ->assertJsonPath('data.1.name', 'Beta')
            ->assertJsonPath('data.1.city', 'Kyiv')
            ->assertJsonPath('data.1.employees_count', 7)
            ->assertJsonPath('data.1.cars_count', 1)
            ->assertJsonPath('data.1.min_price_cents', 500)
            ->assertJsonPath('data.0.stock_count', 0)
            ->assertJsonPath('data.1.stock_count', 0);

        $this->assertSame(['Gamma', 'Beta', 'Alpha'], $this->names('/api/dealers?sort=-name'));
        $this->getJson('/api/dealers?per_page=2&page=2')->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 3);
    }

    public function test_simple_filters_and_sorts(): void
    {
        $toyota = Manufacturer::factory()->create();
        $a = $this->dealer('Alpha Cars', ['city' => 'Kyiv', 'country' => 'Ukraine', 'employees_count' => 30]);
        $b = $this->dealer('Beta Cars', ['city' => 'Lviv', 'country' => 'Ukraine', 'employees_count' => 10]);
        $c = $this->dealer('100%_Motors', ['city' => 'Berlin', 'country' => 'Germany', 'employees_count' => 20]);
        $b->manufacturers()->attach($toyota->id);

        $this->assertSame(['Alpha Cars', 'Beta Cars'], $this->names('/api/dealers?search=cars'));
        $this->assertSame(['100%_Motors'], $this->names('/api/dealers?search=%25_'));
        $this->assertSame(['Alpha Cars', 'Beta Cars'], $this->names('/api/dealers?country=Ukraine'));
        $this->assertSame(['Beta Cars'], $this->names('/api/dealers?city=Lviv'));
        $this->assertSame([], $this->names('/api/dealers?country=Germany&city=Lviv'));
        $this->assertSame(['Beta Cars'], $this->names("/api/dealers?manufacturer_id={$toyota->id}"));
        $this->assertSame(['Beta Cars'], $this->names("/api/dealers?manufacturer_id={$toyota->id}&country=Ukraine&search=beta"));

        $this->assertSame(['Berlin', 'Kyiv', 'Lviv'], array_column($this->getJson('/api/dealers?sort=city')->json('data'), 'city'));
        $this->assertSame(['Germany', 'Ukraine', 'Ukraine'], array_column($this->getJson('/api/dealers?sort=country')->json('data'), 'country'));
        $this->assertSame(['Ukraine', 'Ukraine', 'Germany'], array_column($this->getJson('/api/dealers?sort=-country')->json('data'), 'country'));
        $this->assertSame(['Beta Cars', '100%_Motors', 'Alpha Cars'], $this->names('/api/dealers?sort=employees_count'));
        $this->assertSame(['Alpha Cars', '100%_Motors', 'Beta Cars'], $this->names('/api/dealers?sort=-employees_count'));
        $this->assertNotNull($c);
    }

    public function test_cars_min_max_and_sort_by_cars_count(): void
    {
        $a = $this->dealer('A');
        $b = $this->dealer('B');
        $c = $this->dealer('C');
        foreach (range(1, 3) as $i) {
            $this->stock(Car::factory()->create(), $a, $i - 1, 100); // count 0 rows still count
        }
        $this->stock(Car::factory()->create(), $b, 5, 100);

        $this->assertSame(['A'], $this->names('/api/dealers?cars_min=2'));
        $this->assertSame(['B', 'C'], $this->names('/api/dealers?cars_max=1'));
        $this->assertSame(['B'], $this->names('/api/dealers?cars_min=1&cars_max=1'));
        $this->assertSame(['C'], $this->names('/api/dealers?cars_max=0'));
        $this->assertSame(['C', 'B', 'A'], $this->names('/api/dealers?sort=cars_count'));
        $this->assertSame(['A', 'B', 'C'], $this->names('/api/dealers?sort=-cars_count'));
        $this->getJson('/api/dealers?cars_min=2')->assertJsonPath('data.0.cars_count', 3);
        $this->assertNotNull($c);
    }

    public function test_car_filters_alone(): void
    {
        $red = Car::factory()->create(['color' => 'RED', 'size' => 'S', 'engine_type' => 'petrol']);
        $blue = Car::factory()->create(['color' => 'BLU', 'size' => 'L', 'engine_type' => 'diesel']);
        $a = $this->dealer('A');
        $b = $this->dealer('B');
        $this->dealer('C');
        $this->stock($red, $a, 2, 1000);
        $this->stock($blue, $b, 0, 3000);

        $this->assertSame(['A'], $this->names("/api/dealers?car_id={$red->id}"));
        $this->assertSame(['B'], $this->names("/api/dealers?car_id={$blue->id}"));
        $this->assertSame(['A'], $this->names('/api/dealers?car_size=S'));
        $this->assertSame(['B'], $this->names('/api/dealers?car_color=BLU'));
        $this->assertSame(['B'], $this->names('/api/dealers?car_engine_type=diesel'));
        $this->assertSame(['A'], $this->names('/api/dealers?in_stock=1'));
        $this->assertSame(['A', 'B', 'C'], $this->names('/api/dealers?in_stock=0'));
        $this->assertSame(['A'], $this->names('/api/dealers?price_max_cents=1000'));
        $this->assertSame(['B'], $this->names('/api/dealers?price_min_cents=2000'));
        $this->assertSame(['A'], $this->names("/api/dealers?car_id={$red->id}&car_color=RED&car_size=S&in_stock=1&price_min_cents=1000&price_max_cents=1000"));
    }

    public function test_car_filters_must_match_one_and_the_same_row(): void
    {
        $x = Car::factory()->create(['color' => 'RED', 'size' => 'S', 'engine_type' => 'petrol']);
        $y = Car::factory()->create(['color' => 'BLU', 'size' => 'L', 'engine_type' => 'diesel']);
        $d = $this->dealer('D');
        $this->stock($x, $d, 0, 5000);   // sold out, expensive
        $this->stock($y, $d, 3, 1000);   // in stock, cheap

        $this->assertSame(['D'], $this->names("/api/dealers?car_id={$x->id}"));
        $this->assertSame([], $this->names("/api/dealers?car_id={$x->id}&in_stock=1"));
        $this->assertSame([], $this->names('/api/dealers?car_color=RED&price_max_cents=2000'));
        $this->assertSame([], $this->names('/api/dealers?car_color=RED&in_stock=1'));
        $this->assertSame([], $this->names('/api/dealers?car_size=S&car_engine_type=diesel'));
        $this->assertSame(['D'], $this->names('/api/dealers?car_color=BLU&price_max_cents=2000&in_stock=1'));
        $this->assertSame([], $this->names("/api/dealers?car_id={$y->id}&car_color=RED"));
    }

    public function test_min_price_and_price_sort(): void
    {
        $car = Car::factory()->create(['color' => 'RED']);
        $other = Car::factory()->create(['color' => 'BLU']);
        $a = $this->dealer('A');
        $b = $this->dealer('B');
        $c = $this->dealer('C');
        $this->dealer('NoStock');
        $this->stock($car, $a, 1, 3000);
        $this->stock($other, $a, 1, 900);
        $this->stock($car, $b, 1, 2000);
        $this->stock($other, $c, 1, 1500);

        $prices = fn (string $q) => array_column($this->getJson("/api/dealers?{$q}")->assertOk()->json('data'), 'min_price_cents', 'name');

        $this->assertSame(['A' => 900, 'B' => 2000, 'C' => 1500, 'NoStock' => null], $prices(''));
        $this->assertSame(['A' => 3000, 'B' => 2000], $prices("car_id={$car->id}"));
        $this->assertSame(['A' => 3000, 'B' => 2000], $prices('car_color=RED'));
        $this->assertSame(['A' => 900], $prices('price_max_cents=1000'));

        $this->assertSame(['A', 'C', 'B', 'NoStock'], $this->names('/api/dealers?sort=price'));
        $this->assertSame(['B', 'C', 'A', 'NoStock'], $this->names('/api/dealers?sort=-price'));
        $this->assertSame(['B', 'A'], $this->names("/api/dealers?car_id={$car->id}&sort=price"));
        $this->assertNotNull($c);
    }

    public function test_cars_count_ignores_car_filters(): void
    {
        $d = $this->dealer('D');
        $this->stock(Car::factory()->create(['color' => 'RED']), $d, 1, 100);
        $this->stock(Car::factory()->create(['color' => 'BLU']), $d, 1, 200);

        $this->getJson('/api/dealers?car_color=RED')->assertJsonPath('data.0.cars_count', 2)->assertJsonPath('data.0.min_price_cents', 100);
    }

    public function test_stock_count_sums_the_matching_rows(): void
    {
        $red = Car::factory()->create(['color' => 'RED', 'size' => 'S']);
        $blue = Car::factory()->create(['color' => 'BLU', 'size' => 'L']);
        $a = $this->dealer('A');
        $b = $this->dealer('B');
        $this->dealer('NoStock');
        $this->stock($red, $a, 3, 1000);
        $this->stock($blue, $a, 4, 3000);
        $this->stock($red, $b, 0, 500);
        $this->stock($blue, $b, 2, 2500);

        $counts = fn (string $q) => array_column($this->getJson("/api/dealers?{$q}")->assertOk()->json('data'), 'stock_count', 'name');

        $this->assertSame(['A' => 7, 'B' => 2, 'NoStock' => 0], $counts(''));
        $this->assertSame(['A' => 3, 'B' => 0], $counts("car_id={$red->id}"));
        $this->assertSame(['A' => 4, 'B' => 2], $counts("car_id={$blue->id}"));
        $this->assertSame(['A' => 3, 'B' => 0], $counts('car_color=RED'));
        $this->assertSame(['A' => 3, 'B' => 2], $counts('price_max_cents=2500'));
        // One row has to match every car filter: B's red row is sold out, its blue row is not red.
        $this->assertSame(['A' => 3], $counts('car_color=RED&in_stock=1'));
        $this->assertSame(['A' => 4, 'B' => 2], $counts('car_size=L&in_stock=1'));
        // cars_count stays unfiltered.
        $this->getJson("/api/dealers?car_id={$red->id}")->assertJsonPath('data.1.cars_count', 2);
    }

    public function test_sort_by_stock_count_with_ties(): void
    {
        $car = Car::factory()->create(['color' => 'RED']);
        $other = Car::factory()->create(['color' => 'BLU']);
        $five = $this->dealer('Five');
        $zeroCheap = $this->dealer('Zero Cheap');
        $zeroDear = $this->dealer('Zero Dear');
        $twoB = $this->dealer('Two B');
        $twoA = $this->dealer('Two A');
        $twoCheap = $this->dealer('Two Cheap');
        $this->dealer('NoStock');
        $this->stock($car, $five, 5, 4000);
        $this->stock($car, $zeroCheap, 0, 1000);
        $this->stock($car, $zeroDear, 0, 9000);
        $this->stock($car, $twoB, 2, 3000);
        $this->stock($car, $twoA, 2, 3000);
        $this->stock($car, $twoCheap, 2, 2000);
        $this->stock($other, $zeroDear, 10, 100);

        $this->assertSame(
            ['Five', 'Two Cheap', 'Two A', 'Two B', 'Zero Cheap', 'Zero Dear'],
            $this->names("/api/dealers?car_id={$car->id}&sort=-stock_count"),
        );
        $this->assertSame(
            ['Zero Cheap', 'Zero Dear', 'Two Cheap', 'Two A', 'Two B', 'Five'],
            $this->names("/api/dealers?car_id={$car->id}&sort=stock_count"),
        );
        // Without car filters: all rows; equal sums tie on price, then dealers without stock (null price) last.
        $this->assertSame(
            ['Zero Dear', 'Five', 'Two Cheap', 'Two A', 'Two B', 'Zero Cheap', 'NoStock'],
            $this->names('/api/dealers?sort=-stock_count'),
        );
        // Combined with other filters and paged: stable, no duplicates or gaps.
        $paged = array_merge(...array_map(
            fn (int $p) => $this->names("/api/dealers?car_color=RED&search=o&sort=-stock_count&per_page=2&page={$p}"),
            [1, 2, 3],
        ));
        $this->assertSame(['Two Cheap', 'Two A', 'Two B', 'Zero Cheap', 'Zero Dear'], $paged);
        $this->assertSame(['Five', 'Two Cheap', 'Two A'], $this->names('/api/dealers?in_stock=1&car_color=RED&sort=-stock_count&per_page=3'));
    }

    public function test_list_has_no_n_plus_one(): void
    {
        foreach (range(1, 10) as $i) {
            $this->stock(Car::factory()->create(), Dealer::factory()->create(), 1, 100 * $i);
        }

        DB::enableQueryLog();
        $this->getJson('/api/dealers?per_page=50')->assertOk()->assertJsonCount(10, 'data');
        $this->assertLessThanOrEqual(4, count(DB::getQueryLog()));
    }

    public function test_list_validates_query_params(): void
    {
        foreach ([
            'sort=employees' => 'sort',
            'sort=stock' => 'sort',
            'sort=--stock_count' => 'sort',
            'per_page=101' => 'per_page',
            'per_page=0' => 'per_page',
            'page=0' => 'page',
            'manufacturer_id=999' => 'manufacturer_id',
            'manufacturer_id=abc' => 'manufacturer_id',
            'car_id=999' => 'car_id',
            'car_size=XL' => 'car_size',
            'car_color=PINK' => 'car_color',
            'car_engine_type=steam' => 'car_engine_type',
            'in_stock=maybe' => 'in_stock',
            'cars_min=-1' => 'cars_min',
            'cars_max=1.5' => 'cars_max',
            'cars_min=5&cars_max=2' => 'cars_max',
            'price_min_cents=-1' => 'price_min_cents',
            'price_max_cents=1.5' => 'price_max_cents',
            'price_min_cents=500&price_max_cents=100' => 'price_max_cents',
        ] as $query => $field) {
            $this->getJson("/api/dealers?{$query}")->assertStatus(422)->assertJsonValidationErrors($field);
        }
    }

    public function test_search_accepts_a_falsy_string(): void
    {
        $this->dealer('Motors 0');
        $this->dealer('Other');

        $this->assertSame(['Motors 0'], $this->names('/api/dealers?search=0'));
        $this->assertSame(['Motors 0'], array_column($this->getJson('/api/dealers/options?search=0')->json('data'), 'name'));
    }

    public function test_country_and_city_accept_a_falsy_string(): void
    {
        $this->dealer('Zero', ['country' => '0', 'city' => '0']);
        $this->dealer('Other', ['country' => 'Canada', 'city' => 'Toronto']);

        $this->assertSame(['Zero'], $this->names('/api/dealers?country=0'));
        $this->assertSame(['Zero'], $this->names('/api/dealers?city=0'));
        $this->getJson('/api/dealers/locations?country=0')->assertOk()->assertJson(['cities' => ['0']]);
    }

    public function test_locations(): void
    {
        $this->dealer('1', ['city' => 'Kyiv', 'country' => 'Ukraine']);
        $this->dealer('2', ['city' => 'Lviv', 'country' => 'Ukraine']);
        $this->dealer('3', ['city' => 'Kyiv', 'country' => 'Ukraine']);
        $this->dealer('4', ['city' => 'Berlin', 'country' => 'Germany']);

        $this->getJson('/api/dealers/locations')->assertOk()->assertExactJson([
            'countries' => ['Germany', 'Ukraine'],
            'cities' => ['Berlin', 'Kyiv', 'Lviv'],
        ]);
        $this->getJson('/api/dealers/locations?country=Ukraine')->assertExactJson([
            'countries' => ['Germany', 'Ukraine'],
            'cities' => ['Kyiv', 'Lviv'],
        ]);
        $this->getJson('/api/dealers/locations?country=Nowhere')->assertExactJson([
            'countries' => ['Germany', 'Ukraine'],
            'cities' => [],
        ]);
    }

    public function test_options_are_limited_filtered_and_ordered(): void
    {
        foreach (range(1, 25) as $i) {
            $this->dealer(sprintf('Dealer %02d', $i));
        }
        $this->dealer('Zed');

        $res = $this->getJson('/api/dealers/options')->assertOk();
        $res->assertJsonCount(20, 'data')->assertJsonStructure(['data' => [['id', 'name']]]);
        $this->assertSame('Dealer 01', $res->json('data.0.name'));
        $this->assertSame(['Zed'], array_column($this->getJson('/api/dealers/options?search=ze')->json('data'), 'name'));
    }

    public function test_show_create_update_delete_happy_path(): void
    {
        $toyota = Manufacturer::factory()->create(['name' => 'Toyota']);
        $created = $this->postJson('/api/dealers', ['name' => 'Kyiv Motors', 'city' => 'Kyiv', 'country' => 'Ukraine', 'employees_count' => 12])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Kyiv Motors')
            ->assertJsonPath('data.cars_count', 0)
            ->assertJsonPath('data.manufacturers', [])
            ->json('data');
        $id = $created['id'];
        $this->assertDatabaseHas('dealers', ['id' => $id, 'employees_count' => 12]);

        $dealer = Dealer::findOrFail($id);
        $dealer->manufacturers()->attach($toyota->id);
        $car = Car::factory()->create(['manufacturer_id' => $toyota->id]);
        $this->stock($car, $dealer, 0, 100);

        $this->getJson("/api/dealers/{$id}")->assertOk()
            ->assertExactJson(['data' => [
                'id' => $id, 'name' => 'Kyiv Motors', 'city' => 'Kyiv', 'country' => 'Ukraine', 'employees_count' => 12,
                'cars_count' => 1, 'manufacturers' => [['id' => $toyota->id, 'name' => 'Toyota']],
            ]]);

        $this->putJson("/api/dealers/{$id}", ['name' => 'Lviv Motors', 'city' => 'Lviv', 'country' => 'Ukraine', 'employees_count' => 0])
            ->assertOk()->assertJsonPath('data.name', 'Lviv Motors')->assertJsonPath('data.cars_count', 1);
        $this->assertDatabaseHas('dealers', ['id' => $id, 'city' => 'Lviv', 'employees_count' => 0]);

        $this->deleteJson("/api/dealers/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('dealers', ['id' => $id]);
        $this->assertDatabaseCount('car_dealer', 0);
        $this->assertDatabaseCount('dealer_manufacturer', 0);
        $this->assertDatabaseHas('cars', ['id' => $car->id]);
        $this->assertDatabaseHas('manufacturers', ['id' => $toyota->id]);
        $this->getJson("/api/dealers/{$id}")->assertNotFound();
    }

    public function test_create_and_update_validation(): void
    {
        $valid = ['name' => 'X', 'city' => 'Y', 'country' => 'Z', 'employees_count' => 1];
        $dealer = $this->dealer('Existing');

        $this->postJson('/api/dealers', [])->assertStatus(422)->assertJsonValidationErrors(['name', 'city', 'country', 'employees_count']);
        foreach ([
            ['name', str_repeat('a', 101)],
            ['city', str_repeat('a', 101)],
            ['country', str_repeat('a', 101)],
            ['employees_count', -1],
            ['employees_count', 'many'],
            ['employees_count', 1_000_001],
        ] as [$field, $value]) {
            $this->postJson('/api/dealers', [$field => $value] + $valid)->assertStatus(422)->assertJsonValidationErrors($field);
            $this->putJson("/api/dealers/{$dealer->id}", [$field => $value] + $valid)->assertStatus(422)->assertJsonValidationErrors($field);
        }
        $this->putJson("/api/dealers/{$dealer->id}", [])->assertStatus(422);
        $this->putJson('/api/dealers/999', $valid)->assertNotFound();
        $this->postJson('/api/dealers', ['name' => 'Existing'] + $valid)->assertCreated(); // names are not unique
    }

    public function test_link_manufacturer(): void
    {
        $dealer = $this->dealer('D');
        $m = Manufacturer::factory()->create(['name' => 'Audi']);

        $this->postJson("/api/dealers/{$dealer->id}/manufacturers", ['manufacturer_id' => $m->id])
            ->assertCreated()
            ->assertExactJson(['data' => ['id' => $m->id, 'name' => 'Audi']]);
        $this->assertDatabaseHas('dealer_manufacturer', ['dealer_id' => $dealer->id, 'manufacturer_id' => $m->id]);

        $this->postJson("/api/dealers/{$dealer->id}/manufacturers", ['manufacturer_id' => $m->id])
            ->assertStatus(422)->assertJsonValidationErrors('manufacturer_id');
        $this->postJson("/api/dealers/{$dealer->id}/manufacturers", ['manufacturer_id' => 999])
            ->assertStatus(422)->assertJsonValidationErrors('manufacturer_id');
        $this->postJson("/api/dealers/{$dealer->id}/manufacturers", [])->assertStatus(422)->assertJsonValidationErrors('manufacturer_id');
        $this->postJson('/api/dealers/999/manufacturers', ['manufacturer_id' => $m->id])->assertNotFound();

        $other = $this->dealer('Other');
        $this->postJson("/api/dealers/{$other->id}/manufacturers", ['manufacturer_id' => $m->id])->assertCreated();
        $this->getJson("/api/dealers/{$dealer->id}")->assertJsonPath('data.manufacturers.0.name', 'Audi');
    }

    public function test_unlink_manufacturer_and_grouped_409(): void
    {
        $m = Manufacturer::factory()->create();
        $other = Manufacturer::factory()->create();
        $dealer = $this->dealer('Alpha Motors');
        $elsewhere = $this->dealer('Zeta Motors');
        foreach ([$dealer, $elsewhere] as $d) {
            $d->manufacturers()->attach([$m->id, $other->id]);
        }
        $car = Car::factory()->create(['manufacturer_id' => $m->id, 'name' => 'A', 'size' => 'S', 'color' => 'RED', 'engine_type' => 'petrol']);
        $otherCar = Car::factory()->create(['manufacturer_id' => $other->id]);
        $row = $this->stock($car, $dealer, 0, 2_600_000);
        $this->stock($car, $elsewhere, 4, 100);
        $this->stock($otherCar, $dealer, 1, 100);

        $this->deleteJson("/api/dealers/{$dealer->id}/manufacturers/{$m->id}")
            ->assertStatus(409)
            ->assertExactJson([
                'message' => 'This dealer has cars of this manufacturer in stock. Remove the stock first.',
                'blocking' => [[
                    'dealer' => ['id' => $dealer->id, 'name' => 'Alpha Motors'],
                    'stock' => [['id' => $row->id, 'count' => 0, 'price_cents' => 2_600_000, 'car' => ['id' => $car->id, 'name' => 'A', 'size' => 'S', 'color' => 'RED', 'engine_type' => 'petrol']]],
                ]],
            ]);
        $this->assertDatabaseHas('dealer_manufacturer', ['dealer_id' => $dealer->id, 'manufacturer_id' => $m->id]);

        $row->delete();
        $this->deleteJson("/api/dealers/{$dealer->id}/manufacturers/{$m->id}")->assertNoContent();
        $this->assertDatabaseMissing('dealer_manufacturer', ['dealer_id' => $dealer->id, 'manufacturer_id' => $m->id]);
        $this->assertDatabaseHas('dealer_manufacturer', ['dealer_id' => $elsewhere->id, 'manufacturer_id' => $m->id]);
        $this->assertDatabaseHas('dealer_manufacturer', ['dealer_id' => $dealer->id, 'manufacturer_id' => $other->id]);

        $this->deleteJson("/api/dealers/{$dealer->id}/manufacturers/{$m->id}")->assertNotFound();
        $this->deleteJson("/api/dealers/999/manufacturers/{$m->id}")->assertNotFound();
    }
}
