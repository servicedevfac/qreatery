<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RestaurantInternalManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->where('email', 'owner@repos.test')->firstOrFail());
    }

    public function test_restaurant_dashboard_renders_successfully(): void
    {
        $response = $this->get('/?view=restaurant&restaurant=restaurant-repos');
        $response->assertOk()
            ->assertSee('Tableau de bord')
            ->assertSee('Actions Rapides du Restaurant')
            ->assertSee('Caisse POS Tactile')
            ->assertSee('Écran Cuisine KDS');
    }

    public function test_restaurant_menu_section_renders_successfully(): void
    {
        $response = $this->get('/?view=restaurant&section=menu&restaurant=restaurant-repos');
        $response->assertOk()
            ->assertSee('Plats &amp; Boissons', false)
            ->assertSee('Catégories')
            ->assertSee('Options &amp; Suppléments', false)
            ->assertSee('Burger Qreatery Signature');
    }

    public function test_restaurant_tables_section_renders_successfully(): void
    {
        $response = $this->get('/?view=restaurant&section=tables&restaurant=restaurant-repos');
        $response->assertOk()
            ->assertSee('Tables &amp; QR codes', false)
            ->assertSee('QR code « À emporter »', false)
            ->assertSee('Table 1');
    }

    public function test_restaurant_orders_section_renders_successfully(): void
    {
        $response = $this->get('/?view=restaurant&section=orders&restaurant=restaurant-repos');
        $response->assertOk()
            ->assertSee('Gestion des Commandes')
            ->assertSee('N° Commande')
            ->assertSee('ORD-2026-0001');
    }

    public function test_restaurant_reports_section_renders_successfully(): void
    {
        $response = $this->get('/?view=restaurant&section=reports&restaurant=restaurant-repos');
        $response->assertOk()
            ->assertSee('Rapports &amp; Performances Financières', false)
            ->assertSee('Chiffre d\'affaires', false)
            ->assertSee('Télécharger PDF');
    }

    public function test_restaurant_settings_section_renders_successfully(): void
    {
        $response = $this->get('/?view=restaurant&section=settings&restaurant=restaurant-repos');
        $response->assertOk()
            ->assertSee('Configuration de l\'Établissement', false)
            ->assertSee('Équipe du Restaurant')
            ->assertSee('owner@repos.test')
            ->assertSee('Horaires de Service Hebdomadaires');
    }
}
