<?php

namespace Tests\Feature;

use App\Events\OrderStatusUpdated;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\User;
use App\RestaurantRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class OrderStepActionsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_owner_can_advance_through_every_step_from_the_order_list(): void
    {
        Event::fake([OrderStatusUpdated::class]);
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($user)->for($restaurant)->create();
        $order = Order::factory()->for($restaurant)->create(['preparation_status' => 'pending']);
        $this->actingAs($user);

        foreach (['accepted', 'preparing', 'ready', 'served', 'completed'] as $status) {
            $this->get('/?view=restaurant&section=orders&restaurant='.$restaurant->slug)
                ->assertOk()->assertSee('class="btn-advance-order order-step-alarm', false)
                ->assertSee('data-status="'.$status.'"', false);
            $this->patchJson("/api/v1/restaurants/{$restaurant->id}/orders/{$order->id}/status", ['status' => $status])
                ->assertOk()->assertJsonPath('data.preparation_status', $status);
            $this->assertDatabaseHas('orders', ['id' => $order->id, 'preparation_status' => $status]);
        }
        $this->get('/?view=restaurant&section=orders&restaurant='.$restaurant->slug)
            ->assertOk()->assertDontSee('class="btn-advance-order order-step-alarm', false);
        Event::assertDispatchedTimes(OrderStatusUpdated::class, 5);
    }

    public function test_roles_only_receive_their_operational_permissions(): void
    {
        $restaurant = Restaurant::factory()->create();
        $expectations = [
            'owner' => ['accepted', 'preparing', 'ready', 'served', 'completed', 'rejected', 'cancelled'],
            'admin' => ['accepted', 'preparing', 'ready', 'served', 'completed', 'rejected', 'cancelled'],
            'manager' => ['accepted', 'preparing', 'ready', 'served', 'completed', 'rejected', 'cancelled'],
            'kitchen' => ['accepted', 'preparing', 'ready', 'rejected', 'cancelled'],
            'waiter' => ['served', 'completed'], 'staff' => ['served', 'completed'], 'cashier' => [],
        ];
        foreach ($expectations as $role => $allowed) {
            $user = User::factory()->create();
            RestaurantMembership::factory()->for($restaurant)->for($user)->create([
                'role' => $role, 'permissions' => RestaurantRole::from($role)->defaultPermissions(),
            ]);
            foreach (['accepted', 'preparing', 'ready', 'served', 'completed', 'rejected', 'cancelled'] as $status) {
                $this->assertSame(in_array($status, $allowed, true), Gate::forUser($user)->allows('transitionOrderStatus', [$restaurant, $status]), $role.': '.$status);
            }
        }
    }

    public function test_waiter_can_serve_but_cannot_prepare_an_order(): void
    {
        Event::fake([OrderStatusUpdated::class]);
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->for($restaurant)->for($user)->create([
            'role' => RestaurantRole::Waiter, 'permissions' => RestaurantRole::Waiter->defaultPermissions(),
        ]);
        $order = Order::factory()->for($restaurant)->create(['preparation_status' => 'accepted']);
        $this->actingAs($user)->get('/?view=restaurant&section=orders&restaurant='.$restaurant->slug)
            ->assertOk()->assertDontSee('class="btn-advance-order order-step-alarm', false);
        $this->patchJson("/api/v1/restaurants/{$restaurant->id}/orders/{$order->id}/status", ['status' => 'preparing'])->assertForbidden();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'preparation_status' => 'accepted']);
        $order->update(['preparation_status' => 'ready']);
        $this->get('/?view=restaurant&section=orders&restaurant='.$restaurant->slug)
            ->assertOk()->assertSee('data-status="served"', false);
        $this->patchJson("/api/v1/restaurants/{$restaurant->id}/orders/{$order->id}/status", ['status' => 'served'])
            ->assertOk()->assertJsonPath('data.preparation_status', 'served');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'preparation_status' => 'served']);
        Event::assertDispatchedTimes(OrderStatusUpdated::class, 1);
    }

    public function test_missing_permission_inactive_members_and_other_restaurants_are_refused(): void
    {
        $restaurant = Restaurant::factory()->create();
        $user = User::factory()->create();
        $membership = RestaurantMembership::factory()->for($restaurant)->for($user)->create(['role' => RestaurantRole::Waiter, 'permissions' => []]);
        $this->assertFalse(Gate::forUser($user)->allows('transitionOrderStatus', [$restaurant, 'served']));
        $membership->update(['permissions' => RestaurantRole::Waiter->defaultPermissions(), 'is_active' => false]);
        $this->assertFalse(Gate::forUser($user)->allows('transitionOrderStatus', [$restaurant, 'served']));
        $this->assertFalse(Gate::forUser($user)->allows('transitionOrderStatus', [Restaurant::factory()->create(), 'served']));
    }

    public function test_direct_status_action_cannot_modify_another_restaurants_order(): void
    {
        $restaurant = Restaurant::factory()->create();
        $owner = User::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();
        $foreignOrder = Order::factory()->create(['preparation_status' => 'pending']);

        $this->actingAs($owner)->patchJson("/api/v1/restaurants/{$restaurant->id}/orders/{$foreignOrder->id}/status", ['status' => 'accepted'])
            ->assertNotFound();
        $this->assertDatabaseHas('orders', ['id' => $foreignOrder->id, 'preparation_status' => 'pending']);
    }
}
