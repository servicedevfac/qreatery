<?php

namespace App\Actions;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Notifications\SubscriptionStatusChangedNotification;
use App\SubscriptionPaymentStatus;
use App\SubscriptionStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class RecordSubscriptionPaymentAction
{
    public function __construct(
        private readonly RecordAuditLogAction $recordAuditLog,
        private readonly SendSubscriptionPaymentFailedAlertAction $sendPaymentFailedAlert,
    ) {}

    /** @param array<string, mixed> $data */
    public function handle(Subscription $subscription, User $actor, array $data): SubscriptionPayment
    {
        $activationFromStatus = null;
        $payment = DB::transaction(function () use ($subscription, $actor, $data, &$activationFromStatus): SubscriptionPayment {
            $subscription = Subscription::query()->with(['plan', 'restaurant'])->lockForUpdate()->findOrFail($subscription->id);
            $existing = SubscriptionPayment::query()
                ->where('idempotency_key', $data['idempotency_key'])
                ->first();

            if ($existing instanceof SubscriptionPayment) {
                if ($existing->subscription_id !== $subscription->id || $existing->amount_minor !== (int) $data['amount_minor'] || $existing->currency !== strtoupper($data['currency']) || $existing->method !== $data['method'] || $existing->status->value !== $data['status']) {
                    throw ValidationException::withMessages(['idempotency_key' => 'Cette clé de règlement est déjà utilisée pour une autre opération.']);
                }

                return $existing->load('recorder');
            }

            if (isset($data['transaction_reference']) && SubscriptionPayment::query()
                ->where('transaction_reference', $data['transaction_reference'])
                ->exists()) {
                throw ValidationException::withMessages([
                    'transaction_reference' => ['Cette référence de transaction est déjà utilisée.'],
                ]);
            }

            $status = SubscriptionPaymentStatus::from($data['status']);
            if ($status === SubscriptionPaymentStatus::Succeeded && strtoupper($data['currency']) !== strtoupper($subscription->plan->currency)) {
                throw ValidationException::withMessages(['currency' => 'Le règlement doit utiliser la devise de la formule.']);
            }

            $payment = $subscription->payments()->create([
                'recorded_by' => $actor->id,
                'amount_minor' => $data['amount_minor'],
                'currency' => strtoupper($data['currency']),
                'method' => $data['method'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'idempotency_key' => $data['idempotency_key'],
                'status' => $status,
                'failure_reason' => $data['failure_reason'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'paid_at' => $status === SubscriptionPaymentStatus::Succeeded
                    ? ($data['paid_at'] ?? now())
                    : null,
            ])->load('recorder');

            $this->recordAuditLog->handle($actor, 'subscription.payment_recorded', $payment, $subscription->restaurant, [
                'subscription_id' => $subscription->id,
                'amount_minor' => $payment->amount_minor,
                'currency' => $payment->currency,
                'status' => $status->value,
                'method' => $payment->method,
            ]);

            if ($status === SubscriptionPaymentStatus::Succeeded && ! in_array($subscription->status, [SubscriptionStatus::Cancelled], true) && $subscription->effectiveStatus() !== SubscriptionStatus::Active) {
                $renewPeriod = $subscription->ends_at->lte(now());
                $periodPayments = $subscription->payments()->where('status', SubscriptionPaymentStatus::Succeeded)
                    ->where('currency', strtoupper($subscription->plan->currency))
                    ->where('created_at', '>=', $renewPeriod ? $subscription->ends_at : $subscription->starts_at)
                    ->sum('amount_minor');
                if ($periodPayments >= $subscription->plan->price_minor) {
                    $activationFromStatus = $subscription->effectiveStatus()->value;
                    if ($renewPeriod) {
                        $graceSeconds = $subscription->grace_ends_at === null ? 0 : max(0, (int) $subscription->ends_at->diffInSeconds($subscription->grace_ends_at, false));
                        $startsAt = CarbonImmutable::now();
                        $plan = $subscription->plan;
                        $endsAt = match ($plan->billing_period) {
                            'day' => $startsAt->addDays($plan->billing_interval),
                            'week' => $startsAt->addWeeks($plan->billing_interval),
                            'year' => $startsAt->addYearsNoOverflow($plan->billing_interval),
                            default => $startsAt->addMonthsNoOverflow($plan->billing_interval),
                        };
                        $subscription->fill(['starts_at' => $startsAt, 'ends_at' => $endsAt, 'grace_ends_at' => $graceSeconds > 0 ? $endsAt->addSeconds($graceSeconds) : null]);
                    }
                    $subscription->fill(['status' => SubscriptionStatus::Active, 'cancelled_at' => null, 'expiry_notified_at' => null])->save();
                    $subscription->statusHistories()->create(['actor_id' => $actor->id, 'from_status' => $activationFromStatus, 'to_status' => SubscriptionStatus::Active, 'reason' => 'Activation automatique après règlement complet.']);
                    $this->recordAuditLog->handle($actor, 'subscription.activated_after_payment', $subscription, $subscription->restaurant, ['payment_id' => $payment->id, 'ends_at' => $subscription->ends_at->toIso8601String()]);
                }
            }

            return $payment;
        });

        if ($payment->status === SubscriptionPaymentStatus::Failed) {
            $this->sendPaymentFailedAlert->handle($payment);
        }
        if ($activationFromStatus !== null) {
            $subscription->refresh();
            Notification::send($subscription->restaurant->users()->wherePivot('is_active', true)->get(), new SubscriptionStatusChangedNotification($subscription, $activationFromStatus));
        }

        return $payment->refresh()->load('recorder');
    }
}
