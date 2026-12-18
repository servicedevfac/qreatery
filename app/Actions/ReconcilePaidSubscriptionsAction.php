<?php

namespace App\Actions;

use App\Models\AuditLog;
use App\Models\Subscription;
use App\SubscriptionPaymentStatus;
use App\SubscriptionStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReconcilePaidSubscriptionsAction
{
    public function __construct(private readonly RecordAuditLogAction $recordAuditLog) {}

    public function handle(): int
    {
        $activated = 0;
        Subscription::query()->where('status', '!=', SubscriptionStatus::Cancelled)
            ->whereHas('payments', fn (Builder $query): Builder => $query->where('status', SubscriptionPaymentStatus::Succeeded))
            ->eachById(function (Subscription $candidate) use (&$activated): void {
                $activated += (int) DB::transaction(function () use ($candidate): bool {
                    $subscription = Subscription::query()->with(['plan', 'restaurant'])->lockForUpdate()->findOrFail($candidate->id);
                    if ($subscription->status === SubscriptionStatus::Cancelled
                        || $subscription->restaurant->subscriptions()->where('id', '>', $subscription->id)->exists()
                        || AuditLog::query()->where('auditable_type', $subscription->getMorphClass())->where('auditable_id', $subscription->id)
                            ->whereIn('action', ['subscription.activated_after_payment', 'subscription.payments_reconciled'])->exists()) {
                        return false;
                    }
                    $payments = $subscription->payments()->where('status', SubscriptionPaymentStatus::Succeeded)
                        ->where('currency', strtoupper($subscription->plan->currency))->lockForUpdate()->get();
                    if ($payments->isEmpty() || $payments->sum('amount_minor') < $subscription->plan->price_minor) {
                        return false;
                    }
                    $fromStatus = $subscription->effectiveStatus();
                    if ($fromStatus !== SubscriptionStatus::Active) {
                        if ($subscription->ends_at->lte(now())) {
                            $graceSeconds = $subscription->grace_ends_at === null ? 0 : max(0, (int) $subscription->ends_at->diffInSeconds($subscription->grace_ends_at, false));
                            $start = CarbonImmutable::now();
                            $plan = $subscription->plan;
                            $end = match ($plan->billing_period) {
                                'day' => $start->addDays($plan->billing_interval),
                                'week' => $start->addWeeks($plan->billing_interval),
                                'year' => $start->addYearsNoOverflow($plan->billing_interval),
                                default => $start->addMonthsNoOverflow($plan->billing_interval),
                            };
                            $subscription->fill(['starts_at' => $start, 'ends_at' => $end, 'grace_ends_at' => $graceSeconds > 0 ? $end->addSeconds($graceSeconds) : null]);
                        }
                        $subscription->fill(['status' => SubscriptionStatus::Active, 'cancelled_at' => null, 'expiry_notified_at' => null])->save();
                        $subscription->statusHistories()->create(['actor_id' => null, 'from_status' => $fromStatus, 'to_status' => SubscriptionStatus::Active, 'reason' => 'Rattrapage des règlements confirmés avant la réactivation automatique.']);
                    }
                    $this->recordAuditLog->handle(null, 'subscription.payments_reconciled', $subscription, $subscription->restaurant, [
                        'payment_ids' => $payments->modelKeys(), 'amount_minor' => $payments->sum('amount_minor'),
                        'from_status' => $fromStatus->value, 'ends_at' => $subscription->ends_at->toIso8601String(),
                    ]);

                    return $fromStatus !== SubscriptionStatus::Active;
                });
            }, 100);

        return $activated;
    }
}
