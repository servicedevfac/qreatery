<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SubscriptionExpiryTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['active', '2026-12-11 12:00:00', null, 'expired'])]
    #[TestWith(['trialing', '2026-12-11 12:00:00', null, 'expired'])]
    #[TestWith(['active', '2026-12-11 12:00:00', '2026-12-18 12:00:00', 'grace_period'])]
    #[TestWith(['active', '2026-12-17 12:00:00', null, 'expired'])]
    #[TestWith(['active', '2026-12-11 12:00:00', '2026-12-17 12:00:00', 'expired'])]
    #[TestWith(['grace_period', '2026-12-11 12:00:00', '2026-12-17 12:00:00', 'expired'])]
    #[TestWith(['grace_period', '2026-12-11 12:00:00', '2026-12-18 12:00:00', 'grace_period'])]
    #[TestWith(['grace_period', '2026-12-11 12:00:00', null, 'expired'])]
    #[TestWith(['active', '2026-12-20 12:00:00', null, 'active'])]
    #[TestWith(['trialing', '2026-12-20 12:00:00', null, 'trialing'])]
    #[TestWith(['suspended', '2026-12-11 12:00:00', null, 'suspended'])]
    #[TestWith(['cancelled', '2026-12-11 12:00:00', null, 'cancelled'])]
    public function test_subscription_list_filters_and_details_use_dates_even_before_scheduler_runs(string $storedStatus, string $endsAt, ?string $graceEndsAt, string $expectedStatus): void
    {
        $this->travelTo(new \DateTimeImmutable('2026-12-17 12:00:00 UTC'));
        $admin = User::factory()->platformAdmin()->create();
        $subscription = Subscription::factory()->create(['status' => $storedStatus, 'ends_at' => $endsAt, 'grace_ends_at' => $graceEndsAt]);

        $this->actingAs($admin)->getJson('/api/v1/admin/subscriptions?status='.$expectedStatus)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $subscription->id)->assertJsonPath('data.0.status', $expectedStatus);
        $this->getJson('/api/v1/admin/subscriptions/'.$subscription->id)->assertOk()->assertJsonPath('data.status', $expectedStatus);
        if ($expectedStatus !== $storedStatus) {
            $this->getJson('/api/v1/admin/subscriptions?status='.$storedStatus)->assertOk()->assertJsonCount(0, 'data');
        }
        $this->travelBack();
    }

    public function test_dashboard_counts_overdue_subscriptions_even_with_stale_active_statuses(): void
    {
        $this->travelTo(new \DateTimeImmutable('2026-12-17 12:00:00 UTC'));
        $admin = User::factory()->platformAdmin()->create();
        Subscription::factory()->create(['status' => 'active', 'ends_at' => now()->subDays(6), 'grace_ends_at' => null]);
        Subscription::factory()->create(['status' => 'trialing', 'ends_at' => now()->subDays(6), 'grace_ends_at' => now()->subDay()]);
        Subscription::factory()->create(['status' => 'grace_period', 'ends_at' => now()->subDays(9), 'grace_ends_at' => now()]);
        Subscription::factory()->create(['status' => 'active', 'ends_at' => now()->subDays(2), 'grace_ends_at' => now()->addDay()]);
        Subscription::factory()->create(['status' => 'active', 'ends_at' => now()->addDays(3), 'grace_ends_at' => null]);
        Subscription::factory()->create(['status' => 'cancelled', 'ends_at' => now()->subDays(10), 'grace_ends_at' => null]);

        $this->actingAs($admin)->getJson('/api/v1/admin/dashboard')->assertOk()
            ->assertJsonPath('data.subscriptions.active', 1)
            ->assertJsonPath('data.subscriptions.expired', 3)
            ->assertJsonPath('data.subscriptions.grace_period', 1)
            ->assertJsonPath('data.subscriptions.expiring_within_7_days', 1);
        $this->travelBack();
    }
}
