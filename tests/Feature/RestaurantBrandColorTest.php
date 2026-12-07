<?php

namespace Tests\Feature;

use App\Models\QrCode;
use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RestaurantBrandColorTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_owner_can_choose_the_color_of_the_restaurant_pages(): void
    {
        [$owner, $restaurant] = $this->ownerContext();

        $this->actingAs($owner)
            ->patchJson("/api/v1/restaurants/{$restaurant->id}/configuration", ['brand_color' => '#2563eb'])
            ->assertOk();

        $this->assertSame('#2563EB', $restaurant->fresh()->settings['brand_color']);
    }

    public function test_color_too_light_for_white_text_is_refused(): void
    {
        [$owner, $restaurant] = $this->ownerContext();

        $this->actingAs($owner)
            ->patchJson("/api/v1/restaurants/{$restaurant->id}/configuration", ['brand_color' => '#FACC15'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('brand_color');

        $this->actingAs($owner)
            ->patchJson("/api/v1/restaurants/{$restaurant->id}/configuration", ['brand_color' => 'red; } body { display:none'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('brand_color');

        $this->assertArrayNotHasKey('brand_color', $restaurant->fresh()->settings ?? []);
    }

    public function test_manager_cannot_change_the_color(): void
    {
        $manager = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->manager()->for($restaurant)->for($manager)->create();

        $this->actingAs($manager)
            ->patchJson("/api/v1/restaurants/{$restaurant->id}/configuration", ['brand_color' => '#2563EB'])
            ->assertForbidden();
    }

    public function test_chosen_color_is_applied_to_the_restaurant_pages(): void
    {
        [$owner, $restaurant] = $this->ownerContext('resto-bleu', ['brand_color' => '#2563EB']);
        $qrCode = QrCode::factory()->for($restaurant)->create();

        foreach ([
            '/?view=restaurant&restaurant=resto-bleu',
            '/?view=pos&restaurant=resto-bleu',
            '/?view=kds&restaurant=resto-bleu',
        ] as $url) {
            $this->actingAs($owner)->get($url)->assertOk()->assertSee('--color-brand-orange:#2563EB', false);
        }

        $this->app['auth']->forgetGuards();
        $this->get('/?restaurant=resto-bleu')->assertOk()->assertSee('--color-brand-orange:#2563EB', false);
        $this->get('/?qr='.$qrCode->token)->assertOk()->assertSee('--color-brand-orange:#2563EB', false);
    }

    public function test_restaurant_without_custom_color_keeps_the_default_orange(): void
    {
        $this->ownerContext('resto-orange');

        $this->get('/?restaurant=resto-orange')
            ->assertOk()
            ->assertDontSee('restaurant-brand-color', false);
    }

    public function test_settings_page_shows_the_color_picker_to_the_owner(): void
    {
        [$owner] = $this->ownerContext('resto-reglages');

        $this->actingAs($owner)
            ->get('/?view=restaurant&section=settings&restaurant=resto-reglages')
            ->assertOk()
            ->assertSeeText('Couleur de vos pages')
            ->assertSee('brand-color-preset', false);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array{User, Restaurant}
     */
    private function ownerContext(string $slug = 'mon-resto', array $settings = []): array
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create(['slug' => $slug, 'settings' => $settings]);
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();

        return [$owner, $restaurant];
    }
}
