<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateOrderAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePublicOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use Illuminate\Http\JsonResponse;

class PublicOrderController extends Controller
{
    public function store(StorePublicOrderRequest $request, Restaurant $restaurant, CreateOrderAction $createOrder): JsonResponse
    {
        $table = $this->tableFromOrder($restaurant, $request->validated());
        $unpaidOrders = $table?->orders()->where('payment_status', '!=', 'paid')
            ->whereNotIn('preparation_status', ['cancelled', 'rejected'])->get();
        if ($unpaidOrders?->isNotEmpty()) {
            return response()->json([
                'message' => 'Cette table a une commande impayée. Réglez les commandes '.$unpaidOrders->pluck('number')->implode(', ').' avant de passer une nouvelle commande.',
                'code' => 'table_has_unpaid_order',
                'unpaid_orders_count' => $unpaidOrders->count(),
                'unpaid_orders' => $unpaidOrders->pluck('number'),
            ], 409);
        }

        // Une commande est déjà en cours sur cette table : on prévient avant d'en ajouter une autre.
        // La commande est acceptée dès que le client (ou le caissier) confirme.
        if (! $request->boolean('confirm_shared_table')) {
            $activeOrdersCount = $table?->orders()->whereIn('preparation_status', ['pending', 'accepted', 'preparing', 'ready'])->count() ?? 0;

            if ($activeOrdersCount > 0) {
                return response()->json([
                    'message' => 'Cette table a déjà une commande en cours. Voulez-vous passer une nouvelle commande en plus ?',
                    'code' => 'table_has_active_order',
                    'active_orders_count' => $activeOrdersCount,
                ], 409);
            }
        }

        $order = $createOrder->handle($restaurant, $request->safe()->except('confirm_shared_table'));

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    public function show(string $token): OrderResource
    {
        $order = Order::query()
            ->with(['restaurantTable', 'items.options', 'statusHistories.user'])
            ->where('tracking_token', $token)
            ->firstOrFail();

        return new OrderResource($order);
    }

    /**
     * Table du QR code utilisé pour une commande sur place.
     *
     * @param  array<string, mixed>  $data
     */
    private function tableFromOrder(Restaurant $restaurant, array $data): ?RestaurantTable
    {
        if (($data['mode'] ?? null) !== 'dine_in' || empty($data['qr_token'])) {
            return null;
        }

        return $restaurant->restaurantTables()->whereHas('qrCodes', fn ($query) => $query
            ->where('token', $data['qr_token'])->where('status', 'active')->where('type', 'table'))->first();
    }
}
