<?php

namespace Tests\Feature\Api\V1;

use App\Events\OrderStatusUpdated;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class OrderControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_daily_count_uses_restaurant_timezone_and_refreshes_independently_of_payment_filters(): void
    {
        $this->travelTo(new \DateTimeImmutable('2026-12-10 23:30:00 UTC'));
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create(['timezone' => 'Asia/Tokyo']);
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();
        Order::factory()->for($restaurant)->create(['created_at' => '2026-12-10 14:59:59', 'payment_status' => 'paid']);
        Order::factory()->for($restaurant)->create(['created_at' => '2026-12-10 15:00:00', 'payment_status' => 'paid']);
        Order::factory()->for($restaurant)->create(['created_at' => '2026-12-10 23:00:00', 'payment_status' => 'unpaid']);
        Order::factory()->for($restaurant)->create(['created_at' => '2026-12-11 15:00:00', 'payment_status' => 'paid']);
        Order::factory()->create(['created_at' => '2026-12-10 23:00:00']);
        $url = "/api/v1/restaurants/{$restaurant->id}/orders?include_payment_counts=1&payment_filter=unpaid";

        $this->actingAs($owner)->getJson($url)->assertOk()->assertJsonPath('meta.orders_today_count', 2)->assertJsonPath('meta.total', 1);
        Order::factory()->for($restaurant)->create(['created_at' => '2026-12-10 23:30:00', 'payment_status' => 'paid']);
        $this->getJson($url)->assertOk()->assertJsonPath('meta.orders_today_count', 3)->assertJsonPath('meta.total', 1);
        $this->travelTo(new \DateTimeImmutable('2026-12-11 15:00:00 UTC'));
        $this->getJson($url)->assertOk()->assertJsonPath('meta.orders_today_count', 1);
        $this->travelBack();
    }

    public function test_payment_filters_and_counts_cover_all_pages_without_other_restaurants(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();
        Order::factory()->for($restaurant)->count(18)->create(['payment_status' => 'unpaid']);
        Order::factory()->for($restaurant)->count(2)->create(['payment_status' => 'partially_paid']);
        Order::factory()->for($restaurant)->count(22)->create(['payment_status' => 'paid']);
        Order::factory()->create(['payment_status' => 'unpaid']);

        $url = "/api/v1/restaurants/{$restaurant->id}/orders?include_payment_counts=1&payment_filter=unpaid";
        $this->actingAs($owner)->getJson($url)->assertOk()->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 20)->assertJsonPath('meta.payment_counts.all', 42)
            ->assertJsonPath('meta.payment_counts.unpaid', 20)->assertJsonPath('meta.payment_counts.paid', 22);
        $this->getJson($url.'&page=2')->assertOk()->assertJsonCount(5, 'data');
        $this->getJson("/api/v1/restaurants/{$restaurant->id}/orders?payment_filter=paid")
            ->assertOk()->assertJsonCount(15, 'data')->assertJsonPath('meta.total', 22);
    }

    public function test_owner_can_list_show_and_transition_order_status(): void
    {
        Event::fake([OrderStatusUpdated::class]);
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();
        $order = Order::factory()->for($restaurant)->create();

        $this->actingAs($owner)
            ->getJson("/api/v1/restaurants/{$restaurant->id}/orders")
            ->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs($owner)
            ->getJson("/api/v1/restaurants/{$restaurant->id}/orders/{$order->id}")
            ->assertOk()->assertJsonPath('data.number', $order->number);

        $this->actingAs($owner)
            ->patchJson("/api/v1/restaurants/{$restaurant->id}/orders/{$order->id}/status", ['status' => 'accepted'])
            ->assertOk()->assertJsonPath('data.preparation_status', 'accepted');

        $this->actingAs($owner)
            ->patchJson("/api/v1/restaurants/{$restaurant->id}/orders/{$order->id}/status", ['status' => 'preparing'])
            ->assertOk()->assertJsonPath('data.preparation_status', 'preparing');

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => 'accepted',
            'to_status' => 'preparing',
            'user_id' => $owner->id,
        ]);
        Event::assertDispatched(OrderStatusUpdated::class, 2);
    }

    public function test_invalid_status_transition_returns_422(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();
        $order = Order::factory()->for($restaurant)->create(['preparation_status' => 'pending']);

        $this->actingAs($owner)
            ->patchJson("/api/v1/restaurants/{$restaurant->id}/orders/{$order->id}/status", ['status' => 'ready'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'preparation_status' => 'pending']);
    }

    public function test_order_from_another_restaurant_is_hidden(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();
        $foreignOrder = Order::factory()->create();

        $this->actingAs($owner)
            ->getJson("/api/v1/restaurants/{$restaurant->id}/orders/{$foreignOrder->id}")
            ->assertNotFound();
    }
}
