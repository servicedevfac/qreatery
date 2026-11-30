<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\TransitionPreparationStationStatusAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePreparationStationStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Restaurant;
use App\PreparationStation;

class PreparationStationStatusController extends Controller
{
    public function __invoke(
        UpdatePreparationStationStatusRequest $request,
        Restaurant $restaurant,
        Order $order,
        string $station,
        TransitionPreparationStationStatusAction $transition,
    ): OrderResource {
        abort_unless($order->restaurant_id === $restaurant->id, 404);
        $station = PreparationStation::tryFrom($station);
        abort_unless($station instanceof PreparationStation, 404);

        $order = $transition->handle($order, $station, $request->user(), $request->validated('status'));
        $order->setRelation('items', $order->items->where('preparation_station', $station)->values());
        $order->setRelation('preparationStations', $order->preparationStations->where('station', $station)->values());

        return new OrderResource($order);
    }
}
