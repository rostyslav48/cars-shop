<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\Dealer;
use App\Models\Manufacturer;
use App\Models\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManufacturerTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_is_paginated_and_sorted_by_name(): void
    {
        foreach (['Toyota', 'Audi', 'Mazda'] as $name) {
            Manufacturer::factory()->create(['name' => $name]);
        }

        $this->getJson('/api/manufacturers')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name']], 'links', 'meta'])
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.name', 'Audi')
            ->assertJsonPath('data.2.name', 'Toyota');

        $this->getJson('/api/manufacturers?sort=-name')->assertJsonPath('data.0.name', 'Toyota');
    }

    public function test_list_searches_by_name_and_paginates(): void
    {
        foreach (['Toyota', 'Tesla', 'Audi', '100%_Cars'] as $name) {
            Manufacturer::factory()->create(['name' => $name]);
        }

        $this->getJson('/api/manufacturers?search=t')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/manufacturers?search=%25')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/manufacturers?search=0')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/manufacturers?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_list_validates_query_params(): void
    {
        $this->getJson('/api/manufacturers?sort=price')->assertStatus(422)->assertJsonValidationErrors('sort');
        $this->getJson('/api/manufacturers?per_page=101')->assertStatus(422)->assertJsonValidationErrors('per_page');
        $this->getJson('/api/manufacturers?per_page=0')->assertStatus(422)->assertJsonValidationErrors('per_page');
        $this->getJson('/api/manufacturers?page=0')->assertStatus(422)->assertJsonValidationErrors('page');
    }

    public function test_options_are_unpaginated_and_ordered_by_name(): void
    {
        foreach (range(1, 25) as $i) {
            Manufacturer::factory()->create(['name' => sprintf('Brand %02d', 26 - $i)]);
        }

        $response = $this->getJson('/api/manufacturers/options')->assertOk();

        $response->assertJsonCount(25, 'data')
            ->assertJsonPath('data.0.name', 'Brand 01')
            ->assertJsonMissingPath('meta');
        $this->assertSame(['id', 'name'], array_keys($response->json('data.0')));
    }

    public function test_show_returns_manufacturer_or_404(): void
    {
        $manufacturer = Manufacturer::factory()->create(['name' => 'Audi']);

        $this->getJson("/api/manufacturers/{$manufacturer->id}")
            ->assertOk()
            ->assertExactJson(['data' => ['id' => $manufacturer->id, 'name' => 'Audi']]);
        $this->getJson('/api/manufacturers/999999')->assertNotFound()->assertJsonStructure(['message']);
        $this->get('/api/manufacturers/999999')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_create(): void
    {
        $this->postJson('/api/manufacturers', ['name' => 'Audi'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Audi');

        $this->assertDatabaseHas('manufacturers', ['name' => 'Audi']);
    }

    public function test_create_validation(): void
    {
        Manufacturer::factory()->create(['name' => 'Audi']);

        $this->postJson('/api/manufacturers', ['name' => 'Audi'])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/api/manufacturers', ['name' => ''])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/api/manufacturers', [])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/api/manufacturers', ['name' => str_repeat('a', 101)])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/api/manufacturers', ['name' => str_repeat('a', 100)])->assertCreated();
    }

    public function test_update(): void
    {
        $manufacturer = Manufacturer::factory()->create(['name' => 'Audi']);
        Manufacturer::factory()->create(['name' => 'Mazda']);

        $this->putJson("/api/manufacturers/{$manufacturer->id}", ['name' => 'Audi'])->assertOk();
        $this->putJson("/api/manufacturers/{$manufacturer->id}", ['name' => 'Audi AG'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Audi AG');
        $this->putJson("/api/manufacturers/{$manufacturer->id}", ['name' => 'Mazda'])
            ->assertStatus(422)->assertJsonValidationErrors('name');
        $this->putJson("/api/manufacturers/{$manufacturer->id}", ['name' => ''])
            ->assertStatus(422)->assertJsonValidationErrors('name');
        $this->putJson('/api/manufacturers/999999', ['name' => 'X'])->assertNotFound();
    }

    public function test_delete_cascades_cars_and_contracts(): void
    {
        $manufacturer = Manufacturer::factory()->create();
        $other = Manufacturer::factory()->create();
        $dealer = Dealer::factory()->create();
        $dealer->manufacturers()->attach([$manufacturer->id, $other->id]);
        $cars = Car::factory()->count(2)->create(['manufacturer_id' => $manufacturer->id]);
        $keptCar = Car::factory()->create(['manufacturer_id' => $other->id]);

        $this->deleteJson("/api/manufacturers/{$manufacturer->id}")->assertNoContent();

        $this->assertDatabaseMissing('manufacturers', ['id' => $manufacturer->id]);
        $this->assertDatabaseCount('cars', 1);
        $this->assertDatabaseHas('cars', ['id' => $keptCar->id]);
        $this->assertDatabaseMissing('cars', ['id' => $cars[0]->id]);
        $this->assertDatabaseMissing('dealer_manufacturer', ['manufacturer_id' => $manufacturer->id]);
        $this->assertDatabaseHas('dealer_manufacturer', ['manufacturer_id' => $other->id, 'dealer_id' => $dealer->id]);
        $this->assertDatabaseHas('dealers', ['id' => $dealer->id]);
        $this->deleteJson('/api/manufacturers/999999')->assertNotFound();
    }

    public function test_delete_is_blocked_while_cars_are_in_stock(): void
    {
        $manufacturer = Manufacturer::factory()->create();
        $carA = Car::factory()->create(['manufacturer_id' => $manufacturer->id, 'name' => 'A', 'size' => 'S', 'color' => 'RED', 'engine_type' => 'petrol']);
        $carB = Car::factory()->create(['manufacturer_id' => $manufacturer->id, 'name' => 'B', 'size' => 'L', 'color' => 'BLK', 'engine_type' => 'electric']);
        $dealerZ = Dealer::factory()->create(['name' => 'Zeta Motors']);
        $dealerA = Dealer::factory()->create(['name' => 'Alpha Motors']);
        $dealerFree = Dealer::factory()->create();
        $rowZ = Stock::factory()->create(['dealer_id' => $dealerZ->id, 'car_id' => $carA->id, 'count' => 3, 'price_cents' => 2_500_000]);
        $rowA1 = Stock::factory()->create(['dealer_id' => $dealerA->id, 'car_id' => $carA->id, 'count' => 0, 'price_cents' => 2_600_000]);
        $rowA2 = Stock::factory()->create(['dealer_id' => $dealerA->id, 'car_id' => $carB->id, 'count' => 5, 'price_cents' => 4_000_000]);
        $otherCar = Car::factory()->create();
        Stock::factory()->create(['dealer_id' => $dealerFree->id, 'car_id' => $otherCar->id]);

        $this->deleteJson("/api/manufacturers/{$manufacturer->id}")
            ->assertStatus(409)
            ->assertExactJson([
                'message' => 'This manufacturer has cars in stock. Remove the stock first.',
                'blocking' => [
                    [
                        'dealer' => ['id' => $dealerA->id, 'name' => 'Alpha Motors'],
                        'stock' => [
                            ['id' => $rowA1->id, 'count' => 0, 'price_cents' => 2_600_000, 'car' => ['id' => $carA->id, 'name' => 'A', 'size' => 'S', 'color' => 'RED', 'engine_type' => 'petrol']],
                            ['id' => $rowA2->id, 'count' => 5, 'price_cents' => 4_000_000, 'car' => ['id' => $carB->id, 'name' => 'B', 'size' => 'L', 'color' => 'BLK', 'engine_type' => 'electric']],
                        ],
                    ],
                    [
                        'dealer' => ['id' => $dealerZ->id, 'name' => 'Zeta Motors'],
                        'stock' => [
                            ['id' => $rowZ->id, 'count' => 3, 'price_cents' => 2_500_000, 'car' => ['id' => $carA->id, 'name' => 'A', 'size' => 'S', 'color' => 'RED', 'engine_type' => 'petrol']],
                        ],
                    ],
                ],
            ]);

        $this->assertDatabaseHas('manufacturers', ['id' => $manufacturer->id]);
        $this->assertDatabaseCount('cars', 3);
        $this->assertDatabaseCount('car_dealer', 4);

        Stock::whereIn('id', [$rowZ->id, $rowA1->id, $rowA2->id])->delete();
        $this->deleteJson("/api/manufacturers/{$manufacturer->id}")->assertNoContent();
    }

    public function test_enums(): void
    {
        $response = $this->getJson('/api/enums')->assertOk();

        $response->assertJsonStructure(['sizes' => [['value', 'label']], 'colors' => [['value', 'label']], 'engine_types' => [['value', 'label']]]);
        $this->assertSame([['value' => 'S', 'label' => 'Small'], ['value' => 'M', 'label' => 'Medium'], ['value' => 'L', 'label' => 'Large']], $response->json('sizes'));
        $this->assertSame(
            ['petrol', 'diesel', 'electric', 'hybrid'],
            array_column($response->json('engine_types'), 'value'),
        );
        $this->assertContains('RED', array_column($response->json('colors'), 'value'));
    }
}
