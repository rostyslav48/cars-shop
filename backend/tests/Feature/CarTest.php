<?php

namespace Tests\Feature;

use App\Modules\Car\Models\Car;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Manufacturer\Models\Manufacturer;
use App\Modules\Stock\Models\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CarTest extends TestCase
{
    use RefreshDatabase;

    private function car(string $name, array $attrs = []): Car
    {
        return Car::factory()->create(['name' => $name] + $attrs);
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
        $m = Manufacturer::factory()->create(['name' => 'Toyota']);
        $this->car('Corolla', ['manufacturer_id' => $m->id, 'size' => 'M', 'color' => 'RED', 'engine_type' => 'petrol']);
        $this->car('Aygo', ['manufacturer_id' => $m->id]);
        $this->car('Yaris', ['manufacturer_id' => $m->id]);

        $this->getJson('/api/cars')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'size', 'color', 'engine_type', 'manufacturer' => ['id', 'name'], 'dealers_count', 'min_price_cents', 'stock_count']], 'current_page', 'last_page', 'per_page', 'total'])
            ->assertJsonPath('per_page', 20)
            ->assertJsonPath('data.0.name', 'Aygo')
            ->assertJsonPath('data.1.manufacturer.name', 'Toyota')
            ->assertJsonPath('data.1.size', 'M')
            ->assertJsonPath('data.1.dealers_count', 0)
            ->assertJsonPath('data.1.min_price_cents', null)
            ->assertJsonPath('data.1.stock_count', 0);

        $this->assertSame(['Yaris', 'Corolla', 'Aygo'], $this->names('/api/cars?sort=-name'));
        $this->getJson('/api/cars?per_page=2&page=2')->assertJsonCount(1, 'data')->assertJsonPath('total', 3);
    }

    public function test_sort_by_created_at(): void
    {
        $old = $this->car('Old', ['created_at' => now()->subDays(2)]);
        $this->car('New', ['created_at' => now()]);

        $this->assertSame(['Old', 'New'], $this->names('/api/cars?sort=created_at'));
        $this->assertSame(['New', 'Old'], $this->names('/api/cars?sort=-created_at'));
        $this->assertNotNull($old);
    }

    public function test_simple_filters_alone_and_combined(): void
    {
        $toyota = Manufacturer::factory()->create();
        $audi = Manufacturer::factory()->create();
        $this->car('Corolla Cross', ['manufacturer_id' => $toyota->id, 'size' => 'M', 'color' => 'RED', 'engine_type' => 'petrol']);
        $this->car('Corolla', ['manufacturer_id' => $toyota->id, 'size' => 'S', 'color' => 'BLK', 'engine_type' => 'hybrid']);
        $this->car('A4', ['manufacturer_id' => $audi->id, 'size' => 'M', 'color' => 'RED', 'engine_type' => 'diesel']);
        $this->car('100%_Car', ['manufacturer_id' => $audi->id, 'size' => 'L', 'color' => 'BLK', 'engine_type' => 'electric']);

        $this->assertSame(['Corolla', 'Corolla Cross'], $this->names('/api/cars?search=corolla'));
        $this->assertSame(['100%_Car'], $this->names('/api/cars?search=%25_'));
        $this->assertSame(['Corolla', 'Corolla Cross'], $this->names("/api/cars?manufacturer_id={$toyota->id}"));
        $this->assertSame(['A4', 'Corolla Cross'], $this->names('/api/cars?size=M'));
        $this->assertSame(['100%_Car', 'Corolla'], $this->names('/api/cars?color=BLK'));
        $this->assertSame(['Corolla'], $this->names('/api/cars?engine_type=hybrid'));
        $this->assertSame(['A4'], $this->names("/api/cars?manufacturer_id={$audi->id}&size=M&color=RED"));
        $this->assertSame([], $this->names("/api/cars?manufacturer_id={$audi->id}&engine_type=petrol"));
    }

    public function test_stock_filters_alone(): void
    {
        $a = Dealer::factory()->create();
        $b = Dealer::factory()->create();
        $cheap = $this->car('Cheap');
        $dear = $this->car('Dear');
        $this->car('Nowhere');
        $this->stock($cheap, $a, 3, 100);
        $this->stock($dear, $a, 0, 900);
        $this->stock($dear, $b, 2, 800);

        $this->assertSame(['Cheap', 'Dear'], $this->names("/api/cars?dealer_id={$a->id}"));
        $this->assertSame(['Dear'], $this->names("/api/cars?dealer_id={$b->id}"));
        $this->assertSame(['Cheap', 'Dear'], $this->names('/api/cars?in_stock=1'));
        $this->assertSame(['Cheap', 'Dear', 'Nowhere'], $this->names('/api/cars?in_stock=0'));
        $this->assertSame(['Dear'], $this->names('/api/cars?price_min_cents=500'));
        $this->assertSame(['Cheap'], $this->names('/api/cars?price_max_cents=100'));
        $this->assertSame(['Dear'], $this->names('/api/cars?price_min_cents=800&price_max_cents=900'));
    }

    public function test_stock_filters_must_match_one_and_the_same_row(): void
    {
        $a = Dealer::factory()->create();
        $b = Dealer::factory()->create();
        $car = $this->car('Split');
        $this->stock($car, $a, 5, 100);
        $this->stock($car, $b, 0, 5);

        // B only holds count=0, so it is not "in stock at B".
        $this->assertSame([], $this->names("/api/cars?dealer_id={$b->id}&in_stock=1"));
        $this->assertSame(['Split'], $this->names("/api/cars?dealer_id={$a->id}&in_stock=1"));
        // The in-stock row costs 100, the cheap row (5) has count 0.
        $this->assertSame([], $this->names('/api/cars?in_stock=1&price_max_cents=50'));
        $this->assertSame(['Split'], $this->names('/api/cars?in_stock=1&price_max_cents=100'));
        $this->assertSame(['Split'], $this->names('/api/cars?price_max_cents=50'));
        // dealer A's row costs 100, not 5.
        $this->assertSame([], $this->names("/api/cars?dealer_id={$a->id}&price_max_cents=50"));
        $this->assertSame(['Split'], $this->names("/api/cars?dealer_id={$b->id}&price_max_cents=50"));
    }

    public function test_min_price_dealers_count_and_price_sort(): void
    {
        $a = Dealer::factory()->create();
        $b = Dealer::factory()->create();
        $mid = $this->car('Mid');
        $low = $this->car('Low');
        $none1 = $this->car('Aaa None');
        $none2 = $this->car('Zzz None');
        $this->stock($mid, $a, 1, 500);
        $this->stock($mid, $b, 0, 400);
        $this->stock($low, $a, 2, 100);

        $this->assertSame(['Low', 'Mid', 'Aaa None', 'Zzz None'], $this->names('/api/cars?sort=price'));
        $this->assertSame(['Mid', 'Low', 'Aaa None', 'Zzz None'], $this->names('/api/cars?sort=-price'));

        $rows = collect($this->getJson('/api/cars?sort=price')->json('data'))->keyBy('name');
        $this->assertSame(400, $rows['Mid']['min_price_cents']);
        $this->assertSame(2, $rows['Mid']['dealers_count']);
        $this->assertSame(100, $rows['Low']['min_price_cents']);
        $this->assertNull($rows['Aaa None']['min_price_cents']);
        $this->assertSame(0, $rows['Aaa None']['dealers_count']);

        // min price only over matching rows; dealers_count stays unfiltered.
        $filtered = collect($this->getJson('/api/cars?in_stock=1&sort=price')->json('data'))->keyBy('name');
        $this->assertSame(500, $filtered['Mid']['min_price_cents']);
        $this->assertSame(2, $filtered['Mid']['dealers_count']);
        $this->assertCount(2, $filtered);
        $this->assertNotNull($none1);
        $this->assertNotNull($none2);
    }

    public function test_stock_count_sums_all_rows_regardless_of_filters(): void
    {
        $a = Dealer::factory()->create();
        $b = Dealer::factory()->create();
        $this->stock($this->car('Mixed'), $a, 3, 100);
        /** @see Car::$name */
        $this->stock(Car::where('name', 'Mixed')->first(), $b, 4, 900);
        $soldOut = $this->car('Sold Out');
        $this->stock($soldOut, $a, 0, 100);
        $this->stock($soldOut, $b, 0, 200);
        $this->car('No Rows');

        $counts = fn (string $q) => array_column($this->getJson("/api/cars?{$q}")->assertOk()->json('data'), 'stock_count', 'name');
        $dealers = array_column($this->getJson('/api/cars')->json('data'), 'dealers_count', 'name');

        $this->assertSame(['Mixed' => 7, 'No Rows' => 0, 'Sold Out' => 0], $counts(''));
        $this->assertSame(['Mixed' => 2, 'No Rows' => 0, 'Sold Out' => 2], $dealers);
        // Filters narrow the list, not the sum.
        $this->assertSame(['Mixed' => 7], $counts("dealer_id={$a->id}&price_max_cents=100&in_stock=1"));
        $this->assertSame(['Mixed' => 7, 'Sold Out' => 0], $counts("dealer_id={$b->id}"));
    }

    public function test_list_has_no_n_plus_one(): void
    {
        $dealer = Dealer::factory()->create();
        foreach (range(1, 10) as $i) {
            $this->stock(Car::factory()->create(), $dealer, 1, 100 * $i);
        }

        DB::enableQueryLog();
        $this->getJson('/api/cars?per_page=50')->assertOk()->assertJsonCount(10, 'data');
        $this->assertLessThanOrEqual(4, count(DB::getQueryLog()));
    }

    public function test_list_validates_query_params(): void
    {
        foreach ([
            'sort=color' => 'sort',
            'per_page=101' => 'per_page',
            'per_page=0' => 'per_page',
            'page=0' => 'page',
            'manufacturer_id=999' => 'manufacturer_id',
            'manufacturer_id=abc' => 'manufacturer_id',
            'dealer_id=999' => 'dealer_id',
            'size=XL' => 'size',
            'color=PINK' => 'color',
            'engine_type=steam' => 'engine_type',
            'in_stock=maybe' => 'in_stock',
            'price_min_cents=-1' => 'price_min_cents',
            'price_max_cents=1.5' => 'price_max_cents',
            'price_min_cents=500&price_max_cents=100' => 'price_max_cents',
        ] as $query => $field) {
            $this->getJson("/api/cars?{$query}")->assertStatus(422)->assertJsonValidationErrors($field);
        }
    }

    public function test_show_create_update_delete_happy_path(): void
    {
        $m = Manufacturer::factory()->create(['name' => 'Mazda']);

        $id = $this->postJson('/api/cars', ['manufacturer_id' => $m->id, 'name' => 'MX-5', 'size' => 'S', 'color' => 'RED', 'engine_type' => 'petrol'])
            ->assertCreated()
            ->assertJsonPath('name', 'MX-5')
            ->assertJsonPath('manufacturer.name', 'Mazda')
            ->json('id');

        $shown = $this->getJson("/api/cars/{$id}")->assertOk()->assertJsonPath('color', 'RED')->assertJsonPath('manufacturer.id', $m->id);
        $this->assertSame(['id', 'name', 'size', 'color', 'engine_type', 'manufacturer'], array_keys($shown->json()));
        $this->assertSame(['id', 'name'], array_keys($shown->json('manufacturer')));
        $this->getJson('/api/cars/9999')->assertNotFound();

        $this->putJson("/api/cars/{$id}", ['name' => 'MX-5 RF', 'size' => 'M', 'color' => 'BLK', 'engine_type' => 'hybrid'])
            ->assertOk()
            ->assertJsonPath('name', 'MX-5 RF')
            ->assertJsonPath('size', 'M')
            ->assertJsonPath('engine_type', 'hybrid');

        $this->deleteJson("/api/cars/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('cars', ['id' => $id]);
    }

    public function test_create_validation_and_duplicate(): void
    {
        $m = Manufacturer::factory()->create();
        $other = Manufacturer::factory()->create();
        $body = ['manufacturer_id' => $m->id, 'name' => 'MX-5', 'size' => 'S', 'color' => 'RED', 'engine_type' => 'petrol'];

        $this->postJson('/api/cars', [])->assertStatus(422)
            ->assertJsonValidationErrors(['manufacturer_id', 'name', 'size', 'color', 'engine_type']);
        $this->postJson('/api/cars', ['manufacturer_id' => 999] + $body)->assertStatus(422)->assertJsonValidationErrors('manufacturer_id');
        $this->postJson('/api/cars', ['name' => str_repeat('a', 101)] + $body)->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/api/cars', ['size' => 'XL'] + $body)->assertStatus(422)->assertJsonValidationErrors('size');

        $this->postJson('/api/cars', $body)->assertCreated();
        $this->postJson('/api/cars', $body)->assertStatus(422)
            ->assertJsonValidationErrors('name')
            ->assertJsonPath('errors.name.0', 'This manufacturer already has a car with this name, colour and engine type.');
        // size is not part of the key; colour, engine and manufacturer are.
        $this->postJson('/api/cars', ['size' => 'L'] + $body)->assertStatus(422);
        $this->postJson('/api/cars', ['color' => 'BLK'] + $body)->assertCreated();
        $this->postJson('/api/cars', ['engine_type' => 'diesel'] + $body)->assertCreated();
        $this->postJson('/api/cars', ['manufacturer_id' => $other->id] + $body)->assertCreated();
    }

    public function test_update_ignores_self_rejects_duplicates_and_keeps_manufacturer(): void
    {
        $m = Manufacturer::factory()->create();
        $other = Manufacturer::factory()->create();
        $car = $this->car('A', ['manufacturer_id' => $m->id, 'color' => 'RED', 'engine_type' => 'petrol', 'size' => 'S']);
        $this->car('B', ['manufacturer_id' => $m->id, 'color' => 'RED', 'engine_type' => 'petrol']);

        $same = ['name' => 'A', 'size' => 'L', 'color' => 'RED', 'engine_type' => 'petrol'];
        $this->putJson("/api/cars/{$car->id}", $same)->assertOk()->assertJsonPath('size', 'L');
        $this->putJson("/api/cars/{$car->id}", ['name' => 'B'] + $same)->assertStatus(422)->assertJsonValidationErrors('name');
        $this->putJson("/api/cars/{$car->id}", [])->assertStatus(422)->assertJsonValidationErrors(['name', 'size', 'color', 'engine_type']);

        $this->putJson("/api/cars/{$car->id}", ['manufacturer_id' => $other->id, 'name' => 'A2'] + $same)
            ->assertOk()
            ->assertJsonPath('manufacturer.id', $m->id);
        $this->assertDatabaseHas('cars', ['id' => $car->id, 'manufacturer_id' => $m->id, 'name' => 'A2']);
    }

    public function test_search_accepts_a_falsy_string(): void
    {
        $this->car('Model 0');
        $this->car('Aygo');

        $this->assertSame(['Model 0'], $this->names('/api/cars?search=0'));
    }

    public function test_delete_is_blocked_while_in_stock(): void
    {
        $dealerA = Dealer::factory()->create(['name' => 'Alpha Motors']);
        $dealerZ = Dealer::factory()->create(['name' => 'Zeta Motors']);
        $car = $this->car('A', ['size' => 'S', 'color' => 'RED', 'engine_type' => 'petrol']);
        $other = $this->car('Other');
        $rowZ = $this->stock($car, $dealerZ, 3, 2_500_000);
        $rowA = $this->stock($car, $dealerA, 0, 2_600_000);
        $this->stock($other, $dealerA, 1, 100);

        $this->deleteJson("/api/cars/{$car->id}")
            ->assertStatus(409)
            ->assertExactJson([
                'message' => 'This car is in stock at dealers. Remove the stock first.',
                'blocking' => [
                    [
                        'dealer' => ['id' => $dealerA->id, 'name' => 'Alpha Motors'],
                        'stock' => [['id' => $rowA->id, 'count' => 0, 'price_cents' => 2_600_000, 'car' => ['id' => $car->id, 'name' => 'A', 'size' => 'S', 'color' => 'RED', 'engine_type' => 'petrol']]],
                    ],
                    [
                        'dealer' => ['id' => $dealerZ->id, 'name' => 'Zeta Motors'],
                        'stock' => [['id' => $rowZ->id, 'count' => 3, 'price_cents' => 2_500_000, 'car' => ['id' => $car->id, 'name' => 'A', 'size' => 'S', 'color' => 'RED', 'engine_type' => 'petrol']]],
                    ],
                ],
            ]);

        $this->assertDatabaseHas('cars', ['id' => $car->id]);
        $this->assertDatabaseCount('car_dealer', 3);

        Stock::whereIn('id', [$rowA->id, $rowZ->id])->delete();
        $this->deleteJson("/api/cars/{$car->id}")->assertNoContent();
    }
}
