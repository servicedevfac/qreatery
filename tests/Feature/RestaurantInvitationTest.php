<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\User;
use App\Notifications\RestaurantInvitationNotification;
use App\RestaurantRole;
use App\Services\RestaurantInvitationLinks;
use Illuminate\Contracts\Notifications\Dispatcher as NotificationDispatcher;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class RestaurantInvitationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_freshly_sent_invitation_opens_without_email_query_and_previous_link_survives_resend(): void
    {
        Notification::fake();
        [$owner, $restaurant] = $this->ownerContext();
        $user = User::factory()->create(['email' => 'Awa.Test@Example.com', 'last_login_at' => null]);
        $membership = RestaurantMembership::factory()->for($restaurant)->for($user)->create();
        $urls = [];
        foreach ([1, 2] as $attempt) {
            $this->actingAs($owner)->postJson("/api/v1/restaurants/{$restaurant->id}/members/{$membership->id}/invitation")->assertOk();
            $notification = Notification::sent($user, RestaurantInvitationNotification::class)->last();
            $urls[] = $notification->invitationUrl($user);
        }
        $this->app['auth']->forgetGuards();

        foreach ($urls as $url) {
            $this->assertNull(parse_url($url, PHP_URL_QUERY));
            $this->get($url)->assertOk()->assertSeeText('Créer mon compte')->assertSee($user->email);
            $this->get($url)->assertOk()->assertSeeText('Créer mon compte');
        }
        $this->assertDatabaseCount('restaurant_invitation_links', 2);
        $this->assertDatabaseMissing('restaurant_invitation_links', ['token_hash' => basename(parse_url($urls[0], PHP_URL_PATH))]);
    }

    public function test_autonomous_invitation_is_valid_for_seven_days_and_cannot_be_reused_after_acceptance(): void
    {
        $this->travelTo(now()->startOfSecond());
        $user = User::factory()->create(['last_login_at' => null]);
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->for($restaurant)->for($user)->create(['role' => RestaurantRole::Waiter]);
        $links = app(RestaurantInvitationLinks::class);
        $token = $links->create($user, $restaurant);
        $secondToken = $links->create($user, $restaurant);
        $this->travel(7 * 24 * 60 - 1)->minutes();
        $this->get('/invitation/'.$token)->assertOk()->assertSeeText('Créer mon compte');
        $this->get('/invitation/'.$token)->assertSee('aria-controls="invitation-password"', false)
            ->assertSee('aria-controls="invitation-password-confirmation"', false);

        $this->post('/invitation', [
            'token' => $token, 'email' => $user->email, 'name' => $user->name,
            'password' => 'Abcd1234', 'password_confirmation' => 'Abcd1234',
        ])->assertRedirect(RestaurantRole::Waiter->homeUrl($restaurant->slug));

        $this->assertTrue(Hash::check('Abcd1234', $user->fresh()->password));
        $this->get('/invitation/'.$token)->assertOk()->assertSeeText("Lien d'invitation expiré");
        $this->get('/invitation/'.$secondToken)->assertOk()->assertSeeText("Lien d'invitation expiré");
    }

    public function test_autonomous_invitation_expires_and_rejects_a_suspended_member_or_wrong_email(): void
    {
        $user = User::factory()->create(['last_login_at' => null]);
        $restaurant = Restaurant::factory()->create();
        $membership = RestaurantMembership::factory()->for($restaurant)->for($user)->create();
        $token = app(RestaurantInvitationLinks::class)->create($user, $restaurant);

        $this->post('/invitation', [
            'token' => $token, 'email' => 'other@example.com', 'name' => 'Other user',
            'password' => 'Abcd1234', 'password_confirmation' => 'Abcd1234',
        ])->assertSessionHasErrors('email');
        $this->assertFalse(Hash::check('Abcd1234', $user->fresh()->password));

        $membership->update(['is_active' => false]);
        $this->get('/invitation/'.$token)->assertOk()->assertSeeText("Lien d'invitation expiré");
        $membership->update(['is_active' => true]);
        $this->travel(7)->days();
        $this->travel(1)->minutes();
        $this->get('/invitation/'.$token)->assertOk()->assertSeeText("Lien d'invitation expiré");
    }

    public function test_owner_can_suspend_and_reactivate_a_collaborator_without_deleting_the_account(): void
    {
        [$owner, $restaurant] = $this->ownerContext();
        $user = User::factory()->create();
        $membership = RestaurantMembership::factory()->for($restaurant)->for($user)->create(['role' => RestaurantRole::Waiter]);

        $this->actingAs($owner)->postJson("/api/v1/restaurants/{$restaurant->id}/members/{$membership->id}/suspension")->assertNoContent();
        $this->assertModelExists($user);
        $this->assertModelExists($membership);
        $this->assertFalse($membership->fresh()->is_active);
        $this->get('/?view=restaurant&section=settings&restaurant='.$restaurant->slug)
            ->assertOk()->assertSee($user->email)->assertSeeText('Suspendu')->assertSeeText('Réactiver');

        $this->postJson("/api/v1/restaurants/{$restaurant->id}/members/{$membership->id}/reactivation")->assertOk();
        $this->assertTrue($membership->fresh()->is_active);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_invitation_survives_password_reset_and_cleanup_until_seven_days(): void
    {
        $this->travelTo(now()->startOfSecond());
        $sentAt = now();
        $user = User::factory()->create(['last_login_at' => null]);
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->for($restaurant)->for($user)->create();
        $token = Password::broker('invitations')->createToken($user);
        $notification = new RestaurantInvitationNotification($restaurant, RestaurantRole::Waiter, 'Owner', $token);

        Password::broker('users')->createToken($user);
        $this->travel(2)->hours();
        $this->artisan('auth:clear-resets')->assertSuccessful();

        $this->travelTo($sentAt->copy()->addDays(7)->subMinute());
        $this->get($notification->invitationUrl($user))->assertOk()->assertSeeText('Créer mon compte');

        $this->travelTo($sentAt->copy()->addDays(7)->addMinute());
        $this->get($notification->invitationUrl($user))->assertOk()->assertSeeText("Lien d'invitation expiré");
        $this->assertModelExists($user);
    }

    public function test_failed_resend_does_not_invalidate_the_previous_invitation(): void
    {
        [$owner, $restaurant] = $this->ownerContext();
        $user = User::factory()->create(['last_login_at' => null]);
        $membership = RestaurantMembership::factory()->for($restaurant)->for($user)->create();
        $links = app(RestaurantInvitationLinks::class);
        $token = $links->create($user, $restaurant);
        $this->mock(NotificationDispatcher::class)->shouldReceive('send')->andThrow(new RuntimeException('SMTP unavailable'));

        $this->actingAs($owner)->postJson("/api/v1/restaurants/{$restaurant->id}/members/{$membership->id}/invitation")
            ->assertServiceUnavailable();

        $this->assertSame($user->id, $links->resolve($token)?->user_id);
        $this->assertModelExists($user);
        $this->assertTrue($membership->fresh()->is_active);
    }

    public function test_legacy_invitation_cannot_reactivate_a_suspended_collaborator(): void
    {
        $user = User::factory()->create(['is_active' => false, 'last_login_at' => null]);
        $restaurant = Restaurant::factory()->create();
        $membership = RestaurantMembership::factory()->for($restaurant)->for($user)->create(['is_active' => false]);
        $token = Password::broker('invitations')->createToken($user);
        $notification = new RestaurantInvitationNotification($restaurant, RestaurantRole::Waiter, 'Owner', $token);

        $this->get($notification->invitationUrl($user))->assertOk()->assertSeeText("Lien d'invitation expiré");
        $this->post('/invitation', [
            'token' => $token, 'restaurant' => $restaurant->slug, 'email' => $user->email,
            'name' => $user->name, 'password' => 'Abcd1234', 'password_confirmation' => 'Abcd1234',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertFalse($user->fresh()->is_active);
        $this->assertFalse($membership->fresh()->is_active);
        $this->assertFalse(Hash::check('Abcd1234', $user->fresh()->password));
    }

    public function test_migration_preserves_existing_pending_invitation_tokens(): void
    {
        $user = User::factory()->create(['last_login_at' => null]);
        $token = Password::broker('users')->createToken($user);
        $this->travel(2)->hours();
        $migration = require database_path('migrations/2026_12_07_155651_create_invitation_tokens_table.php');
        $migration->down();
        $migration->up();

        $this->assertTrue(Password::broker('invitations')->tokenExists($user, $token));
        $this->assertModelExists($user);
    }

    public function test_invitation_email_uses_each_restaurants_color_name_and_logo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['name' => 'Awa']);

        foreach (['#2563EB', '#16A34A'] as $color) {
            $restaurant = Restaurant::factory()->create([
                'name' => 'Chez Awa', 'logo_path' => 'logos/awa.png', 'settings' => ['brand_color' => $color],
            ]);
            foreach (['invitation-token', null] as $token) {
                $notification = new RestaurantInvitationNotification($restaurant, RestaurantRole::Waiter, 'Koffi', $token);
                $message = $notification->toMail($user);
                $html = (string) $message->render();

                $this->assertStringContainsString('background-color:'.$color, $html);
                $this->assertStringContainsString('Chez Awa', $html);
                $this->assertStringContainsString(Storage::disk('public')->url('logos/awa.png'), $html);
                $this->assertStringContainsString('Bonjour Awa', $html);
                $this->assertStringContainsString($token === null ? 'Me connecter' : 'Créer mon compte', $html);
                $this->assertStringContainsString($token === null ? url('/login') : 'invitation-token', $html);

                $text = view('auth.invitation-email-text', $message->data())->render();
                $this->assertStringContainsString('Chez Awa', $text);
                $this->assertStringContainsString($message->actionUrl, $text);
            }
        }
    }

    public function test_invitation_page_uses_the_inviting_restaurant_when_collaborator_has_multiple_memberships(): void
    {
        $user = User::factory()->create();
        $otherRestaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->for($otherRestaurant)->for($user)->create();
        $restaurant = Restaurant::factory()->create([
            'name' => 'Restaurant Bleu', 'logo_path' => 'logos/bleu.png', 'settings' => ['brand_color' => '#2563EB'],
        ]);
        RestaurantMembership::factory()->for($restaurant)->for($user)->create(['role' => RestaurantRole::Waiter]);
        $token = Password::broker('invitations')->createToken($user);
        $notification = new RestaurantInvitationNotification($restaurant, RestaurantRole::Waiter, 'Le propriétaire', $token);

        $this->get($notification->invitationUrl($user))
            ->assertOk()
            ->assertSeeText('Restaurant Bleu')
            ->assertSee('--color-brand-orange:#2563EB', false)
            ->assertSee('logos/bleu.png', false)
            ->assertSee('name="restaurant" value="'.$restaurant->slug.'"', false);

        $this->post('/invitation', [
            'token' => $token, 'restaurant' => $restaurant->slug, 'email' => $user->email,
            'name' => $user->name, 'password' => 'Abcd1234', 'password_confirmation' => 'Abcd1234',
        ])->assertRedirect(RestaurantRole::Waiter->homeUrl($restaurant->slug));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invited_collaborator_creates_account_from_email_and_lands_in_own_space(): void
    {
        Notification::fake();
        [$owner, $restaurant] = $this->ownerContext('chez-awa');

        $this->actingAs($owner)
            ->postJson("/api/v1/restaurants/{$restaurant->id}/members", [
                'name' => 'Koffi Yao',
                'email' => 'koffi@gmail.com',
                'role' => 'kitchen',
            ])
            ->assertCreated();

        $cook = User::query()->where('email', 'koffi@gmail.com')->firstOrFail();
        $invitationUrl = null;
        Notification::assertSentTo($cook, RestaurantInvitationNotification::class, function (RestaurantInvitationNotification $notification) use ($cook, &$invitationUrl): bool {
            $invitationUrl = $notification->invitationUrl($cook);

            return $notification->token !== null
                && str_contains($notification->toMail($cook)->subject, $notification->restaurant->name);
        });

        $this->app['auth']->forgetGuards();

        $this->get($invitationUrl)
            ->assertOk()
            ->assertSeeText('Créer mon compte')
            ->assertSee('koffi@gmail.com');

        $token = basename(parse_url($invitationUrl, PHP_URL_PATH));
        $this->post('/invitation', [
            'token' => $token,
            'email' => 'koffi@gmail.com',
            'name' => 'Koffi Yao Kouamé',
            'password' => 'Abcd123',
            'password_confirmation' => 'Abcd123',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertFalse(Hash::check('Abcd123', $cook->fresh()->password));

        $this->post('/invitation', [
            'token' => $token,
            'email' => 'koffi@gmail.com',
            'name' => 'Koffi Yao Kouamé',
            'password' => 'Abcd1234',
            'password_confirmation' => 'Abcd1234',
        ])->assertRedirect('/?view=kds&restaurant=chez-awa');

        $this->assertAuthenticatedAs($cook, 'web');
        $cook->refresh();
        $this->assertSame('Koffi Yao Kouamé', $cook->name);
        $this->assertTrue(Hash::check('Abcd1234', $cook->password));
        $this->assertNotNull($cook->email_verified_at);
    }

    public function test_invalid_invitation_token_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'awa@gmail.com', 'last_login_at' => null]);

        $this->get('/invitation/jeton-invalide?email=awa@gmail.com')
            ->assertOk()
            ->assertSeeText("Lien d'invitation expiré");

        $this->from('/invitation/jeton-invalide?email=awa@gmail.com')
            ->post('/invitation', [
                'token' => 'jeton-invalide',
                'email' => 'awa@gmail.com',
                'name' => 'Awa',
                'password' => 'NouveauPass2026',
                'password_confirmation' => 'NouveauPass2026',
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertFalse(Hash::check('NouveauPass2026', $user->fresh()->password));
    }

    public function test_collaborator_who_already_has_an_account_receives_a_login_link(): void
    {
        Notification::fake();
        [$owner, $restaurant] = $this->ownerContext();
        $existing = User::factory()->create(['email' => 'deja@gmail.com', 'last_login_at' => now()]);

        $this->actingAs($owner)
            ->postJson("/api/v1/restaurants/{$restaurant->id}/members", [
                'name' => 'Déjà Inscrit',
                'email' => 'deja@gmail.com',
                'role' => 'cashier',
            ])
            ->assertCreated();

        Notification::assertSentTo($existing, RestaurantInvitationNotification::class, fn (RestaurantInvitationNotification $notification) => $notification->token === null);
    }

    public function test_suspended_collaborator_stays_in_team_and_can_be_invited_again(): void
    {
        Notification::fake();
        [$owner, $restaurant] = $this->ownerContext('equipe-resto');
        $waiter = User::factory()->create(['name' => 'Serveur Retiré', 'email' => 'serveur@gmail.com']);
        $membership = RestaurantMembership::factory()->for($restaurant)->for($waiter)->create(['role' => RestaurantRole::Waiter]);

        $this->actingAs($owner)
            ->deleteJson("/api/v1/restaurants/{$restaurant->id}/members/{$membership->id}")
            ->assertNoContent();

        $this->actingAs($owner)
            ->get('/?view=restaurant&section=settings&restaurant=equipe-resto')
            ->assertOk()
            ->assertSee('serveur@gmail.com')->assertSeeText('Suspendu')->assertSeeText('Réactiver');

        $this->actingAs($owner)
            ->postJson("/api/v1/restaurants/{$restaurant->id}/members", [
                'name' => 'Serveur Retiré',
                'email' => 'serveur@gmail.com',
                'role' => 'cashier',
            ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'cashier');

        $this->assertSame(1, $restaurant->memberships()->where('user_id', $waiter->id)->count());
        $this->assertTrue($membership->fresh()->is_active);
        $this->assertTrue($waiter->fresh()->is_active);
    }

    public function test_collaborators_are_kept_in_their_own_space(): void
    {
        [, $restaurant] = $this->ownerContext('espaces-resto');
        $cashier = $this->memberWithRole($restaurant, RestaurantRole::Cashier);
        $cook = $this->memberWithRole($restaurant, RestaurantRole::Kitchen);
        $waiter = $this->memberWithRole($restaurant, RestaurantRole::Waiter);

        $this->actingAs($cashier)
            ->get('/?view=restaurant&restaurant=espaces-resto')
            ->assertRedirect('/?view=pos&restaurant=espaces-resto');
        $this->actingAs($cashier)
            ->get('/?view=kds&restaurant=espaces-resto')
            ->assertRedirect('/?view=pos&restaurant=espaces-resto');

        $this->actingAs($cook)
            ->get('/?view=pos&restaurant=espaces-resto')
            ->assertRedirect('/?view=kds&restaurant=espaces-resto');

        $this->actingAs($waiter)
            ->get('/?view=restaurant&section=settings&restaurant=espaces-resto')
            ->assertRedirect('/?view=restaurant&section=orders&restaurant=espaces-resto');
        $this->actingAs($waiter)
            ->get('/?view=restaurant&section=orders&restaurant=espaces-resto')
            ->assertOk()
            ->assertDontSeeText('Équipe & Paramètres')
            ->assertDontSeeText('Rapports & Ventes');
    }

    public function test_owner_can_open_every_dashboard(): void
    {
        [$owner] = $this->ownerContext('tout-voir');

        foreach ([
            '/?view=restaurant&restaurant=tout-voir',
            '/?view=restaurant&section=settings&restaurant=tout-voir',
            '/?view=restaurant&section=reports&restaurant=tout-voir',
            '/?view=pos&restaurant=tout-voir',
            '/?view=kds&restaurant=tout-voir',
        ] as $url) {
            $this->actingAs($owner)->get($url)->assertOk()->assertSee('data-theme-toggle', false);
        }

        $this->actingAs($owner)
            ->get('/?view=restaurant&restaurant=tout-voir')
            ->assertSeeText('Équipe & Paramètres')
            ->assertSeeText('Caisse')
            ->assertSeeText('Écran cuisine');
    }

    public function test_member_is_added_even_when_the_invitation_email_cannot_be_sent(): void
    {
        [$owner, $restaurant] = $this->ownerContext();
        $this->mock(NotificationDispatcher::class)
            ->shouldReceive('send')
            ->andThrow(new RuntimeException('Expected response code 250 but got code "550"'));

        $this->actingAs($owner)
            ->postJson("/api/v1/restaurants/{$restaurant->id}/members", [
                'name' => 'Ben K',
                'email' => 'ben@gmail.com',
                'role' => 'cashier',
            ])
            ->assertCreated()
            ->assertJsonPath('meta.invitation_sent', false);

        $this->assertTrue($restaurant->memberships()->whereHas('user', fn ($query) => $query->where('email', 'ben@gmail.com'))->exists());

        $membership = $restaurant->memberships()->whereHas('user', fn ($query) => $query->where('email', 'ben@gmail.com'))->firstOrFail();
        $this->actingAs($owner)
            ->postJson("/api/v1/restaurants/{$restaurant->id}/members/{$membership->id}/invitation")
            ->assertStatus(503);
    }

    public function test_owner_can_resend_an_invitation(): void
    {
        Notification::fake();
        [$owner, $restaurant] = $this->ownerContext('renvoi-resto');
        $cashier = User::factory()->create(['email' => 'caisse@gmail.com', 'last_login_at' => null]);
        $membership = RestaurantMembership::factory()->for($restaurant)->for($cashier)->create(['role' => RestaurantRole::Cashier]);

        $this->actingAs($owner)
            ->get('/?view=restaurant&section=settings&restaurant=renvoi-resto')
            ->assertOk()
            ->assertSee('btn-resend-invitation', false);

        $this->actingAs($owner)
            ->postJson("/api/v1/restaurants/{$restaurant->id}/members/{$membership->id}/invitation")
            ->assertOk();

        Notification::assertSentTo($cashier, RestaurantInvitationNotification::class, fn (RestaurantInvitationNotification $notification) => $notification->token !== null);
    }

    /** @return array{User, Restaurant} */
    private function ownerContext(string $slug = 'mon-resto'): array
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create(['slug' => $slug]);
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();

        return [$owner, $restaurant];
    }

    private function memberWithRole(Restaurant $restaurant, RestaurantRole $role): User
    {
        $user = User::factory()->create();
        RestaurantMembership::factory()->for($restaurant)->for($user)->create([
            'role' => $role,
            'permissions' => $role->defaultPermissions(),
        ]);

        return $user;
    }
}
