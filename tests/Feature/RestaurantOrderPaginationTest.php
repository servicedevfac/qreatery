<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RestaurantOrderPaginationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_owner_sees_only_twenty_five_orders_per_page_and_can_navigate_history(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();
        $orders = Order::factory()->for($restaurant)->count(61)->create();
        $foreign = Order::factory()->create(['customer_name' => 'Foreign customer secret']);
        $url = '/?view=restaurant&section=orders&restaurant='.$restaurant->slug;

        $first = $this->actingAs($owner)->get($url)->assertOk()->assertSee('orders_page=2', false)
            ->assertSee($orders->last()->number)->assertDontSee($orders->first()->number)->assertDontSee($foreign->customer_name);
        $this->assertSame(25, substr_count($first->getContent(), 'class="order-row '));
        $last = $this->get($url.'&orders_page=3')->assertOk()->assertSee($orders->first()->number)->assertDontSee($orders->last()->number);
        $this->assertSame(11, substr_count($last->getContent(), 'class="order-row '));
    }

    public function test_search_and_filters_find_an_old_order_outside_the_first_page(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();
        $target = Order::factory()->for($restaurant)->create(['customer_name' => 'Alice Target', 'mode' => 'takeaway', 'preparation_status' => 'completed']);
        Order::factory()->for($restaurant)->count(60)->create(['mode' => 'dine_in', 'preparation_status' => 'pending']);
        Order::factory()->create(['customer_name' => 'Alice Target foreign']);

        $response = $this->actingAs($owner)->get('/?'.http_build_query([
            'view' => 'restaurant', 'section' => 'orders', 'restaurant' => $restaurant->slug,
            'order_search' => 'alice target', 'order_mode' => 'takeaway', 'order_status' => 'completed',
        ]))->assertOk()->assertSee($target->number)->assertDontSee('Alice Target foreign');
        $this->assertSame(1, substr_count($response->getContent(), 'class="order-row '));
    }
}
