<x-layouts.super-admin
    title="Journal d'audit"
    headerTitle="Journal d'audit"
    active="audit-logs"
    :adminUser="$adminUser ?? auth()->user()"
>
    @php
        $actionLabels = [
            'auth.login' => 'Connexion',
            'restaurant.created' => 'Restaurant créé',
            'restaurant.status_changed' => 'Statut du restaurant modifié',
            'subscription.created' => 'Abonnement créé',
            'subscription.status_changed' => 'Statut de l’abonnement modifié',
            'subscription.payment_recorded' => 'Règlement d’abonnement enregistré',
            'membership.created' => 'Membre de l’équipe ajouté',
            'membership.updated' => 'Membre de l’équipe modifié',
            'membership.deactivated' => 'Membre de l’équipe désactivé',
            'membership.reactivated' => 'Membre de l’équipe réactivé',
            'order.created' => 'Commande créée',
            'order.status_changed' => 'Statut de commande modifié',
            'order.preparation_station_changed' => 'Poste de préparation modifié',
            'payment.recorded' => 'Paiement encaissé',
            'payment.refunded' => 'Paiement remboursé',
            'product.created' => 'Produit ajouté',
            'product.updated' => 'Produit modifié',
            'product.archived' => 'Produit archivé',
            'assistance.requested' => 'Appel serveur',
        ];

        $selectedAction = (string) request('action', '');
        $selectedRestaurant = (int) request('restaurant_id', 0);

        $auditLogs = \App\Models\AuditLog::query()
            ->with(['actor:id,name,email', 'restaurant:id,name'])
            ->when($selectedAction !== '', fn ($query) => $query->where('action', $selectedAction))
            ->when($selectedRestaurant > 0, fn ($query) => $query->where('restaurant_id', $selectedRestaurant))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $restaurantsForFilter = \App\Models\Restaurant::query()->orderBy('name')->get(['id', 'name']);
    @endphp

    <x-slot name="headerActions">
        <span class="hidden lg:inline-flex whitespace-nowrap items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-orange-100 dark:bg-orange-950/80 text-brand-orange dark:text-orange-400 border border-orange-200 dark:border-orange-900/50">
            {{ $auditLogs->total() }} {{ $auditLogs->total() > 1 ? 'événements' : 'événement' }}
        </span>
    </x-slot>

    <div class="space-y-6">
        <div class="border-b border-gray-200 dark:border-brand-dark-border pb-4">
            <h2 class="text-xl font-black text-brand-text dark:text-white tracking-tight">
                Historique des actions
            </h2>
            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                Qui a fait quoi, et quand : créations, changements de statut, règlements et connexions.
            </p>
        </div>

        <form method="GET" action="{{ url('/') }}" class="p-4 bg-white dark:bg-brand-dark-card rounded-brand-lg border border-gray-200 dark:border-brand-dark-border shadow-2xs flex flex-col sm:flex-row gap-3 sm:items-end">
            <input type="hidden" name="view" value="admin">
            <input type="hidden" name="section" value="audit-logs">

            <div class="flex-1 space-y-1">
                <label for="audit-action-filter" class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Type d'action</label>
                <select
                    id="audit-action-filter"
                    name="action"
                    class="w-full px-3 py-2 rounded-brand text-xs sm:text-sm bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-white border border-gray-200 dark:border-brand-dark-border focus:ring-2 focus:ring-brand-orange focus:border-transparent outline-none"
                >
                    <option value="">Toutes les actions</option>
                    @foreach($actionLabels as $actionKey => $actionLabel)
                        <option value="{{ $actionKey }}" @selected($selectedAction === $actionKey)>{{ $actionLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex-1 space-y-1">
                <label for="audit-restaurant-filter" class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Restaurant</label>
                <select
                    id="audit-restaurant-filter"
                    name="restaurant_id"
                    class="w-full px-3 py-2 rounded-brand text-xs sm:text-sm bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-white border border-gray-200 dark:border-brand-dark-border focus:ring-2 focus:ring-brand-orange focus:border-transparent outline-none"
                >
                    <option value="">Tous les restaurants</option>
                    @foreach($restaurantsForFilter as $restaurantOption)
                        <option value="{{ $restaurantOption->id }}" @selected($selectedRestaurant === $restaurantOption->id)>{{ $restaurantOption->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 rounded-brand text-xs font-semibold bg-brand-orange hover:bg-brand-orange-dark text-white shadow-sm transition-colors focus-ring touch-target">
                    Filtrer
                </button>
                @if($selectedAction !== '' || $selectedRestaurant > 0)
                    <a href="{{ url('/?view=admin&section=audit-logs') }}" class="px-4 py-2 rounded-brand text-xs font-semibold bg-gray-100 dark:bg-brand-dark text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-800 transition-colors focus-ring touch-target">
                        Réinitialiser
                    </a>
                @endif
            </div>
        </form>

        @if($auditLogs->isEmpty())
            <div class="p-12 bg-white dark:bg-brand-dark-card rounded-brand-lg border border-gray-200 dark:border-brand-dark-border text-center space-y-2">
                <h3 class="text-sm font-bold text-brand-text dark:text-white">Aucun événement</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Aucune action ne correspond à ces filtres pour le moment.</p>
            </div>
        @else
            <div class="bg-white dark:bg-brand-dark-card rounded-brand-lg border border-gray-200 dark:border-brand-dark-border shadow-2xs overflow-hidden">
                <ul class="divide-y divide-gray-100 dark:divide-brand-dark-border">
                    @foreach($auditLogs as $auditLog)
                        <li class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-brand-text dark:text-white">
                                    {{ $actionLabels[$auditLog->action] ?? 'Autre action' }}
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                    Par {{ $auditLog->actor?->name ?? 'le système' }}
                                    @if($auditLog->restaurant)
                                        · {{ $auditLog->restaurant->name }}
                                    @endif
                                </p>
                                @if(! empty($auditLog->metadata['reason']))
                                    <p class="text-[13px] text-gray-500 italic mt-0.5">« {{ $auditLog->metadata['reason'] }} »</p>
                                @endif
                            </div>
                            <time datetime="{{ $auditLog->created_at?->toIso8601String() }}" class="text-[13px] text-gray-400 shrink-0">
                                {{ $auditLog->created_at?->timezone('Africa/Abidjan')->format('d/m/Y à H:i') }}
                            </time>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div>
                {{ $auditLogs->links('pagination::simple-tailwind') }}
            </div>
        @endif
    </div>
</x-layouts.super-admin>
