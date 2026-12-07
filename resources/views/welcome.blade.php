@if(request('view') === 'login' || request()->routeIs('login') || (isset($view) && $view === 'login'))
    @include('auth.portal')
@elseif(request('view') === 'kds' || request()->has('kds'))
    @include('kds.index')
@elseif(request('view') === 'pos' || request()->has('pos'))
    @include('pos.index')
@elseif(request('view') === 'admin' || request()->has('admin'))
    @if(!auth()->check() || !auth()->user()->is_platform_admin)
        <script>window.location.href = '/login';</script>
        <div class="min-h-screen flex items-center justify-center bg-gray-50 dark:bg-brand-dark p-6 text-center">
            <div class="space-y-3">
                <div class="w-12 h-12 mx-auto rounded-full bg-rose-500/10 text-rose-500 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <h2 class="text-base font-bold text-brand-text dark:text-white">Accès réservé à l'administrateur de la plateforme</h2>
                <p class="text-xs text-gray-500">Redirection vers la page de connexion en cours...</p>
                <a href="/login" class="inline-block mt-2 px-4 py-2 bg-brand-orange text-white text-xs font-bold rounded-brand">Se connecter</a>
            </div>
        </div>
    @else
        @if(request('section') === 'restaurants')
            @include('admin.restaurants', ['plans' => $plans ?? []])
        @elseif(request('section') === 'plans')
            @include('admin.plans')
        @elseif(request('section') === 'subscriptions')
            @include('admin.subscriptions', ['plans' => $plans ?? []])
        @elseif(request('section') === 'audit-logs')
            @include('admin.audit-logs')
        @else
            @include('admin.dashboard')
        @endif
    @endif
@elseif(request('view') === 'restaurant' || request('view') === 'restaurant-admin' || request('view') === 'resto')
    @include('restaurant.index')
@elseif(request('view') === 'client' || request()->has('restaurant') || request()->has('qr') || request()->has('tracking') || request()->has('table'))
@php
    // Nom du restaurant rendu côté serveur : l'en-tête et l'onglet sont corrects avant le chargement du menu.
    $clientRestaurant = app(\App\Services\RestaurantBrandColor::class)->restaurantFromRequest(request());
    if (! $clientRestaurant && ! request()->filled('qr') && ! request()->filled('tracking')) {
        $clientRestaurant = \App\Models\Restaurant::query()->where('slug', 'restaurant-repos')->first();
    }

    // Menu pré-chargé dans la page : évite un aller-retour API et l'écran de chargement.
    $initialMenu = null;
    if ($clientRestaurant && ! request()->filled('qr') && ! request()->filled('tracking') && $clientRestaurant->status?->value === 'active') {
        $initialMenu = app(\App\Http\Controllers\Api\V1\PublicMenuController::class)(request(), $clientRestaurant)
            ->response()
            ->getData(true);
    }
    $clientPageTitle = $clientRestaurant ? 'Menu — ' . $clientRestaurant->name . ' · Qreatery' : 'Menu · Qreatery';
@endphp
<x-layouts.client :title="$clientPageTitle">
    <!-- Slot d'en-tête mobile -->
    <x-slot name="header">
        @include('client.partials.header', ['clientRestaurant' => $clientRestaurant])
    </x-slot>

    <div class="space-y-4">
        <!-- Barre de recherche instantanée -->
        @include('client.partials.search-bar')

        <!-- Barre de navigation des catégories (Pills défilants) -->
        @include('client.partials.category-bar')

        <!-- État de chargement initial (Skeleton Loader) -->
        <div id="client-loading-state" class="space-y-4 py-4 animate-pulse {{ $initialMenu ? 'hidden' : '' }}">
            <div class="h-5 w-36 bg-gray-200 dark:bg-gray-800 rounded-brand"></div>
            <div class="space-y-3">
                <div class="h-24 bg-white dark:bg-brand-dark-card rounded-brand-lg border border-gray-200 dark:border-brand-dark-border p-3 flex gap-3">
                    <div class="w-20 h-20 bg-gray-200 dark:bg-gray-800 rounded-brand shrink-0"></div>
                    <div class="flex-1 space-y-2 py-1">
                        <div class="h-4 bg-gray-200 dark:bg-gray-800 rounded w-3/4"></div>
                        <div class="h-3 bg-gray-200 dark:bg-gray-800 rounded w-1/2"></div>
                        <div class="h-4 bg-gray-200 dark:bg-gray-800 rounded w-1/4 mt-2"></div>
                    </div>
                </div>
                <div class="h-24 bg-white dark:bg-brand-dark-card rounded-brand-lg border border-gray-200 dark:border-brand-dark-border p-3 flex gap-3">
                    <div class="w-20 h-20 bg-gray-200 dark:bg-gray-800 rounded-brand shrink-0"></div>
                    <div class="flex-1 space-y-2 py-1">
                        <div class="h-4 bg-gray-200 dark:bg-gray-800 rounded w-3/4"></div>
                        <div class="h-3 bg-gray-200 dark:bg-gray-800 rounded w-1/2"></div>
                        <div class="h-4 bg-gray-200 dark:bg-gray-800 rounded w-1/4 mt-2"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- État d'erreur / Restaurant introuvable -->
        <div id="client-error-state" class="hidden text-center py-12 px-4 space-y-3 bg-white dark:bg-brand-dark-card rounded-brand-lg border border-gray-200 dark:border-brand-dark-border shadow-sm">
            <div class="w-12 h-12 mx-auto rounded-full bg-amber-500/10 text-amber-500 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <h3 id="client-error-title" class="text-base font-bold text-brand-text dark:text-white">
                Établissement introuvable
            </h3>
            <p id="client-error-message" class="text-xs text-gray-500 max-w-xs mx-auto">
                Impossible de charger le menu. Veuillez vérifier le lien ou rescanner le QR Code de votre table.
            </p>
            <x-button type="button" id="btn-client-retry" variant="secondary" size="sm">
                Réessayer
            </x-button>
        </div>

        <!-- Conteneur principal du menu (Catégories et Cartes produits) -->
        <div id="client-menu-container" class="space-y-6">
            <!-- Injecté dynamiquement par client.js -->
        </div>

        <!-- Vue de suivi de commande en direct (s'affiche si une commande est active) -->
        @include('client.partials.tracking-view')
    </div>

    <!-- Modale de personnalisation des variantes et options -->
    @include('client.partials.option-modal')

    <!-- Tiroir et barre flottante du panier dynamique -->
    @include('client.partials.cart-drawer')

    <!-- Modale d'assistance / Appel serveur -->
    @include('client.partials.assistance-modal')

    @if($clientRestaurant)
        <script>
            window.QreateryClientRestaurant = @json(['name' => $clientRestaurant->name, 'slug' => $clientRestaurant->slug, 'logo_url' => $clientRestaurant->logo_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($clientRestaurant->logo_path) : null]);
        </script>
    @endif

    @if($initialMenu)
        <script>
            window.QreateryInitialMenu = @json(['slug' => $clientRestaurant->slug, 'payload' => $initialMenu]);
        </script>
    @endif

    <!-- Scripts client -->
    @push('scripts')
    @vite(['resources/js/client.js'])
    @endpush
</x-layouts.client>
@else
    @include('landing.index')
@endif
