<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\User;
use App\Providers\AppServiceProvider;
use App\RestaurantRole;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProductionDataProtectionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_production_rejects_demo_cleanup_without_deleting_users_or_memberships(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'owner@repos.test')->firstOrFail();
        $membership = $user->restaurantMemberships()->firstOrFail();
        $this->app['env'] = 'production';

        $this->artisan('qreatery:remove-demo-data', ['--force' => true])->assertFailed();

        $this->assertModelExists($user);
        $this->assertModelExists($membership);
        $this->assertDatabaseHas('restaurants', ['slug' => 'restaurant-repos']);
    }

    public function test_production_blocks_destructive_commands_but_normal_migration_keeps_users(): void
    {
        $restaurant = $this->realRestaurant();
        $user = User::query()->where('email', 'khaled@gmail.com')->firstOrFail();
        $this->app['env'] = 'production';
        (new AppServiceProvider($this->app))->boot();

        try {
            foreach (['migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback', 'db:wipe'] as $command) {
                $this->artisan($command, ['--force' => true])->assertFailed();
                $this->assertModelExists($user);
            }
            $this->artisan('migrate', ['--force' => true])->assertSuccessful();
            $this->artisan('config:clear')->assertSuccessful();
            $this->assertModelExists($user);
            $this->assertModelExists($restaurant);
        } finally {
            DB::prohibitDestructiveCommands(false);
        }
    }

    private function realRestaurant(): Restaurant
    {
        $restaurant = Restaurant::factory()->create(['slug' => 'chez-khaled', 'name' => 'Chez Khaled']);
        $owner = User::factory()->create(['email' => 'khaled@gmail.com']);
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();

        return $restaurant;
    }

    public function test_seeding_in_production_without_flag_inserts_nothing_and_keeps_restaurants(): void
    {
        $restaurant = $this->realRestaurant();
        $this->app['env'] = 'production';
        config(['qreatery.seed_demo' => false]);

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertModelExists($restaurant);
        $this->assertDatabaseMissing('restaurants', ['slug' => 'restaurant-repos']);
        $this->assertDatabaseMissing('users', ['email' => 'owner@repos.test']);
    }

    public function test_seeding_locally_adds_demo_but_never_deletes_real_restaurants(): void
    {
        $restaurant = $this->realRestaurant();
        $this->app['env'] = 'local';

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertModelExists($restaurant);
        $this->assertDatabaseHas('restaurant_memberships', ['restaurant_id' => $restaurant->id, 'role' => 'owner']);
        $this->assertDatabaseHas('restaurants', ['slug' => 'restaurant-repos']);
    }

    public function test_production_seeding_never_restores_deleted_demo_data_even_with_legacy_flag(): void
    {
        $this->seed(DatabaseSeeder::class);
        $restaurant = $this->realRestaurant();
        $this->artisan('qreatery:remove-demo-data', ['--force' => true])->assertSuccessful();
        $this->assertDatabaseMissing('restaurants', ['slug' => 'restaurant-repos']);

        $this->app['env'] = 'production';
        config(['qreatery.seed_demo' => true]);

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertModelExists($restaurant);
        $this->assertDatabaseMissing('restaurants', ['slug' => 'restaurant-repos']);
        $this->assertDatabaseHas('restaurant_memberships', ['restaurant_id' => $restaurant->id, 'role' => 'owner']);
    }

    public function test_remove_demo_data_deletes_only_demo_restaurant_and_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $restaurant = $this->realRestaurant();
        $realAdmin = User::factory()->create(['email' => 'boss@qreatery.com']);
        $realAdmin->forceFill(['is_platform_admin' => true])->save();

        $this->artisan('qreatery:remove-demo-data', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseMissing('restaurants', ['slug' => 'restaurant-repos']);
        $this->assertDatabaseMissing('users', ['email' => 'owner@repos.test']);
        $this->assertDatabaseMissing('users', ['email' => 'admin@repos.test']);
        $this->assertModelExists($restaurant);
        $this->assertModelExists($realAdmin);
        $this->assertDatabaseHas('users', ['email' => 'khaled@gmail.com']);
    }

    public function test_remove_demo_data_keeps_the_only_super_admin_and_demo_users_linked_to_real_restaurants(): void
    {
        $this->seed(DatabaseSeeder::class);
        $restaurant = $this->realRestaurant();
        $demoManager = User::query()->where('email', 'manager@repos.test')->firstOrFail();
        RestaurantMembership::factory()->for($restaurant)->for($demoManager)->create(['role' => RestaurantRole::Manager]);

        $this->artisan('qreatery:remove-demo-data', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'admin@repos.test']);
        $this->assertDatabaseHas('users', ['email' => 'manager@repos.test']);
        $this->assertDatabaseMissing('users', ['email' => 'owner@repos.test']);
        $this->assertModelExists($restaurant);
    }

    public function test_remove_demo_data_asks_for_confirmation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->artisan('qreatery:remove-demo-data')
            ->expectsConfirmation('Confirmer la suppression définitive de ces données ?', 'no')
            ->assertSuccessful();

        $this->assertDatabaseHas('restaurants', ['slug' => 'restaurant-repos']);
    }

    public function test_login_does_not_accept_the_other_demo_password(): void
    {
        User::factory()->create(['email' => 'awa@gmail.com', 'password' => 'Password123!']);

        $this->post('/login', ['email' => 'awa@gmail.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->postJson('/api/v1/auth/login', ['email' => 'awa@gmail.com', 'password' => 'password'])
            ->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_owner_created_by_super_admin_without_password_gets_an_invitation_not_a_default_password(): void
    {
        Notification::fake();
        $admin = User::factory()->create();
        $admin->forceFill(['is_platform_admin' => true])->save();

        $this->actingAs($admin)->postJson('/api/v1/admin/restaurants', [
            'name' => 'Maquis Test',
            'owner_email' => 'nouveau@gmail.com',
            'owner_name' => 'Nouveau Gérant',
        ])->assertCreated();

        $newOwner = User::query()->where('email', 'nouveau@gmail.com')->firstOrFail();
        $this->assertFalse(Hash::check('password', $newOwner->password));
        Notification::assertSentTo($newOwner, ResetPassword::class);
    }
}
