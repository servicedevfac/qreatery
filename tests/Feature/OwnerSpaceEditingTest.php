<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\User;
use App\RestaurantPermission;
use App\RestaurantRole;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OwnerSpaceEditingTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function ownerOf(Restaurant $restaurant): User
    {
        $owner = User::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();

        return $owner;
    }

    public function test_changing_member_role_applies_the_new_role_permissions(): void
    {
        $restaurant = Restaurant::factory()->create();
        $owner = $this->ownerOf($restaurant);
        $member = RestaurantMembership::factory()->for($restaurant)->create([
            'role' => RestaurantRole::Waiter,
            'permissions' => RestaurantRole::Waiter->defaultPermissions(),
        ]);

        $this->actingAs($owner)
            ->patchJson("/api/v1/restaurants/{$restaurant->id}/members/{$member->id}", ['role' => 'cashier'])
            ->assertOk()
            ->assertJsonPath('data.role', 'cashier');

        $member->refresh();
        $this->assertSame(RestaurantRole::Cashier, $member->role);
        $this->assertTrue($member->hasPermission(RestaurantPermission::PaymentsManage));
    }

    public function test_explicit_permissions_are_kept_when_changing_role(): void
    {
        $restaurant = Restaurant::factory()->create();
        $owner = $this->ownerOf($restaurant);
        $member = RestaurantMembership::factory()->for($restaurant)->create(['role' => RestaurantRole::Waiter]);

        $this->actingAs($owner)
            ->patchJson("/api/v1/restaurants/{$restaurant->id}/members/{$member->id}", [
                'role' => 'kitchen',
                'permissions' => ['orders.view'],
            ])
            ->assertOk();

        $this->assertSame(['orders.view'], $member->refresh()->permissions);
    }

    public function test_settings_page_shows_hours_to_fill_instead_of_invented_hours(): void
    {
        $restaurant = Restaurant::factory()->create(['slug' => 'sans-horaires']);
        $owner = $this->ownerOf($restaurant);

        $this->actingAs($owner)
            ->get('/?view=restaurant&section=settings&restaurant=sans-horaires')
            ->assertOk()
            ->assertSeeText('À renseigner')
            ->assertDontSeeText('11:30 — 23:00')
            ->assertSee('id="btn-open-edit-hours"', false);
    }

    public function test_sunday_hours_are_displayed(): void
    {
        $restaurant = Restaurant::factory()->create(['slug' => 'dimanche-resto']);
        $owner = $this->ownerOf($restaurant);
        $restaurant->openingHours()->create(['day_of_week' => 0, 'is_closed' => false, 'opens_at' => '09:00', 'closes_at' => '14:00']);

        $this->actingAs($owner)
            ->get('/?view=restaurant&section=settings&restaurant=dimanche-resto')
            ->assertOk()
            ->assertSeeText('09:00 — 14:00');
    }

    public function test_owner_pages_show_edit_buttons(): void
    {
        $restaurant = Restaurant::factory()->create(['slug' => 'boutons-resto']);
        $owner = $this->ownerOf($restaurant);
        $restaurant->restaurantTables()->create(['label' => 'Table 1', 'capacity' => 4, 'is_active' => true]);
        $restaurant->categories()->create(['name' => 'Boissons', 'slug' => 'boissons', 'preparation_station' => 'bar', 'is_active' => true]);
        RestaurantMembership::factory()->for($restaurant)->create(['role' => RestaurantRole::Kitchen]);

        $this->actingAs($owner)->get('/?view=restaurant&section=tables&restaurant=boutons-resto')
            ->assertOk()->assertSee('btn-edit-table', false)->assertSee('id="modal-edit-table"', false);
        $this->actingAs($owner)->get('/?view=restaurant&section=menu&restaurant=boutons-resto')
            ->assertOk()->assertSee('btn-edit-category', false)->assertSee('data-station="bar"', false);
        $this->actingAs($owner)->get('/?view=restaurant&section=settings&restaurant=boutons-resto')
            ->assertOk()->assertSee('btn-edit-member', false)->assertSee('data-role="kitchen"', false);
    }

    public function test_demo_drinks_are_prepared_at_the_bar(): void
    {
        $this->seed(DatabaseSeeder::class);

        $order = Order::query()->whereHas('items', fn ($query) => $query->where('product_name', 'like', '%Mojito%'))->firstOrFail();

        $this->assertSame('bar', $order->items()->where('product_name', 'like', '%Mojito%')->first()->preparation_station->value);
        $this->assertTrue($order->preparationStations()->where('station', 'bar')->exists());
    }
}
