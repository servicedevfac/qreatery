<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Plus de « mode démonstration » : un visiteur non connecté ne voit jamais l'espace gérant,
 * la caisse ni l'écran cuisine, et aucune donnée inventée n'est affichée.
 */
class GuestSessionPrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_is_redirected_to_login_from_staff_spaces(): void
    {
        foreach ([
            '/?view=restaurant&restaurant=x',
            '/?view=restaurant',
            '/?view=restaurant&section=orders&restaurant=restaurant-repos',
            '/?view=pos&restaurant=restaurant-repos',
            '/?view=kds&restaurant=restaurant-repos',
        ] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_no_page_shows_demo_banner(): void
    {
        foreach (['/', '/login', '/?restaurant=restaurant-repos'] as $url) {
            $this->get($url)
                ->assertDontSee('Données factices')
                ->assertDontSee('Mode Démonstration');
        }

        $owner = User::query()->where('email', 'owner@repos.test')->firstOrFail();

        foreach (['dashboard', 'orders', 'menu', 'tables', 'reports', 'settings'] as $section) {
            $this->actingAs($owner)
                ->get('/?view=restaurant&section='.$section.'&restaurant=restaurant-repos')
                ->assertOk()
                ->assertDontSee('Données factices')
                ->assertDontSee('Mode Démonstration')
                ->assertDontSee('Session invité');
        }
    }

    public function test_account_without_restaurant_sees_simple_message(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/?view=restaurant&restaurant=restaurant-repos')
            ->assertOk()
            ->assertSee('Votre compte n\'est rattaché à aucun établissement. Contactez l\'administrateur.', false)
            ->assertSee('Se déconnecter')
            ->assertDontSee('Repos Restaurant');
    }

    public function test_member_cannot_open_another_restaurant(): void
    {
        Restaurant::create([
            'name' => 'Restaurant Secret VIP',
            'slug' => 'restaurant-secret-vip',
            'currency' => 'XOF',
            'timezone' => 'Africa/Abidjan',
            'status' => 'active',
        ]);
        $owner = User::query()->where('email', 'owner@repos.test')->firstOrFail();

        $this->actingAs($owner)->get('/?view=restaurant&section=orders&restaurant=restaurant-secret-vip')
            ->assertRedirect('/?view=restaurant&section=orders&restaurant=restaurant-repos');
    }

    public function test_authenticated_owner_sees_real_restaurant_data(): void
    {
        $restaurant = Restaurant::query()->where('slug', 'restaurant-repos')->firstOrFail();

        Order::create([
            'restaurant_id' => $restaurant->id,
            'number' => 'ORD-OWNER-REAL',
            'tracking_token' => Str::random(32),
            'mode' => 'dine_in',
            'preparation_status' => 'preparing',
            'payment_status' => 'paid',
            'customer_name' => 'Client Réel Propriétaire',
            'customer_phone' => '+225 01 02 03 04',
            'total_minor' => 450000,
            'subtotal_minor' => 450000,
            'tax_minor' => 0,
            'currency' => 'XOF',
        ]);

        $owner = User::query()->where('email', 'owner@repos.test')->firstOrFail();

        $this->actingAs($owner)->get('/?view=restaurant&restaurant=restaurant-repos')
            ->assertOk()
            ->assertSee('Client Réel Propriétaire');
    }
}
