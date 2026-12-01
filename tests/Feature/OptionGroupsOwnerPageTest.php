<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OptionGroupsOwnerPageTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function owner(Restaurant $restaurant): User
    {
        $owner = User::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();

        return $owner;
    }

    public function test_options_tab_offers_creation_when_empty(): void
    {
        $restaurant = Restaurant::factory()->create(['slug' => 'sans-options']);

        $this->actingAs($this->owner($restaurant))
            ->get('/?view=restaurant&section=menu&restaurant=sans-options')
            ->assertOk()
            ->assertSeeText('Aucun groupe d\'options pour le moment')
            ->assertSee('btn-open-create-option-group', false)
            ->assertSee('id="modal-option-group"', false)
            ->assertSeeText('Nouveau groupe d\'options');
    }

    public function test_options_tab_lists_groups_with_edit_data_and_linked_dishes(): void
    {
        $restaurant = Restaurant::factory()->create(['slug' => 'avec-options']);
        $owner = $this->owner($restaurant);
        $group = $restaurant->optionGroups()->create(['name' => 'Suppléments', 'minimum_selections' => 0, 'maximum_selections' => 3, 'is_active' => true]);
        $group->options()->create(['name' => 'Fromage', 'price_delta_minor' => 50000, 'is_active' => true]);
        $product = $restaurant->products()->create(['name' => 'Burger', 'slug' => 'burger', 'price_minor' => 400000, 'status' => 'active', 'is_available' => true]);
        $product->optionGroups()->attach($group->id);

        $this->actingAs($owner)
            ->get('/?view=restaurant&section=menu&restaurant=avec-options')
            ->assertOk()
            ->assertSeeText('Suppléments')
            ->assertSeeText('Fromage')
            ->assertSeeText('+500 FCFA')
            ->assertSeeText('Proposé sur 1 plat(s)')
            ->assertSee('btn-edit-option-group', false)
            ->assertSee('btn-delete-option-group', false)
            ->assertDontSeeText('Aucun groupe d\'options pour le moment');
    }
}
