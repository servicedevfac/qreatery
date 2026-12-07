<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateOrderAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePublicOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Restaurant;
use Illuminate\Http\JsonResponse;

class PublicOrderController extends Controller
{
    public function store(StorePublicOrderRequest $request, Restaurant $restaurant, CreateOrderAction $createOrder): JsonResponse
    {
        // Une commande est déjà en cours sur cette table : on prévient avant d'en ajouter une autre.
        // La commande est acceptée dès que le client (ou le caissier) confirme.
        if (! $request->boolean('confirm_shared_table')) {
            $activeOrdersCount = $this->activeOrdersCountOnTable($restaurant, $request->validated());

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
     * Nombre de commandes non clôturées sur la table du QR code utilisé (commande sur place uniquement).
     *
     * @param  array<string, mixed>  $data
     */
    private function activeOrdersCountOnTable(Restaurant $restaurant, array $data): int
    {
        if (($data['mode'] ?? null) !== 'dine_in' || empty($data['qr_token'])) {
            return 0;
        }

        $restaurantTableId = $restaurant->qrCodes()
            ->where('token', $data['qr_token'])
            ->where('status', 'active')
            ->where('type', 'table')
            ->value('restaurant_table_id');

        if ($restaurantTableId === null) {
            return 0;
        }

        return $restaurant->orders()
            ->where('restaurant_table_id', $restaurantTableId)
            ->whereIn('preparation_status', ['pending', 'accepted', 'preparing', 'ready'])
            ->count();
    }
}
