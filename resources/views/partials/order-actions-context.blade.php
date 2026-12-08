@php
    $orderActionPermissions = [];
    foreach (auth()->user()?->restaurantMemberships()->where('is_active', true)->get() ?? [] as $orderMembership) {
        $orderActionPermissions[$orderMembership->restaurant_id] = in_array($orderMembership->role, [\App\RestaurantRole::Owner, \App\RestaurantRole::Admin], true)
            || $orderMembership->hasPermission(\App\RestaurantPermission::OrdersManage)
            ? $orderMembership->role->allowedOrderStatuses()
            : [];
    }
@endphp
<script>window.QreateryOrderActions = @json($orderActionPermissions);</script>
