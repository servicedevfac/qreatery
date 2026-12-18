<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ResetPasswordControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_password_reset_accepts_eight_characters_and_rejects_reusing_the_link(): void
    {
        $user = User::factory()->create();
        $payload = ['email' => $user->email, 'token' => Password::createToken($user), 'password' => 'Abcdef12', 'password_confirmation' => 'Abcdef12'];
        $this->postJson('/api/v1/auth/reset-password', $payload)->assertOk();
        $this->assertTrue(Hash::check('Abcdef12', $user->fresh()->password));
        $this->postJson('/api/v1/auth/reset-password', $payload)->assertUnprocessable();
    }

    public function test_valid_token_resets_password_and_revokes_tokens(): void
    {
        $user = User::factory()->create(['email' => 'awa@example.com']);
        $user->createToken('mobile');
        $token = Password::createToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'AWA@EXAMPLE.COM',
            'token' => $token,
            'password' => 'NewSecretPass123',
            'password_confirmation' => 'NewSecretPass123',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewSecretPass123', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_invited_member_is_verified_after_setting_password(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'koffi@example.com']);
        $token = Password::createToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'koffi@example.com',
            'token' => $token,
            'password' => 'NewSecretPass123',
            'password_confirmation' => 'NewSecretPass123',
        ])->assertOk();

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_invalid_token_is_rejected(): void
    {
        User::factory()->create(['email' => 'awa@example.com']);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'awa@example.com',
            'token' => 'invalid-token',
            'password' => 'NewSecretPass123',
            'password_confirmation' => 'NewSecretPass123',
        ])->assertUnprocessable();
    }
}
