<?php

namespace App\Services;

use App\Actions\BuildRestaurantReportAction;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Données réelles affichées dans l'espace gérant (tableau de bord, commandes, tables, rapports, équipe).
 */
class RestaurantPanelDataService
{
    /**
     * Établissements que l'utilisateur connecté peut ouvrir dans le sélecteur.
     */
    public function getAccessibleRestaurants(?User $user): Collection
    {
        if (! $user) {
            return collect();
        }

        if ($user->is_platform_admin) {
            return Restaurant::query()->orderBy('name')->get();
        }

        return $user->restaurantMemberships()
            ->where('is_active', true)
            ->with('restaurant')
            ->get()
            ->pluck('restaurant')
            ->filter()
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardData(Restaurant $restaurant): array
    {
        $ordersToday = $restaurant->orders()->with(['restaurantTable'])->whereDate('created_at', today())->get();

        $activeOrders = $restaurant->orders()
            ->with(['restaurantTable'])
            ->whereIn('preparation_status', ['pending', 'accepted', 'preparing', 'ready'])
            ->get();

        $todaysCharges = $restaurant->payments()
            ->where('status', 'succeeded')
            ->where('type', 'charge')
            ->whereDate('processed_at', today());

        $chargesTodayMinor = (int) (clone $todaysCharges)->sum('amount_minor');
        $paidOrdersTodayCount = (int) (clone $todaysCharges)->whereNotNull('order_id')->distinct()->count('order_id');

        $tables = $restaurant->restaurantTables()->where('is_active', true)->whereNull('archived_at')->get();
        $occupiedTables = $tables->where('is_occupied', true)->count();

        $pendingAssistance = $restaurant->assistanceRequests()->where('status', 'pending')->with('restaurantTable')->latest()->take(5)->get();
        $lateOrders = $activeOrders->filter(function ($order) {
            return $order->created_at && $order->created_at->diffInMinutes(now()) >= 45;
        })->take(5);

        $recentOrders = $restaurant->orders()->with(['restaurantTable', 'items'])->latest()->take(6)->get();

        return [
            'chargesTodayMinor' => $chargesTodayMinor,
            'totalOrdersTodayCount' => $ordersToday->count(),
            'activeOrdersCount' => $activeOrders->count(),
            'totalTables' => $tables->count(),
            'occupiedTables' => $occupiedTables,
            'averageBasketMinor' => $paidOrdersTodayCount > 0 ? (int) round($chargesTodayMinor / $paidOrdersTodayCount) : 0,
            'pendingAssistance' => $pendingAssistance,
            'lateOrders' => $lateOrders,
            'recentOrders' => $recentOrders,
            'tables' => $tables,
            'occupiedTableIds' => $tables->where('is_occupied', true)->pluck('id')->toArray(),
        ];
    }

    public function getOrdersData(Restaurant $restaurant): Collection
    {
        return $restaurant->orders()
            ->with(['restaurantTable', 'items.options', 'payments', 'statusHistories'])
            ->latest('id')
            ->get();
    }

    public function getOccupiedTables(Restaurant $restaurant): Collection
    {
        return $restaurant->restaurantTables()
            ->where('is_occupied', true)
            ->whereNull('archived_at')
            ->orderBy('label')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportsData(Restaurant $restaurant): array
    {
        return app(BuildRestaurantReportAction::class)->handle($restaurant, []);
    }

    /**
     * @return array<string, mixed>
     */
    public function getSettingsData(Restaurant $restaurant): array
    {
        return [
            // Un membre retiré de l'équipe (accès révoqués) n'est plus affiché.
            'memberships' => $restaurant->memberships()->where('is_active', true)->with('user')->get(),
            'openingHours' => $restaurant->openingHours()->orderBy('day_of_week')->get(),
            'subscription' => $restaurant->subscriptions()->latest('id')->with('plan')->first(),
            'displayEmail' => $restaurant->email,
            'displayPhone' => $restaurant->phone,
            'displayAddress' => $restaurant->address,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getTablesData(Restaurant $restaurant): array
    {
        $tables = $restaurant->restaurantTables()->whereNull('archived_at')->with(['qrCodes'])->orderBy('id')->get();
        $takeawayQr = $restaurant->qrCodes()->where('type', 'takeaway')->where('status', 'active')->first();
        $qrConfig = $restaurant->settings['qr_options'] ?? [];

        $activeOrdersByTable = $restaurant->orders()
            ->whereIn('preparation_status', ['pending', 'accepted', 'preparing', 'ready'])
            ->whereNotNull('restaurant_table_id')
            ->get()
            ->groupBy('restaurant_table_id');

        return [
            'tables' => $tables,
            'takeawayQr' => $takeawayQr,
            'qrConfig' => $qrConfig,
            'activeOrdersByTable' => $activeOrdersByTable,
        ];
    }
}
