<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderIndexRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Restaurant;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(OrderIndexRequest $request, Restaurant $restaurant): AnonymousResourceCollection
    {
        $query = $restaurant->orders()
            ->with(['restaurantTable', 'items.options', 'preparationStations'])
            ->when($request->filled('status'), fn ($query) => $query->where('preparation_status', $request->string('status')->toString()))
            ->when($request->filled('mode'), fn ($query) => $query->where('mode', $request->string('mode')->toString()))
            ->when($request->filled('table_id'), fn ($query) => $query->where('restaurant_table_id', $request->integer('table_id')))
            ->when($request->filled('number'), fn ($query) => $query->where('number', $request->string('number')->toString()))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('created_at', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('created_at', '<=', $request->date('date_to')))
            ->when($request->filled('updated_after'), fn ($query) => $query->where('updated_at', '>', $request->date('updated_after')));

        $counts = null;
        $todayCount = null;
        if ($request->boolean('include_payment_counts')) {
            $dayStart = now($restaurant->timezone ?: config('app.timezone'))->startOfDay();
            $dayEnd = $dayStart->copy()->addDay();
            $todayCount = $restaurant->orders()
                ->where('created_at', '>=', $dayStart->setTimezone(config('app.timezone')))
                ->where('created_at', '<', $dayEnd->setTimezone(config('app.timezone')))
                ->count();
            $aggregate = (clone $query)->toBase()->selectRaw("COUNT(*) as total_orders, SUM(CASE WHEN payment_status IN ('unpaid', 'partially_paid') THEN 1 ELSE 0 END) as unpaid_orders, SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid_orders")->first();
            $counts = ['all' => (int) $aggregate->total_orders, 'unpaid' => (int) $aggregate->unpaid_orders, 'paid' => (int) $aggregate->paid_orders];
        }

        $orders = $query->when($request->query('payment_filter') === 'unpaid', fn ($query) => $query->whereIn('payment_status', ['unpaid', 'partially_paid']))
            ->when($request->query('payment_filter') === 'paid', fn ($query) => $query->where('payment_status', 'paid'))
            ->latest('id')->paginate()->withQueryString();

        $response = OrderResource::collection($orders);

        return $counts === null ? $response : $response->additional(['meta' => ['payment_counts' => $counts, 'orders_today_count' => $todayCount]]);
    }

    public function show(Restaurant $restaurant, Order $order): OrderResource
    {
        $this->ensureBelongsToRestaurant($restaurant, $order);
        Gate::authorize('viewOrders', $restaurant);

        return new OrderResource($order->load(['restaurantTable', 'items.options', 'preparationStations', 'statusHistories.user']));
    }

    private function ensureBelongsToRestaurant(Restaurant $restaurant, Order $order): void
    {
        abort_unless($order->restaurant_id === $restaurant->id, 404);
    }
}
