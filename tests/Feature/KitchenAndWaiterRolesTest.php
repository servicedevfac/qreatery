<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\User;
use App\RestaurantPermission;
use App\RestaurantRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class KitchenAndWaiterRolesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_each_role_can_access_the_theme_toggle_and_logout_on_its_dashboard(): void
    {
        $restaurant = Restaurant::factory()->create();

        foreach (RestaurantRole::cases() as $role) {
            $user = User::factory()->create();
            RestaurantMembership::factory()->for($restaurant)->for($user)->create([
                'role' => $role,
                'permissions' => $role->defaultPermissions(),
            ]);

            $this->actingAs($user)->get($role->homeUrl($restaurant->slug))
                ->assertOk()
                ->assertSee('data-theme-toggle', false)
                ->assertSee('aria-label="Changer le thème entre blanc et bleu nuit"', false)
                ->assertSeeText('Déconnexion')
                ->assertSee('method="POST" action="'.route('logout').'"', false);

            $this->post(route('logout'))->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_kitchen_member_with_ordinary_email_is_redirected_to_kitchen_screen(): void
    {
        $cook = User::factory()->create(['email' => 'koffi@gmail.com', 'password' => 'SecretPass123!']);
        $restaurant = Restaurant::factory()->create(['slug' => 'chez-koffi']);
        RestaurantMembership::factory()->for($restaurant)->for($cook)->create([
            'role' => RestaurantRole::Kitchen,
            'permissions' => RestaurantRole::Kitchen->defaultPermissions(),
        ]);

        $this->post('/login', ['email' => 'koffi@gmail.com', 'password' => 'SecretPass123!'])
            ->assertRedirect('/?view=kds&restaurant=chez-koffi');
    }

    public function test_waiter_member_with_cook_like_email_still_goes_to_orders(): void
    {
        $waiter = User::factory()->create(['email' => 'cuisine.amie@gmail.com', 'password' => 'SecretPass123!']);
        $restaurant = Restaurant::factory()->create(['slug' => 'la-salle']);
        RestaurantMembership::factory()->for($restaurant)->for($waiter)->create([
            'role' => RestaurantRole::Waiter,
        ]);

        $this->post('/login', ['email' => 'cuisine.amie@gmail.com', 'password' => 'SecretPass123!'])
            ->assertRedirect('/?view=restaurant&section=orders&restaurant=la-salle');
    }

    public function test_legacy_staff_member_goes_to_orders(): void
    {
        $staff = User::factory()->create(['email' => 'cook.ancien@gmail.com', 'password' => 'SecretPass123!']);
        $restaurant = Restaurant::factory()->create(['slug' => 'ancien-resto']);
        RestaurantMembership::factory()->for($restaurant)->for($staff)->create([
            'role' => RestaurantRole::Staff,
        ]);

        $this->post('/login', ['email' => 'cook.ancien@gmail.com', 'password' => 'SecretPass123!'])
            ->assertRedirect('/?view=restaurant&section=orders&restaurant=ancien-resto');
    }

    public function test_owner_can_add_kitchen_member_who_receives_order_permissions(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/restaurants/{$restaurant->id}/members", [
                'name' => 'Koffi Yao',
                'email' => 'koffi@gmail.com',
                'role' => 'kitchen',
            ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'kitchen');

        $membership = RestaurantMembership::query()
            ->whereHas('user', fn ($query) => $query->where('email', 'koffi@gmail.com'))
            ->firstOrFail();

        $this->assertSame(RestaurantRole::Kitchen, $membership->role);
        $this->assertTrue($membership->hasPermission(RestaurantPermission::OrdersView));
        $this->assertTrue($membership->hasPermission(RestaurantPermission::OrdersManage));
        $this->assertFalse($membership->hasPermission(RestaurantPermission::MenuManage));
    }

    public function test_owner_can_add_waiter_member(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/restaurants/{$restaurant->id}/members", [
                'name' => 'Awa Salle',
                'email' => 'awa@gmail.com',
                'role' => 'waiter',
            ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'waiter');
    }

    public function test_settings_page_shows_french_role_labels(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create(['slug' => 'labels-resto']);
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();
        RestaurantMembership::factory()->for($restaurant)->for(User::factory()->create(['email' => 'koffi@gmail.com']))->create(['role' => RestaurantRole::Kitchen]);
        RestaurantMembership::factory()->for($restaurant)->for(User::factory()->create(['email' => 'awa@gmail.com']))->create(['role' => RestaurantRole::Waiter]);

        $this->actingAs($owner)
            ->get('/?view=restaurant&section=settings&restaurant=labels-resto')
            ->assertOk()
            ->assertSeeText('Cuisine')
            ->assertSeeText('Salle')
            ->assertSeeText('Propriétaire');
    }

    public function test_migration_splits_staff_members_by_email(): void
    {
        $restaurant = Restaurant::factory()->create();
        $cook = RestaurantMembership::factory()->for($restaurant)->for(User::factory()->create(['email' => 'cook@resto.test']))->create(['role' => RestaurantRole::Staff]);
        $kds = RestaurantMembership::factory()->for($restaurant)->for(User::factory()->create(['email' => 'ecran.kds@resto.test']))->create(['role' => RestaurantRole::Staff]);
        $waiter = RestaurantMembership::factory()->for($restaurant)->for(User::factory()->create(['email' => 'jean@resto.test']))->create(['role' => RestaurantRole::Staff]);
        $cashier = RestaurantMembership::factory()->for($restaurant)->for(User::factory()->create(['email' => 'cuisine.caisse@resto.test']))->create(['role' => RestaurantRole::Cashier]);

        $migration = require database_path('migrations/2026_12_01_000000_split_staff_role_into_kitchen_and_waiter.php');
        $migration->up();

        $this->assertSame('kitchen', DB::table('restaurant_memberships')->where('id', $cook->id)->value('role'));
        $this->assertSame('kitchen', DB::table('restaurant_memberships')->where('id', $kds->id)->value('role'));
        $this->assertSame('waiter', DB::table('restaurant_memberships')->where('id', $waiter->id)->value('role'));
        $this->assertSame('cashier', DB::table('restaurant_memberships')->where('id', $cashier->id)->value('role'));

        $migration->down();

        $this->assertSame('staff', DB::table('restaurant_memberships')->where('id', $cook->id)->value('role'));
        $this->assertSame('staff', DB::table('restaurant_memberships')->where('id', $waiter->id)->value('role'));
        $this->assertSame('cashier', DB::table('restaurant_memberships')->where('id', $cashier->id)->value('role'));
    }
}
