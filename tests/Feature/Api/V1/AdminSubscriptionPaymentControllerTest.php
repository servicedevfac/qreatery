<?php

namespace Tests\Feature\Api\V1;

use App\Models\Plan;
use App\Models\RestaurantMembership;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Notifications\SubscriptionPaymentFailedNotification;
use App\Notifications\SubscriptionStatusChangedNotification;
use App\SubscriptionStatus;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminSubscriptionPaymentControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['active'])]
    #[TestWith(['expired'])]
    #[TestWith(['grace_period'])]
    #[TestWith(['suspended'])]
    public function test_complete_payment_renews_an_overdue_subscription_once(string $status): void
    {
        Notification::fake();
        $this->travelTo(new \DateTimeImmutable('2026-12-18 12:00:00 UTC'));
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->create();
        $plan = Plan::factory()->create(['price_minor' => 1500000, 'billing_period' => 'day', 'billing_interval' => 2]);
        $subscription = Subscription::factory()->for($plan)->create(['status' => $status, 'starts_at' => now()->subDays(9), 'ends_at' => now()->subDays(7), 'grace_ends_at' => now()->subDays(4)]);
        RestaurantMembership::factory()->owner()->for($subscription->restaurant)->for($owner)->create();
        $payload = ['amount_minor' => 1500000, 'currency' => 'XOF', 'method' => 'cash', 'idempotency_key' => 'renew-overdue-subscription', 'status' => 'succeeded'];
        $url = "/api/v1/admin/subscriptions/{$subscription->id}/payments";

        $this->actingAs($admin)->postJson($url, $payload)->assertCreated();
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->effectiveStatus());
        $this->assertSame('2026-12-20 12:00:00', $subscription->fresh()->ends_at->toDateTimeString());
        $this->assertSame('2026-12-23 12:00:00', $subscription->fresh()->grace_ends_at->toDateTimeString());
        $this->postJson($url, $payload)->assertCreated();
        $this->assertDatabaseCount('subscription_payments', 1);
        $this->assertDatabaseCount('subscription_status_histories', 1);
        $this->getJson('/api/v1/admin/subscriptions/'.$subscription->id)->assertOk()->assertJsonPath('data.status', 'active');
        Notification::assertSentToTimes($owner, SubscriptionStatusChangedNotification::class, 1);
        $this->travelBack();
    }

    public function test_partial_failed_and_pending_payments_do_not_activate_until_the_balance_is_paid(): void
    {
        Notification::fake();
        $admin = User::factory()->platformAdmin()->create();
        $plan = Plan::factory()->create(['price_minor' => 1000000]);
        $subscription = Subscription::factory()->for($plan)->create(['status' => 'expired', 'ends_at' => now()->subDays(2), 'grace_ends_at' => null]);
        SubscriptionPayment::factory()->for($subscription)->create(['amount_minor' => 1000000, 'status' => 'succeeded', 'created_at' => now()->subDays(3)]);
        $url = "/api/v1/admin/subscriptions/{$subscription->id}/payments";
        $this->actingAs($admin);
        foreach (['failed', 'pending', 'succeeded'] as $status) {
            $this->postJson($url, ['amount_minor' => 400000, 'currency' => 'XOF', 'method' => 'cash', 'idempotency_key' => 'partial-renew-'.$status, 'status' => $status, 'failure_reason' => 'Test refus'])
                ->assertCreated();
            $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
        }
        $this->postJson($url, ['amount_minor' => 600000, 'currency' => 'XOF', 'method' => 'cash', 'idempotency_key' => 'partial-renew-balance', 'status' => 'succeeded'])->assertCreated();
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
    }

    #[TestWith(['active'])]
    #[TestWith(['suspended'])]
    #[TestWith(['trialing'])]
    public function test_paying_a_valid_subscription_preserves_its_end_date_and_reusing_a_key_is_rejected(string $status): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $subscription = Subscription::factory()->create(['status' => $status, 'starts_at' => now()->subDay()]);
        $endsAt = $subscription->ends_at->toDateTimeString();
        $payload = ['amount_minor' => $subscription->plan->price_minor, 'currency' => 'XOF', 'method' => 'cash', 'idempotency_key' => 'valid-period-payment', 'status' => 'succeeded'];
        $url = "/api/v1/admin/subscriptions/{$subscription->id}/payments";
        $this->actingAs($admin)->postJson($url, $payload)->assertCreated();
        $this->assertSame($endsAt, $subscription->fresh()->ends_at->toDateTimeString());
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
        $this->postJson($url, [...$payload, 'amount_minor' => $payload['amount_minor'] + 1])->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');
        $this->postJson($url, [...$payload, 'idempotency_key' => 'wrong-currency-payment', 'currency' => 'EUR'])->assertUnprocessable()->assertJsonValidationErrors('currency');
        $this->assertDatabaseCount('subscription_payments', 1);
    }

    public function test_a_payment_on_a_cancelled_subscription_does_not_reopen_it(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $subscription = Subscription::factory()->create(['status' => 'cancelled']);
        $this->actingAs($admin)->postJson("/api/v1/admin/subscriptions/{$subscription->id}/payments", [
            'amount_minor' => $subscription->plan->price_minor, 'currency' => 'XOF', 'method' => 'cash', 'idempotency_key' => 'cancelled-subscription-payment', 'status' => 'succeeded',
        ])->assertCreated();
        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->fresh()->status);
    }

    public function test_admin_can_record_successful_subscription_payment(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $subscription = Subscription::factory()->create();

        $response = $this->actingAs($admin)->postJson("/api/v1/admin/subscriptions/{$subscription->id}/payments", [
            'amount_minor' => 2500000,
            'currency' => 'xof',
            'method' => 'mobile_money',
            'transaction_reference' => 'OM-2026-0001',
            'idempotency_key' => 'subscription-payment-0001',
            'status' => 'succeeded',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.amount_minor', 2500000)
            ->assertJsonPath('data.currency', 'XOF')
            ->assertJsonPath('data.status', 'succeeded')
            ->assertJsonPath('data.recorder.id', $admin->id);
        $this->assertNotNull(SubscriptionPayment::query()->firstOrFail()->paid_at);
    }

    public function test_idempotency_key_does_not_create_duplicate_payment(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $subscription = Subscription::factory()->create();
        $payload = [
            'amount_minor' => 1500000,
            'currency' => 'XOF',
            'method' => 'bank_transfer',
            'transaction_reference' => 'BANK-0002',
            'idempotency_key' => 'subscription-payment-0002',
            'status' => 'succeeded',
        ];

        $first = $this->actingAs($admin)->postJson("/api/v1/admin/subscriptions/{$subscription->id}/payments", $payload);
        $second = $this->actingAs($admin)->postJson("/api/v1/admin/subscriptions/{$subscription->id}/payments", $payload);

        $first->assertCreated();
        $second->assertCreated()->assertJsonPath('data.id', $first->json('data.id'));
        $this->assertDatabaseCount('subscription_payments', 1);
    }

    public function test_failed_payment_requires_failure_reason(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $subscription = Subscription::factory()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/subscriptions/{$subscription->id}/payments", [
            'amount_minor' => 1500000,
            'currency' => 'XOF',
            'method' => 'mobile_money',
            'idempotency_key' => 'subscription-payment-0003',
            'status' => 'failed',
        ])->assertUnprocessable()->assertJsonValidationErrors('failure_reason');
    }

    public function test_admin_can_list_subscription_payments(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $subscription = Subscription::factory()->create();
        $payment = SubscriptionPayment::factory()->for($subscription)->create([
            'amount_minor' => 3500000,
            'status' => 'succeeded',
        ]);

        $this->actingAs($admin)
            ->getJson("/api/v1/admin/subscriptions/{$subscription->id}/payments")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $payment->id)
            ->assertJsonPath('data.0.amount_minor', 3500000);
    }

    public function test_failed_payment_immediately_alerts_restaurant_and_platform_admins(): void
    {
        Notification::fake();
        $admin = User::factory()->platformAdmin()->create();
        $owner = User::factory()->create();
        $subscription = Subscription::factory()->create();
        RestaurantMembership::factory()->owner()->for($subscription->restaurant)->for($owner)->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/subscriptions/{$subscription->id}/payments", [
            'amount_minor' => 1500000,
            'currency' => 'XOF',
            'method' => 'mobile_money',
            'idempotency_key' => 'subscription-payment-failed-alert',
            'status' => 'failed',
            'failure_reason' => 'Solde insuffisant',
        ])->assertCreated();

        Notification::assertSentTo([$owner, $admin], SubscriptionPaymentFailedNotification::class);
        $this->assertNotNull(SubscriptionPayment::query()->firstOrFail()->failure_notified_at);
    }
}
