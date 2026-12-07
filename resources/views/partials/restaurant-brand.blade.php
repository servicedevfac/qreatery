{{-- Couleur principale choisie par l'établissement : remplace l'orange du thème sur ses pages. --}}
@php
    $brandColorService = app(\App\Services\RestaurantBrandColor::class);
    $brandRestaurant = $brandRestaurant ?? $brandColorService->restaurantFromRequest(request());
    $brandCss = $brandColorService->cssFor($brandRestaurant);
@endphp
@if($brandCss)
    <style id="restaurant-brand-color">{!! $brandCss !!}</style>
@endif
