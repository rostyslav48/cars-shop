<?php

namespace Tests\Feature;

use App\Modules\Car\Models\Car;
use App\Modules\Dealer\Models\Dealer;
use App\Modules\Manufacturer\Models\Manufacturer;
use App\Modules\Stock\Models\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    /** A dealer already linked to a manufacturer that owns a car. */
    private function setUpLinked(string $carName = 'Corolla'): array
    {
        $maker = Manufacturer::factory()->create();
        $dealer = Dealer::factory()->create();
        $dealer->manufacturers()->attach($maker->id);
        $car = Car::factory()->create(['manufacturer_id' => $maker->id, 'name' => $carName]);

        return [$dealer, $maker, $car];
    }

    private function row(Car $car, Dealer $dealer, int $count = 1, int $price = 1000): Stock
    {
        return Stock::factory()->create(['car_id' => $car->id, 'dealer_id' => $dealer->id, 'count' => $count, 'price_cents' => $price]);
    }

    public function test_list_shape_order_and_pagination(): void
    {
        [$dealer, $maker] = $this->setUpLinked('Zed');
        $b = Car::factory()->create(['manufacturer_id' => $maker->id, 'name' => 'Alpha', 'size' => 'S', 'color' => 'RED', 'engine_type' => 'petrol']);
        $c = Car::factory()->create(['manufacturer_id' => $maker->id, 'name' => 'Beta']);
        /** @see Car::$name */
        $zed = Car::where('name', 'Zed')->first();
        $this->row($zed, $dealer);
        $rowB = $this->row($b, $dealer, 0, 500);
        $this->row($c, $dealer);
        $this->row($c, Dealer::factory()->create());

        $this->getJson("/api/dealers/{$dealer->id}/stock")
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'count', 'price_cents', 'car' => ['id', 'name', 'size', 'color', 'engine_type', 'manufacturer' => ['id', 'name']]]], 'current_page', 'last_page', 'per_page', 'total'])
            ->assertJsonPath('per_page', 20)
            ->assertJsonPath('total', 3)
            ->assertJsonPath('data.0.id', $rowB->id)
            ->assertJsonPath('data.0.count', 0)
            ->assertJsonPath('data.0.price_cents', 500)
            ->assertJsonPath('data.0.car.name', 'Alpha')
            ->assertJsonPath('data.0.car.size', 'S')
            ->assertJsonPath('data.0.car.manufacturer.id', $maker->id)
            ->assertJsonPath('data.1.car.name', 'Beta')
            ->assertJsonPath('data.2.car.name', 'Zed');

        $this->getJson("/api/dealers/{$dealer->id}/stock?per_page=2&page=2")->assertJsonCount(1, 'data');
        $this->getJson("/api/dealers/{$dealer->id}/stock?per_page=101")->assertStatus(422);
        $this->getJson("/api/dealers/{$dealer->id}/stock?search=et")->assertJsonCount(1, 'data')->assertJsonPath('data.0.car.name', 'Beta');
        $this->getJson("/api/dealers/{$dealer->id}/stock?car_id={$zed->id}")->assertJsonCount(1, 'data');
        $this->getJson('/api/dealers/999999/stock')->assertNotFound();
    }

    public function test_create_happy_path_and_zero_count(): void
    {
        [$dealer, $maker, $car] = $this->setUpLinked();

        $created = $this->postJson("/api/dealers/{$dealer->id}/stock", ['car_id' => $car->id, 'count' => 0, 'price_cents' => 4294967295])
            ->assertCreated()
            ->assertJsonPath('count', 0)
            ->assertJsonPath('price_cents', 4294967295)
            ->assertJsonPath('car.id', $car->id)
            ->assertJsonPath('car.manufacturer.id', $maker->id);
        $this->assertEqualsCanonicalizing(['id', 'count', 'price_cents', 'car'], array_keys($created->json()));

        $this->assertDatabaseHas('car_dealer', ['dealer_id' => $dealer->id, 'car_id' => $car->id, 'count' => 0]);
    }

    public function test_create_validation(): void
    {
        [$dealer, , $car] = $this->setUpLinked();
        $url = "/api/dealers/{$dealer->id}/stock";
        $ok = ['car_id' => $car->id, 'count' => 1, 'price_cents' => 100];

        $this->postJson($url, ['car_id' => 999999] + $ok)->assertJsonValidationErrors('car_id');
        $this->postJson($url, ['car_id' => 'x'] + $ok)->assertJsonValidationErrors('car_id');

        $foreign = Car::factory()->create();
        $this->postJson($url, ['car_id' => $foreign->id] + $ok)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['car_id' => 'not linked to the dealer']);

        foreach ([-1, 1.5, 'abc', null, 4294967296] as $bad) {
            $this->postJson($url, ['count' => $bad] + $ok)->assertJsonValidationErrors('count');
            $this->postJson($url, ['price_cents' => $bad] + $ok)->assertJsonValidationErrors('price_cents');
        }
        $this->postJson($url, [])->assertJsonValidationErrors(['car_id', 'count', 'price_cents']);
        $this->postJson('/api/dealers/999999/stock', $ok)->assertNotFound();

        $this->postJson($url, $ok)->assertCreated();
        $this->postJson($url, $ok)->assertStatus(422)->assertJsonValidationErrors(['car_id' => 'already']);
        $this->assertDatabaseCount('car_dealer', 1);
    }

    public function test_responses_return_integers(): void
    {
        [$dealer, , $car] = $this->setUpLinked();

        $data = $this->postJson("/api/dealers/{$dealer->id}/stock", ['car_id' => $car->id, 'count' => '5', 'price_cents' => '700'])
            ->assertCreated()->json();
        $this->assertSame(5, $data['count']);
        $this->assertSame(700, $data['price_cents']);

        $data = $this->patchJson("/api/stock/{$data['id']}", ['count' => '8'])->assertOk()->json();
        $this->assertSame(8, $data['count']);
        $this->assertSame(700, $data['price_cents']);
    }

    public function test_unknown_car_id_gives_a_single_message(): void
    {
        [$dealer] = $this->setUpLinked();

        $errors = $this->postJson("/api/dealers/{$dealer->id}/stock", ['car_id' => 999999, 'count' => 1, 'price_cents' => 1])
            ->assertStatus(422)->json('errors.car_id');
        $this->assertCount(1, $errors);
    }

    public function test_update_with_nothing_to_change_has_clear_message(): void
    {
        [$dealer, , $car] = $this->setUpLinked();
        $row = $this->row($car, $dealer);

        $this->patchJson("/api/stock/{$row->id}", ['count' => null])
            ->assertStatus(422)->assertJsonValidationErrors(['count' => 'Provide count or price_cents.']);
    }

    public function test_bulk_delete_rejects_non_list_ids(): void
    {
        [$dealer, , $car] = $this->setUpLinked();
        $row = $this->row($car, $dealer);

        $this->postJson('/api/stock/bulk-delete', ['ids' => ['a' => $row->id]])->assertStatus(422)->assertJsonValidationErrors('ids');
        $this->assertDatabaseHas('car_dealer', ['id' => $row->id]);
    }

    public function test_update_full_partial_validation_and_404(): void
    {
        [$dealer, $maker, $car] = $this->setUpLinked();
        $row = $this->row($car, $dealer, 5, 1000);

        $this->patchJson("/api/stock/{$row->id}", ['count' => 0, 'price_cents' => 2000])
            ->assertOk()
            ->assertJsonPath('id', $row->id)
            ->assertJsonPath('count', 0)
            ->assertJsonPath('price_cents', 2000)
            ->assertJsonPath('car.manufacturer.name', $maker->name);

        $this->patchJson("/api/stock/{$row->id}", ['count' => 7])->assertOk()->assertJsonPath('price_cents', 2000);
        $this->patchJson("/api/stock/{$row->id}", ['price_cents' => 9])->assertOk()->assertJsonPath('count', 7);
        $this->assertDatabaseHas('car_dealer', ['id' => $row->id, 'count' => 7, 'price_cents' => 9]);

        $this->patchJson("/api/stock/{$row->id}", [])->assertStatus(422);
        $this->patchJson("/api/stock/{$row->id}", ['count' => -1])->assertJsonValidationErrors('count');
        $this->patchJson("/api/stock/{$row->id}", ['count' => 1, 'price_cents' => 'x'])->assertJsonValidationErrors('price_cents');
        $this->patchJson("/api/stock/{$row->id}", ['price_cents' => 4294967296])->assertJsonValidationErrors('price_cents');
        $this->patchJson('/api/stock/999999', ['count' => 1])->assertNotFound();
    }

    public function test_delete_and_404(): void
    {
        [$dealer, , $car] = $this->setUpLinked();
        $row = $this->row($car, $dealer);

        $this->deleteJson("/api/stock/{$row->id}")->assertNoContent();
        $this->assertDatabaseCount('car_dealer', 0);
        $this->deleteJson("/api/stock/{$row->id}")->assertNotFound();
    }

    public function test_bulk_delete_happy_validation_and_atomicity(): void
    {
        [$dealer, $maker, $car] = $this->setUpLinked();
        $car2 = Car::factory()->create(['manufacturer_id' => $maker->id]);
        $car3 = Car::factory()->create(['manufacturer_id' => $maker->id]);
        $a = $this->row($car, $dealer);
        $b = $this->row($car2, $dealer);
        $c = $this->row($car3, $dealer);

        $this->postJson('/api/stock/bulk-delete', ['ids' => [$a->id, $b->id, 999999]])->assertJsonValidationErrors('ids.2');
        $this->assertDatabaseCount('car_dealer', 3);

        $this->postJson('/api/stock/bulk-delete', ['ids' => []])->assertJsonValidationErrors('ids');
        $this->postJson('/api/stock/bulk-delete', [])->assertJsonValidationErrors('ids');
        $this->postJson('/api/stock/bulk-delete', ['ids' => 'x'])->assertJsonValidationErrors('ids');
        $this->postJson('/api/stock/bulk-delete', ['ids' => range(1, 501)])->assertJsonValidationErrors('ids');
        $this->postJson('/api/stock/bulk-delete', ['ids' => [$a->id, 'x']])->assertJsonValidationErrors('ids.1');
        $this->postJson('/api/stock/bulk-delete', ['ids' => [$a->id, $a->id]])->assertStatus(422);
        $this->assertDatabaseCount('car_dealer', 3);

        $this->postJson('/api/stock/bulk-delete', ['ids' => [$a->id, $b->id]])->assertNoContent();
        $this->assertDatabaseCount('car_dealer', 1);
        $this->assertDatabaseHas('car_dealer', ['id' => $c->id]);
    }

    /** Ids from a 409 body, ready for bulk-delete. */
    private function blockingIds($response): array
    {
        return collect($response->assertStatus(409)->json('blocking'))->flatMap(fn ($g) => array_column($g['stock'], 'id'))->all();
    }

    public function test_manufacturer_delete_409_then_bulk_delete_then_retry(): void
    {
        [$dealer, $maker, $car] = $this->setUpLinked();
        $other = Dealer::factory()->create();
        $other->manufacturers()->attach($maker->id);
        $this->row($car, $dealer, 0);
        $this->row($car, $other, 3);

        $ids = $this->blockingIds($this->deleteJson("/api/manufacturers/{$maker->id}"));
        $this->assertCount(2, $ids);
        $this->postJson('/api/stock/bulk-delete', ['ids' => $ids])->assertNoContent();
        $this->deleteJson("/api/manufacturers/{$maker->id}")->assertNoContent();
    }

    public function test_car_delete_409_then_bulk_delete_then_retry(): void
    {
        [$dealer, , $car] = $this->setUpLinked();
        $this->row($car, $dealer, 2);
        $this->row($car, Dealer::factory()->create(), 0);

        $ids = $this->blockingIds($this->deleteJson("/api/cars/{$car->id}"));
        $this->postJson('/api/stock/bulk-delete', ['ids' => $ids])->assertNoContent();
        $this->deleteJson("/api/cars/{$car->id}")->assertNoContent();
    }

    public function test_unlink_409_then_bulk_delete_then_retry(): void
    {
        [$dealer, $maker, $car] = $this->setUpLinked();
        $this->row($car, $dealer, 2);
        $keep = $this->row(Car::factory()->create(), $dealer);

        $ids = $this->blockingIds($this->deleteJson("/api/dealers/{$dealer->id}/manufacturers/{$maker->id}"));
        $this->assertSame([$dealer->stock()->where('car_id', $car->id)->value('id')], $ids);
        $this->postJson('/api/stock/bulk-delete', ['ids' => $ids])->assertNoContent();
        $this->deleteJson("/api/dealers/{$dealer->id}/manufacturers/{$maker->id}")->assertNoContent();
        $this->assertDatabaseHas('car_dealer', ['id' => $keep->id]);
    }

    public function test_counts_and_min_price_follow_stock_changes(): void
    {
        [$dealer, , $car] = $this->setUpLinked();
        $this->getJson("/api/dealers/{$dealer->id}")->assertJsonPath('cars_count', 0);

        $id = $this->postJson("/api/dealers/{$dealer->id}/stock", ['car_id' => $car->id, 'count' => 1, 'price_cents' => 900])->json('id');
        $this->getJson("/api/dealers/{$dealer->id}")->assertJsonPath('cars_count', 1);
        $this->getJson("/api/cars?search={$car->name}")->assertJsonPath('data.0.dealers_count', 1)->assertJsonPath('data.0.min_price_cents', 900);

        $this->patchJson("/api/stock/{$id}", ['price_cents' => 800])->assertOk();
        $this->getJson("/api/cars?search={$car->name}")->assertJsonPath('data.0.min_price_cents', 800);

        $this->deleteJson("/api/stock/{$id}")->assertNoContent();
        $this->getJson("/api/dealers/{$dealer->id}")->assertJsonPath('cars_count', 0);
        $this->getJson("/api/cars?search={$car->name}")->assertJsonPath('data.0.dealers_count', 0)->assertJsonPath('data.0.min_price_cents', null);
    }
}
