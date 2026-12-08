<?php

namespace App\Services;

use App\Actions\BuildRestaurantReportAction;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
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
        $ordersTodayCount = $restaurant->orders()->whereDate('created_at', today())->count();

        $activeOrders = $restaurant->orders()->whereIn('preparation_status', ['pending', 'accepted', 'preparing', 'ready']);
        $activeOrdersCount = (clone $activeOrders)->count();

        $todaysCharges = $restaurant->payments()
            ->where('status', 'succeeded')
            ->where('type', 'charge')
            ->whereDate('processed_at', today());

        $chargesTodayMinor = (int) (clone $todaysCharges)->sum('amount_minor');
        $paidOrdersTodayCount = (int) (clone $todaysCharges)->whereNotNull('order_id')->distinct()->count('order_id');

        $tables = $restaurant->restaurantTables()->where('is_active', true)->whereNull('archived_at')->get();
        $occupiedTables = $tables->where('is_occupied', true)->count();

        $pendingAssistance = $restaurant->assistanceRequests()->where('status', 'pending')->with('restaurantTable')->latest()->take(5)->get();
        $lateOrders = $activeOrders->where('created_at', '<=', now()->subMinutes(45))
            ->with('restaurantTable')->oldest()->limit(5)->get();

        $recentOrders = $restaurant->orders()->with(['restaurantTable', 'items'])->latest()->take(6)->get();

        return [
            'chargesTodayMinor' => $chargesTodayMinor,
            'totalOrdersTodayCount' => $ordersTodayCount,
            'activeOrdersCount' => $activeOrdersCount,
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

    /** @param array<string, mixed> $filters */
    public function getOrdersData(Restaurant $restaurant, array $filters = []): LengthAwarePaginator
    {
        $search = is_string($filters['order_search'] ?? null) ? mb_substr(trim($filters['order_search']), 0, 100) : '';
        $mode = in_array($filters['order_mode'] ?? null, ['dine_in', 'takeaway'], true) ? $filters['order_mode'] : null;
        $status = in_array($filters['order_status'] ?? null, ['pending', 'accepted', 'preparing', 'ready', 'served', 'completed', 'cancelled', 'rejected'], true) ? $filters['order_status'] : null;

        return $restaurant->orders()
            ->with('restaurantTable')
            ->withSum('items as items_quantity', 'quantity')
            ->when($mode, fn ($query) => $query->where('mode', $mode))
            ->when($status, fn ($query) => $query->where('preparation_status', $status))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('number', '%'.$search.'%')->orWhereLike('customer_name', '%'.$search.'%')
                ->orWhereHas('restaurantTable', fn ($tableQuery) => $tableQuery->whereLike('label', '%'.$search.'%'))))
            ->latest('id')
            ->paginate(25, ['*'], 'orders_page')->withQueryString();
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
            'memberships' => $restaurant->memberships()->with('user')->get(),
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
