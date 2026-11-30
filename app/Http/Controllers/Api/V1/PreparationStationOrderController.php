<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Restaurant;
use App\PreparationStation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PreparationStationOrderController extends Controller
{
    public function __invoke(Request $request, Restaurant $restaurant, string $station): AnonymousResourceCollection
    {
        Gate::authorize('viewOrders', $restaurant);
        $station = PreparationStation::tryFrom($station);
        abort_unless($station instanceof PreparationStation, 404);

        $orders = $restaurant->orders()
            ->whereHas('preparationStations', fn ($query) => $query
                ->where('station', $station->value)
                ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready']))
            ->with([
                'restaurantTable',
                'items' => fn ($query) => $query->where('preparation_station', $station->value),
                'items.options',
                'preparationStations' => fn ($query) => $query->where('station', $station->value),
            ])
            ->when($request->filled('mode'), fn ($query) => $query->where('mode', $request->string('mode')->toString()))
            ->latest('id')
            ->paginate();

        return OrderResource::collection($orders);
    }
}
