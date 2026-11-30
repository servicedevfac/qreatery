<?php

namespace Tests\Feature\Api\V1;

use App\Actions\CreateOrderAction;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PreparationStationControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_new_order_routes_meals_to_kitchen_and_drinks_to_bar(): void
    {
        $restaurant = Restaurant::factory()->create([
            'settings' => ['order_modes' => ['takeaway']],
        ]);
        $mealCategory = Category::factory()->for($restaurant)->create(['preparation_station' => 'kitchen']);
        $drinkCategory = Category::factory()->for($restaurant)->create(['preparation_station' => 'bar']);
        $meal = Product::factory()->for($restaurant)->for($mealCategory)->create();
        $drink = Product::factory()->for($restaurant)->for($drinkCategory)->create();

        $order = app(CreateOrderAction::class)->handle($restaurant, [
            'mode' => 'takeaway',
            'items' => [
                ['product_id' => $meal->id, 'quantity' => 1],
                ['product_id' => $drink->id, 'quantity' => 2],
            ],
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $meal->id,
            'preparation_station' => 'kitchen',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $drink->id,
            'preparation_station' => 'bar',
        ]);
        $this->assertDatabaseHas('order_preparation_stations', ['order_id' => $order->id, 'station' => 'kitchen']);
        $this->assertDatabaseHas('order_preparation_stations', ['order_id' => $order->id, 'station' => 'bar']);
    }

    public function test_kitchen_and_bar_receive_only_their_own_items_and_progress_independently(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();
        $order = Order::factory()->for($restaurant)->create();

        OrderItem::factory()->for($order)->create([
            'product_name' => 'Poulet braisé',
            'preparation_station' => 'kitchen',
        ]);
        OrderItem::factory()->for($order)->create([
            'product_name' => 'Jus de bissap',
            'preparation_station' => 'bar',
        ]);
        $order->preparationStations()->createMany([
            ['station' => 'kitchen', 'status' => 'pending'],
            ['station' => 'bar', 'status' => 'pending'],
        ]);

        $this->actingAs($owner)
            ->getJson("/api/v1/restaurants/{$restaurant->id}/preparation-stations/kitchen/orders")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(1, 'data.0.items')
            ->assertJsonPath('data.0.items.0.product_name', 'Poulet braisé')
            ->assertJsonPath('data.0.preparation_stations.0.station', 'kitchen');

        $this->actingAs($owner)
            ->getJson("/api/v1/restaurants/{$restaurant->id}/preparation-stations/bar/orders")
            ->assertOk()
            ->assertJsonCount(1, 'data.0.items')
            ->assertJsonPath('data.0.items.0.product_name', 'Jus de bissap');

        foreach (['accepted', 'preparing', 'ready'] as $status) {
            $this->actingAs($owner)->patchJson(
                "/api/v1/restaurants/{$restaurant->id}/orders/{$order->id}/preparation-stations/kitchen/status",
                ['status' => $status],
            )->assertOk();
        }

        $this->assertSame('preparing', $order->fresh()->preparation_status);
        $this->assertDatabaseHas('order_preparation_stations', [
            'order_id' => $order->id,
            'station' => 'bar',
            'status' => 'pending',
        ]);

        foreach (['accepted', 'preparing', 'ready'] as $status) {
            $this->actingAs($owner)->patchJson(
                "/api/v1/restaurants/{$restaurant->id}/orders/{$order->id}/preparation-stations/bar/status",
                ['status' => $status],
            )->assertOk();
        }

        $this->assertSame('ready', $order->fresh()->preparation_status);
    }

    public function test_category_station_must_be_kitchen_or_bar(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();

        $this->actingAs($owner)->postJson("/api/v1/restaurants/{$restaurant->id}/categories", [
            'name' => 'Boissons fraîches',
            'preparation_station' => 'bar',
        ])->assertCreated()->assertJsonPath('data.preparation_station', 'bar');

        $this->actingAs($owner)->postJson("/api/v1/restaurants/{$restaurant->id}/categories", [
            'name' => 'Invalide',
            'preparation_station' => 'terrasse',
        ])->assertUnprocessable()->assertJsonValidationErrors('preparation_station');
    }
}
