<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\SubscriptionStatus;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ReconcilePaidSubscriptionsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_deployment_reactivates_previously_paid_subscriptions_without_new_payments_or_replaying_them(): void
    {
        $this->travelTo(new \DateTimeImmutable('2026-12-18 12:00:00 UTC'));
        $plan = Plan::factory()->create(['price_minor' => 1000000, 'billing_period' => 'month', 'billing_interval' => 1]);
        $subscription = Subscription::factory()->for($plan)->create(['status' => 'expired', 'ends_at' => now()->subDays(8), 'grace_ends_at' => now()->subDay()]);
        SubscriptionPayment::factory()->for($subscription)->create(['status' => 'succeeded', 'currency' => 'XOF', 'amount_minor' => 400000, 'created_at' => now()->subDays(10)]);
        SubscriptionPayment::factory()->for($subscription)->create(['status' => 'succeeded', 'currency' => 'XOF', 'amount_minor' => 600000, 'created_at' => now()->subDays(9)]);
        $migration = require database_path('migrations/2026_12_18_101233_reconcile_previously_paid_subscriptions.php');
        $migration->up();

        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->effectiveStatus());
        $this->assertSame('2027-01-18 12:00:00', $subscription->fresh()->ends_at->toDateTimeString());
        $this->assertDatabaseCount('subscription_payments', 2);
        $this->assertDatabaseCount('subscription_status_histories', 1);
        $migration->up();
        $this->assertDatabaseCount('subscription_status_histories', 1);
        $this->travelTo(new \DateTimeImmutable('2027-02-18 12:00:00 UTC'));
        $this->artisan('subscriptions:reconcile-payments')->assertSuccessful();
        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->effectiveStatus());
        $this->assertDatabaseCount('subscription_payments', 2);
        $this->travelBack();
    }

    public function test_reconciliation_ignores_partial_wrong_currency_failed_cancelled_and_superseded_subscriptions(): void
    {
        $plan = Plan::factory()->create(['price_minor' => 1000000]);
        foreach ([['expired', 'succeeded', 'XOF', 400000], ['expired', 'failed', 'XOF', 1000000], ['expired', 'pending', 'XOF', 1000000], ['expired', 'succeeded', 'EUR', 1000000], ['cancelled', 'succeeded', 'XOF', 1000000]] as [$status, $paymentStatus, $currency, $amount]) {
            $subscription = Subscription::factory()->for($plan)->create(['status' => $status, 'ends_at' => now()->subDays(8), 'grace_ends_at' => null]);
            SubscriptionPayment::factory()->for($subscription)->create(['status' => $paymentStatus, 'currency' => $currency, 'amount_minor' => $amount]);
        }
        $old = Subscription::factory()->for($plan)->create(['status' => 'expired']);
        SubscriptionPayment::factory()->for($old)->create(['status' => 'succeeded', 'currency' => 'XOF', 'amount_minor' => 1000000]);
        Subscription::factory()->for($old->restaurant)->for($plan)->create();
        $this->artisan('subscriptions:reconcile-payments')->assertSuccessful();
        $this->assertSame(SubscriptionStatus::Expired, $old->fresh()->status);
        $this->assertDatabaseCount('subscription_payments', 6);
        $this->assertDatabaseCount('subscription_status_histories', 0);
    }

    public function test_valid_paid_subscriptions_keep_their_dates_and_are_not_reactivated_after_expiry(): void
    {
        $this->travelTo(new \DateTimeImmutable('2026-12-18 12:00:00 UTC'));
        $plan = Plan::factory()->create(['price_minor' => 1000000]);
        $subscription = Subscription::factory()->for($plan)->create(['status' => 'active', 'ends_at' => now()->addDays(2), 'grace_ends_at' => null]);
        SubscriptionPayment::factory()->for($subscription)->create(['status' => 'succeeded', 'currency' => 'XOF', 'amount_minor' => 1000000]);
        $this->artisan('subscriptions:reconcile-payments')->assertSuccessful();
        $this->assertSame('2026-12-20 12:00:00', $subscription->fresh()->ends_at->toDateTimeString());
        $this->travelTo(new \DateTimeImmutable('2026-12-21 12:00:00 UTC'));
        $this->artisan('subscriptions:reconcile-payments')->assertSuccessful();
        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->effectiveStatus());
        $this->assertDatabaseCount('subscription_payments', 1);
        $this->assertDatabaseCount('subscription_status_histories', 0);
        $this->travelBack();
    }
}
