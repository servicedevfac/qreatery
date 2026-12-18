<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PasswordResetEmailTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_reset_email_is_personalized_in_html_and_plain_text_with_the_restaurant_color(): void
    {
        config(['auth.passwords.users.expire' => 45]);
        $user = User::factory()->create(['name' => 'Awa <script>alert(1)</script>']);
        $restaurant = Restaurant::factory()->create(['name' => 'PALMER DELICE', 'settings' => ['brand_color' => '#0D9488']]);
        RestaurantMembership::factory()->owner()->for($restaurant)->for($user)->create();
        $mail = (new ResetPassword('test-token'))->toMail($user);
        $html = view($mail->view['html'], $mail->data())->render();
        $plain = view($mail->view['text'], $mail->data())->render();

        $this->assertSame('Réinitialisez votre mot de passe — PALMER DELICE', $mail->subject);
        $this->assertStringContainsString('#0D9488', $html);
        $this->assertStringContainsString('45 minutes', $html);
        $this->assertStringContainsString('Bonjour Awa', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('Choisir mon nouveau mot de passe', $html);
        $this->assertStringContainsString('PALMER DELICE', $plain);
        $this->assertStringContainsString($mail->actionUrl, $plain);
        $this->assertStringContainsString('email=', $mail->actionUrl);
    }

    public function test_platform_admin_and_users_with_multiple_restaurants_receive_qreatery_branding(): void
    {
        $user = User::factory()->create(['name' => 'Sory']);
        RestaurantMembership::factory()->for($user)->count(2)->create(['is_active' => true]);
        $this->assertSame('Réinitialisez votre mot de passe — Qreatery', (new ResetPassword('token'))->toMail($user)->subject);
        $admin = User::factory()->platformAdmin()->create();
        $this->assertSame('Réinitialisez votre mot de passe — Qreatery', (new ResetPassword('token'))->toMail($admin)->subject);
    }
}
