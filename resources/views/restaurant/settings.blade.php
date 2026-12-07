@php
    $panelData = $panelData ?? app(\App\Services\RestaurantPanelDataService::class);
    $settingsData = $panelData->getSettingsData($restaurant);

    $memberships = $settingsData['memberships'];
    $openingHours = $settingsData['openingHours'];
    $subscription = $settingsData['subscription'];
    
    // Jours stockés de 0 (dimanche) à 6 (samedi), affichés du lundi au dimanche.
    $days = [
        1 => 'Lundi',
        2 => 'Mardi',
        3 => 'Mercredi',
        4 => 'Jeudi',
        5 => 'Vendredi',
        6 => 'Samedi',
        0 => 'Dimanche',
    ];
    $hoursForEditor = collect($days)->keys()->map(function ($day) use ($openingHours) {
        $hour = $openingHours->firstWhere('day_of_week', $day);

        return [
            'day_of_week' => $day,
            'is_closed' => (bool) ($hour?->is_closed ?? false),
            'opens_at' => $hour?->opens_at ? substr($hour->opens_at, 0, 5) : '',
            'closes_at' => $hour?->closes_at ? substr($hour->closes_at, 0, 5) : '',
        ];
    })->values();
@endphp

<div class="space-y-6">
    <!-- Barre Supérieure -->
    <div class="pb-4 border-b border-gray-200 dark:border-brand-dark-border">
        <h3 class="text-sm font-bold text-brand-text dark:text-white">Configuration de l'Établissement</h3>
    </div>

    <!-- 1. Équipe & Permissions du Personnel (RBAC) -->
    <div class="bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-brand-dark-border flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h4 class="text-sm font-bold text-brand-text dark:text-white">Équipe du Restaurant</h4>
            </div>
            <button type="button" id="btn-open-create-member" class="self-start sm:self-auto shrink-0 whitespace-nowrap px-3 py-1.5 bg-brand-orange hover:bg-brand-orange-dark text-white text-xs font-bold rounded-brand transition-colors shadow-xs flex items-center gap-1.5">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="3" d="M12 5v14M5 12h14"/></svg>
                <span>Ajouter un membre</span>
            </button>
        </div>

        <div class="divide-y divide-gray-100 dark:divide-brand-dark-border">
            @forelse($memberships as $membership)
                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 hover:bg-gray-50 dark:hover:bg-brand-dark/40 transition-colors" data-member-row="{{ $membership->id }}">
                    <div class="flex items-center gap-3">
                        @php
                            $memberName = trim(preg_replace('/\s*\(.*?\)\s*/u', ' ', (string) ($membership->user?->name ?: 'Utilisateur')));
                            $nameParts = collect(preg_split('/\s+/u', $memberName))
                                ->reject(fn ($part) => in_array(mb_strtolower($part), ['chef', 'm.', 'mme', 'dr']))
                                ->values();
                            $memberInitials = mb_strtoupper(
                                mb_substr($nameParts->first() ?? 'U', 0, 1) . ($nameParts->count() > 1 ? mb_substr($nameParts->last(), 0, 1) : '')
                            );
                        @endphp
                        <div class="w-9 h-9 rounded-full bg-brand-orange/15 text-brand-orange font-bold text-xs flex items-center justify-center shrink-0">
                            {{ $memberInitials }}
                        </div>
                        <div class="min-w-0">
                            <p class="font-bold text-sm text-brand-text dark:text-white truncate">{{ $memberName }}</p>
                            <p class="text-xs text-gray-500 truncate">{{ $membership->user?->email }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pl-12 sm:pl-0">
                        @php
                            $roleBadges = [
                                'owner' => 'bg-purple-100 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300',
                                'admin' => 'bg-purple-100 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300',
                                'manager' => 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300',
                                'cashier' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
                                'waiter' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
                                'staff' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
                                'kitchen' => 'bg-orange-100 text-orange-800 dark:bg-orange-950/60 dark:text-orange-300',
                            ];
                            $roleVal = $membership->role?->value ?? 'staff';
                        @endphp
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold whitespace-nowrap {{ $roleBadges[$roleVal] ?? 'bg-gray-100 text-gray-700' }}">
                            {{ $membership->role?->label() ?? 'Salle' }}
                        </span>

                        <span class="text-xs {{ ($membership->is_active ?? true) ? 'text-emerald-600' : 'text-gray-400' }} font-semibold">
                            {{ ($membership->is_active ?? true) ? 'Actif' : 'Suspendu' }}
                        </span>

                        @if($roleVal !== 'owner')
                            @if($membership->is_active && $membership->user?->last_login_at === null)
                                <button
                                    type="button"
                                    class="btn-resend-invitation inline-flex items-center justify-center p-1 text-gray-400 hover:text-brand-orange rounded hover:bg-brand-light dark:hover:bg-brand-orange/15 transition-colors"
                                    data-id="{{ $membership->id }}"
                                    data-email="{{ $membership->user?->email }}"
                                    title="Renvoyer l'invitation"
                                    aria-label="Renvoyer l'invitation à {{ $memberName }}"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                </button>
                            @endif
                            <button
                                type="button"
                                class="btn-edit-member inline-flex items-center justify-center p-1 text-gray-400 hover:text-brand-orange rounded hover:bg-brand-light dark:hover:bg-brand-orange/15 transition-colors"
                                data-id="{{ $membership->id }}"
                                data-name="{{ $memberName }}"
                                data-role="{{ $roleVal === 'staff' ? 'waiter' : $roleVal }}"
                                title="Modifier le rôle"
                                aria-label="Modifier le rôle de {{ $memberName }}"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <button
                                type="button"
                                class="btn-toggle-member-status inline-flex items-center justify-center px-2 py-1 text-xs font-semibold text-brand-orange rounded hover:bg-brand-light dark:hover:bg-brand-orange/15 transition-colors"
                                data-id="{{ $membership->id }}"
                                data-name="{{ $membership->user?->name }}"
                                data-active="{{ $membership->is_active ? '1' : '0' }}"
                                title="{{ $membership->is_active ? 'Suspendre les accès sans supprimer le compte' : 'Réactiver les accès' }}"
                            >
                                {{ $membership->is_active ? 'Suspendre' : 'Réactiver' }}
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-gray-400 text-xs">
                    Aucun membre rattaché à cet établissement.
                </div>
            @endforelse
        </div>
    </div>

    <!-- 2. Grille Deux Colonnes : Horaires d'Ouverture & Paramètres Établissement -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Horaires d'Ouverture Hebdomadaires -->
        <div class="bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg shadow-sm p-5">
            <div class="flex items-center justify-between gap-3 pb-3 border-b border-gray-100 dark:border-brand-dark-border">
                <h4 class="text-sm font-bold text-brand-text dark:text-white">
                    Horaires de Service Hebdomadaires
                </h4>
                <button
                    type="button"
                    id="btn-open-edit-hours"
                    class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-bold text-brand-orange bg-brand-light dark:bg-brand-orange/15 hover:bg-brand-orange hover:text-white rounded-brand transition-colors"
                    data-hours="{{ $hoursForEditor->toJson() }}"
                >
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Modifier</span>
                </button>
            </div>

            <div class="divide-y divide-gray-100 dark:divide-brand-dark-border mt-3 text-xs">
                @foreach($days as $d => $dayLabel)
                    @php
                        $dayHour = $openingHours->firstWhere('day_of_week', $d);
                    @endphp
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <span class="font-bold text-brand-text dark:text-white w-28">{{ $dayLabel }}</span>
                        @if($dayHour && !$dayHour->is_closed)
                            <span class="font-mono text-gray-600 dark:text-gray-300">
                                {{ substr($dayHour->opens_at, 0, 5) }} — {{ substr($dayHour->closes_at, 0, 5) }}
                            </span>
                            <span class="px-2 py-0.5 rounded text-[12px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-400">
                                Ouvert
                            </span>
                        @elseif($dayHour && $dayHour->is_closed)
                            <span class="font-mono text-gray-400">—</span>
                            <span class="px-2 py-0.5 rounded text-[12px] font-bold bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                Fermé
                            </span>
                        @else
                            <span class="font-mono text-gray-400">—</span>
                            <span class="px-2 py-0.5 rounded text-[12px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 whitespace-nowrap">
                                À renseigner
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Informations & Paramètres Opérationnels -->
        <div class="space-y-6">
            <!-- Formulaire de Configuration Opérationnelle -->
            <div class="bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg shadow-sm p-5 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-brand-dark-border">
                    <h4 class="text-sm font-bold text-brand-text dark:text-white">
                        Paramètres de Facturation &amp; Service
                    </h4>
                    <span class="text-[12px] font-bold text-brand-orange whitespace-nowrap">Appliqué immédiatement</span>
                </div>

                <div id="settings-save-alert" class="hidden p-2.5 rounded text-xs"></div>

                <form id="form-restaurant-settings" class="space-y-3 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="setting-tax-rate" class="font-bold text-gray-700 dark:text-gray-300 block mb-1">
                                Taux de TVA (%)
                            </label>
                            <input
                                type="number"
                                id="setting-tax-rate"
                                min="0"
                                max="100"
                                step="0.01"
                                value="{{ \App\Models\Restaurant::taxRatePercent($restaurant->settings['tax_rate'] ?? 0) }}"
                                class="w-full p-2.5 rounded-brand border border-gray-300 dark:border-brand-dark-border bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-white focus:outline-none focus:border-brand-orange"
                            />
                        </div>

                        <div>
                            <label for="setting-service-fee" class="font-bold text-gray-700 dark:text-gray-300 block mb-1">
                                Frais de service fixes ({{ $restaurant->currency_label }})
                            </label>
                            <input
                                type="number"
                                id="setting-service-fee"
                                min="0"
                                step="50"
                                value="{{ (int)(($restaurant->settings['service_fee_minor'] ?? 0) / 100) }}"
                                class="w-full p-2.5 rounded-brand border border-gray-300 dark:border-brand-dark-border bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-white focus:outline-none focus:border-brand-orange"
                            />
                        </div>
                    </div>

                    <div>
                        <label for="setting-prep-time" class="font-bold text-gray-700 dark:text-gray-300 block mb-1">
                            Temps de préparation cuisine par défaut (minutes)
                        </label>
                        <input
                            type="number"
                            id="setting-prep-time"
                            min="1"
                            max="180"
                            value="{{ (int)($restaurant->settings['estimated_preparation_minutes'] ?? 20) }}"
                            class="w-full p-2.5 rounded-brand border border-gray-300 dark:border-brand-dark-border bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-white focus:outline-none focus:border-brand-orange"
                        />
                    </div>

                    <button
                        type="submit"
                        id="btn-save-settings"
                        class="w-full py-2.5 bg-brand-orange hover:bg-brand-orange-dark text-white font-bold rounded-brand transition-colors shadow-xs"
                    >
                        Enregistrer la configuration
                    </button>
                </form>
            </div>

            <!-- Couleur des pages de l'établissement -->
            @can('update', $restaurant)
                @php
                    $brandColorService = app(\App\Services\RestaurantBrandColor::class);
                    $currentBrandColor = $brandColorService->colorFor($restaurant) ?? \App\Services\RestaurantBrandColor::DefaultColor;
                @endphp
                <div class="bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg shadow-sm p-5 space-y-4" id="brand-color-card" data-current-color="{{ $currentBrandColor }}" data-default-color="{{ \App\Services\RestaurantBrandColor::DefaultColor }}">
                    <div class="pb-3 border-b border-gray-100 dark:border-brand-dark-border">
                        <h4 class="text-sm font-bold text-brand-text dark:text-white">Couleur de vos pages</h4>
                        <p class="text-xs text-gray-500 mt-1">Appliquée au menu client, au suivi de commande, à l'espace gérant, à la caisse et à l'écran cuisine.</p>
                    </div>

                    <div id="brand-color-alert" class="hidden p-2.5 rounded text-xs"></div>

                    <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Couleurs proposées">
                        @foreach(\App\Services\RestaurantBrandColor::Presets as $presetColor => $presetLabel)
                            <button
                                type="button"
                                class="brand-color-preset w-9 h-9 rounded-full border-2 border-white dark:border-brand-dark-card shadow-sm ring-2 transition-transform hover:scale-110 {{ $presetColor === $currentBrandColor ? 'ring-brand-text dark:ring-white' : 'ring-transparent' }}"
                                style="background-color: {{ $presetColor }}"
                                data-color="{{ $presetColor }}"
                                role="radio"
                                aria-checked="{{ $presetColor === $currentBrandColor ? 'true' : 'false' }}"
                                aria-label="{{ $presetLabel }}"
                                title="{{ $presetLabel }}"
                            ></button>
                        @endforeach
                    </div>

                    <div class="flex items-center gap-3 text-xs">
                        <label for="brand-color-custom" class="font-bold text-gray-700 dark:text-gray-300">Autre couleur :</label>
                        <input type="color" id="brand-color-custom" value="{{ $currentBrandColor }}" class="w-12 h-9 p-0.5 rounded-brand border border-gray-300 dark:border-brand-dark-border bg-white dark:bg-brand-dark cursor-pointer">
                        <span id="brand-color-value" class="font-mono text-gray-500">{{ $currentBrandColor }}</span>
                    </div>

                    <div class="flex items-center gap-2 p-3 rounded-brand bg-brand-light dark:bg-brand-orange/10 text-xs">
                        <span class="px-3 py-1.5 bg-brand-orange text-white font-bold rounded-brand">Aperçu du bouton</span>
                        <span class="font-bold text-brand-orange">Texte en couleur</span>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-2">
                        <button type="button" id="btn-save-brand-color" class="flex-1 py-2.5 bg-brand-orange hover:bg-brand-orange-dark text-white text-xs font-bold rounded-brand transition-colors shadow-xs">
                            Enregistrer la couleur
                        </button>
                        <button type="button" id="btn-reset-brand-color" class="py-2.5 px-3 text-xs font-bold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-brand-dark hover:bg-gray-200 dark:hover:bg-brand-dark-border rounded-brand transition-colors">
                            Revenir à l'orange
                        </button>
                    </div>
                </div>
            @endcan

            <!-- Informations de l'établissement -->
            <div class="bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg shadow-sm p-5">
                <h4 class="text-sm font-bold text-brand-text dark:text-white pb-3 border-b border-gray-100 dark:border-brand-dark-border">
                    Informations de l'établissement
                </h4>
                <div class="mt-3 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-gray-500">Nom commercial</span>
                        <span class="font-bold text-brand-text dark:text-white text-right">{{ $restaurant->name }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-gray-500">Devise</span>
                        <span class="font-bold text-brand-text dark:text-white">Franc CFA ({{ $restaurant->currency_label }})</span>
                    </div>
                </div>
            </div>

            <!-- Abonnement SaaS -->
            <div class="bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg shadow-sm p-5">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-brand-dark-border">
                    <h4 class="text-sm font-bold text-brand-text dark:text-white">Abonnement Qreatery</h4>
                    @php
                        $subscriptionStatus = $subscription?->status->value ?? 'active';
                        $subscriptionStatusLabels = [
                            'trial' => 'Essai',
                            'trialing' => 'Essai',
                            'active' => 'Actif',
                            'grace_period' => 'Période de grâce',
                            'past_due' => 'Paiement en retard',
                            'suspended' => 'Suspendu',
                            'cancelled' => 'Résilié',
                            'canceled' => 'Résilié',
                            'expired' => 'Expiré',
                        ];
                        $subscriptionBadgeClass = $subscriptionStatus === 'active'
                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                            : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
                    @endphp
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold whitespace-nowrap {{ $subscriptionBadgeClass }}">
                        {{ $subscriptionStatusLabels[$subscriptionStatus] ?? ucfirst(str_replace('_', ' ', $subscriptionStatus)) }}
                    </span>
                </div>

                <div class="mt-3 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-gray-500">Formule active :</span>
                        <span class="font-bold text-brand-orange text-sm">{{ $subscription?->plan?->name ?? 'Plan Pro Qreatery' }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-500">Tarif récurrent :</span>
                        <span class="font-bold text-brand-text dark:text-white">
                            {{ number_format(($subscription?->plan?->price_minor ?? 3500000) / 100, 0, ',', ' ') }} {{ $restaurant->currency_label }} / mois
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-500">Échéance de renouvellement :</span>
                        <span class="font-semibold text-gray-700 dark:text-gray-300">
                            {{ $subscription?->ends_at ? $subscription->ends_at->format('d/m/Y') : now()->addMonths(1)->format('d/m/Y') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
