<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NewRestaurantPublicMenuTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Crée un restaurant comme le super admin, puis renvoie le gérant connecté et le restaurant.
     *
     * @return array{0: User, 1: Restaurant}
     */
    private function newRestaurantWithOwner(): array
    {
        Notification::fake();
        $admin = User::factory()->create();
        $admin->forceFill(['is_platform_admin' => true])->save();

        $this->actingAs($admin)->postJson('/api/v1/admin/restaurants', [
            'name' => 'MyDélices',
            'owner_email' => 'gerant@mydelices.ci',
            'owner_name' => 'Gérant MyDélices',
        ])->assertCreated();

        $restaurant = Restaurant::query()->where('name', 'MyDélices')->firstOrFail();
        $owner = User::query()->where('email', 'gerant@mydelices.ci')->firstOrFail();

        return [$owner, $restaurant];
    }

    public function test_dish_added_in_a_category_appears_in_the_public_menu(): void
    {
        [$owner, $restaurant] = $this->newRestaurantWithOwner();

        $category = $this->actingAs($owner)->postJson("/api/v1/restaurants/{$restaurant->id}/categories", [
            'name' => 'Plats', 'description' => null, 'preparation_station' => 'kitchen', 'is_active' => true,
        ])->assertCreated()->json('data');

        $this->actingAs($owner)->postJson("/api/v1/restaurants/{$restaurant->id}/products", [
            'category_id' => $category['id'], 'name' => 'Garba', 'price_minor' => 150000,
            'preparation_minutes' => 10, 'description' => null, 'is_available' => true, 'status' => 'active',
        ])->assertCreated();

        $this->getJson("/api/v1/public/restaurants/{$restaurant->slug}/menu")
            ->assertOk()
            ->assertJsonPath('data.categories.0.products.0.name', 'Garba');
    }

    public function test_dish_added_without_category_still_appears_in_the_public_menu(): void
    {
        [$owner, $restaurant] = $this->newRestaurantWithOwner();

        $this->actingAs($owner)->postJson("/api/v1/restaurants/{$restaurant->id}/products", [
            'category_id' => null, 'name' => 'Alloco', 'price_minor' => 100000,
            'preparation_minutes' => null, 'description' => null, 'is_available' => true, 'status' => 'active',
        ])->assertCreated();

        $response = $this->getJson("/api/v1/public/restaurants/{$restaurant->slug}/menu")->assertOk();
        $names = collect($response->json('data.categories'))->flatMap(fn ($c) => collect($c['products'])->pluck('name'));
        $this->assertContains('Alloco', $names->all());
    }

    public function test_client_page_preloads_the_dishes_of_a_new_restaurant(): void
    {
        [$owner, $restaurant] = $this->newRestaurantWithOwner();
        $this->actingAs($owner)->postJson("/api/v1/restaurants/{$restaurant->id}/products", [
            'category_id' => null, 'name' => 'Garba poisson', 'price_minor' => 250000, 'is_available' => true, 'status' => 'active',
        ])->assertCreated();

        $this->post('/logout');
        $this->get('/?restaurant='.$restaurant->slug)
            ->assertOk()
            ->assertSee('Garba poisson', false);
    }

    public function test_owner_is_warned_when_no_dish_is_visible_to_customers(): void
    {
        [$owner, $restaurant] = $this->newRestaurantWithOwner();
        $category = $restaurant->categories()->create(['name' => 'Masquée', 'slug' => 'masquee', 'is_active' => false]);
        $restaurant->products()->create(['category_id' => $category->id, 'name' => 'Garba', 'slug' => 'garba', 'price_minor' => 150000, 'status' => 'active', 'is_available' => true]);

        $this->actingAs($owner)
            ->get('/?view=restaurant&section=menu&restaurant='.$restaurant->slug)
            ->assertOk()
            ->assertSeeText('Vos clients ne voient encore aucun plat');
    }
}
