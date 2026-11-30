<?php

namespace App\Actions;

use App\Events\OrderStatusUpdated;
use App\Models\Order;
use App\Models\OrderPreparationStation;
use App\Models\User;
use App\PreparationStation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransitionPreparationStationStatusAction
{
    /** @var array<string, array<int, string>> */
    private const TRANSITIONS = [
        'pending' => ['accepted'],
        'accepted' => ['preparing'],
        'preparing' => ['ready'],
        'ready' => [],
    ];

    public function __construct(private readonly RecordAuditLogAction $recordAuditLog) {}

    public function handle(Order $order, PreparationStation $station, User $user, string $status): Order
    {
        $fromOrderStatus = $order->preparation_status;
        $fromStationStatus = null;

        $updatedOrder = DB::transaction(function () use ($order, $station, $user, $status, &$fromStationStatus): Order {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $stationState = OrderPreparationStation::query()
                ->where('order_id', $lockedOrder->id)
                ->where('station', $station->value)
                ->lockForUpdate()
                ->firstOrFail();

            $fromStationStatus = $stationState->status;
            if (! in_array($status, self::TRANSITIONS[$fromStationStatus] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => "La transition du poste {$station->value} de {$fromStationStatus} vers {$status} n'est pas autorisée.",
                ]);
            }

            $timestamps = match ($status) {
                'accepted' => ['accepted_at' => now()],
                'preparing' => ['started_at' => now()],
                'ready' => ['ready_at' => now()],
                default => [],
            };
            $stationState->update(['status' => $status, ...$timestamps]);

            $states = $lockedOrder->preparationStations()->pluck('status');
            $aggregateStatus = match (true) {
                $states->every(fn (string $state): bool => $state === 'ready') => 'ready',
                $states->contains('preparing'), $states->contains('ready') => 'preparing',
                $states->contains('accepted') => 'accepted',
                default => 'pending',
            };

            if ($aggregateStatus !== $lockedOrder->preparation_status) {
                $previous = $lockedOrder->preparation_status;
                $orderTimestamps = match ($aggregateStatus) {
                    'accepted' => $lockedOrder->accepted_at ? [] : ['accepted_at' => now()],
                    'ready' => ['ready_at' => now()],
                    default => [],
                };
                $lockedOrder->update(['preparation_status' => $aggregateStatus, ...$orderTimestamps]);
                $lockedOrder->statusHistories()->create([
                    'user_id' => $user->id,
                    'from_status' => $previous,
                    'to_status' => $aggregateStatus,
                    'reason' => "Mise à jour du poste {$station->value}",
                ]);
            }

            return $lockedOrder->load(['restaurantTable', 'items.options', 'preparationStations', 'statusHistories.user']);
        });

        $this->recordAuditLog->handle($user, 'order.preparation_station_changed', $updatedOrder, $updatedOrder->restaurant, [
            'station' => $station->value,
            'from_status' => $fromStationStatus,
            'to_status' => $status,
        ]);

        // Le même événement force tous les écrans KDS à recharger leur vue de poste,
        // même lorsque le statut global de la commande ne change pas encore.
        OrderStatusUpdated::dispatch($updatedOrder, $fromOrderStatus);

        return $updatedOrder;
    }
}
