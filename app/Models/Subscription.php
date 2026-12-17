<?php

namespace App\Models;

use App\SubscriptionStatus;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['restaurant_id', 'plan_id', 'status', 'starts_at', 'ends_at', 'grace_ends_at', 'cancelled_at', 'expiry_notified_at', 'notes'])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'active',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(SubscriptionStatusHistory::class);
    }

    public function effectiveStatus(): SubscriptionStatus
    {
        $now = now();
        if ($this->status === SubscriptionStatus::GracePeriod) {
            return ($this->grace_ends_at ?? $this->ends_at)->lte($now)
                ? SubscriptionStatus::Expired : SubscriptionStatus::GracePeriod;
        }
        if (in_array($this->status, [SubscriptionStatus::Active, SubscriptionStatus::Trialing], true) && $this->ends_at->lte($now)) {
            return $this->grace_ends_at?->gt($now) ? SubscriptionStatus::GracePeriod : SubscriptionStatus::Expired;
        }

        return $this->status;
    }

    /** @param Builder<Subscription> $query */
    #[Scope]
    protected function havingEffectiveStatus(Builder $query, SubscriptionStatus|string $status): void
    {
        $now = now();
        $query->whereRaw("(CASE
            WHEN subscriptions.status IN ('active', 'trialing') AND subscriptions.ends_at <= ?
                THEN CASE WHEN subscriptions.grace_ends_at > ? THEN 'grace_period' ELSE 'expired' END
            WHEN subscriptions.status = 'grace_period' AND COALESCE(subscriptions.grace_ends_at, subscriptions.ends_at) <= ? THEN 'expired'
            ELSE subscriptions.status END) = ?", [$now, $now, $now, $status instanceof SubscriptionStatus ? $status->value : $status]);
    }

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'expiry_notified_at' => 'datetime',
        ];
    }
}
