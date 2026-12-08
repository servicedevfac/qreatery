@php
    $panelData = $panelData ?? app(\App\Services\RestaurantPanelDataService::class);
    $tablesData = $panelData->getTablesData($restaurant);

    $tables = $tablesData['tables'];
    $takeawayQr = $tablesData['takeawayQr'];
    $qrConfig = $tablesData['qrConfig'];
    $activeOrdersByTable = $tablesData['activeOrdersByTable'];
@endphp

<div class="space-y-6">
    <!-- Barre Supérieure d'Actions -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pb-4 border-b border-gray-200 dark:border-brand-dark-border">
        <div>
            <h3 class="text-sm font-bold text-brand-text dark:text-white flex items-center gap-2">
                <span>Plan de Salle &amp; QR Codes</span>
                <span class="whitespace-nowrap px-2 py-0.5 rounded-full text-[13px] font-bold bg-brand-orange/10 text-brand-orange">
                    {{ $tables->count() }} tables
                </span>
            </h3>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Bouton Options de Configuration QR Codes -->
            <button type="button" id="btn-open-qr-config" class="px-3.5 py-2 bg-white dark:bg-brand-dark-card hover:border-brand-orange border border-gray-200 dark:border-brand-dark-border text-brand-text dark:text-white text-xs font-bold rounded-brand transition-colors flex items-center gap-1.5 shadow-xs">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span>Configuration QR Codes</span>
            </button>

            <!-- Bouton Impression de la Planche Complète -->
            <a href="/api/v1/restaurants/{{ $restaurant->id }}/qr-codes/print-sheet" target="_blank" id="btn-print-qr-sheet" class="px-3.5 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-brand-dark dark:hover:bg-gray-800 text-gray-700 dark:text-gray-200 text-xs font-bold rounded-brand border border-gray-200 dark:border-brand-dark-border transition-colors flex items-center gap-1.5 shadow-xs">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Planche QR (PDF A4)</span>
            </a>

            <!-- Bouton Création Table -->
            <button type="button" id="btn-open-create-table" class="px-3.5 py-2 bg-brand-orange hover:bg-brand-orange-dark text-white text-xs font-bold rounded-brand transition-colors shadow-sm flex items-center gap-1.5">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="3" d="M12 5v14M5 12h14"/></svg>
                <span>Nouvelle Table</span>
            </button>
        </div>
    </div>

    <!-- Bandeau Récapitulatif de la Configuration Active des QR Codes -->
    <div class="bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg p-4 flex flex-wrap items-center justify-between gap-4 text-xs shadow-xs">
        <div class="flex flex-wrap items-center gap-6">
            <div class="flex items-start gap-2">
                <svg class="w-4 h-4 mt-0.5 text-brand-orange shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <div class="flex flex-wrap items-baseline gap-x-1">
                    <span class="font-bold text-gray-700 dark:text-gray-300">Commande à table :</span>
                    <span class="font-semibold {{ ($qrConfig['allow_table_ordering'] ?? true) ? 'text-emerald-600' : 'text-amber-600' }}">
                        {{ ($qrConfig['allow_table_ordering'] ?? true) ? 'Activée (Commande directe)' : 'Menu digital seul (Consultation)' }}
                    </span>
                </div>
            </div>

            <div class="flex items-start gap-2">
                <svg class="w-4 h-4 mt-0.5 text-brand-orange shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                <div class="flex flex-wrap items-baseline gap-x-1">
                    <span class="font-bold text-gray-700 dark:text-gray-300">Appel serveur / Addition :</span>
                    <span class="font-semibold {{ ($qrConfig['allow_waiter_call'] ?? true) ? 'text-emerald-600' : 'text-gray-400' }}">
                        {{ ($qrConfig['allow_waiter_call'] ?? true) ? 'Activé' : 'Désactivé' }}
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-brand-orange shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4 5 5 0 013-4.5V11a7 7 0 1114 0v1.5a5 5 0 013 4.5 4 4 0 01-4 4H7z"/></svg>
                <div class="flex items-center gap-1.5">
                    <span class="font-bold text-gray-700 dark:text-gray-300">Couleur du QR code :</span>
                    <span class="w-3.5 h-3.5 rounded-full inline-block border border-gray-300" style="background-color: {{ $qrConfig['qr_color'] ?? '#F97316' }}"></span>
                </div>
            </div>
        </div>

        <button type="button" class="btn-trigger-qr-config text-brand-orange hover:underline font-bold text-xs flex items-center gap-1">
            <span>Modifier la configuration</span>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
        </button>
    </div>

    <!-- Carte Spéciale : QR Code Général pour Commandes À Emporter (Takeaway) -->
    <div class="bg-gradient-to-r from-orange-500/10 via-amber-500/10 to-transparent border border-brand-orange/30 rounded-brand-lg p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-5 shadow-sm">
        <div class="flex flex-wrap items-center gap-4">
            <div class="w-48 h-48 rounded-brand bg-white border border-brand-orange/30 p-2 flex items-center justify-center shrink-0 shadow-sm">
                @if($takeawayQr)
                    @can('manageQrCodes', $restaurant)
                        <img src="{{ route('api.v1.restaurants.qr-codes.download', ['restaurant' => $restaurant->id, 'qrCode' => $takeawayQr->id, 'format' => 'svg', 'inline' => 1]) }}" alt="QR code du menu à emporter à scanner" class="w-full h-full" width="176" height="176">
                    @endcan
                @else
                <!-- SVG QR Code Icon -->
                <svg class="w-12 h-12 text-brand-orange" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h6v6H3V3zm12 0h6v6h-6V3zm-12 12h6v6H3v-6zm15 3h.01M18 15h3v3h-3v-3zm-3 3v3h3v-3h-3zm0-3h3v-3h-3v3zM6 6h.01M18 6h.01M6 18h.01"/></svg>
                @endif
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-orange whitespace-nowrap">Accès comptoir</span>
                    @if($takeawayQr)
                        <span class="px-2 py-0.5 rounded-full text-[12px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">Actif</span>
                    @endif
                </div>
                <h4 class="font-bold text-base text-brand-text dark:text-white mt-1">QR code « À emporter »</h4>
                <p class="text-xs text-gray-500 mt-0.5 max-w-lg">
                    Scannez ce QR code directement à l’écran ou imprimez-le pour le comptoir.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 w-full md:w-auto shrink-0">
            @if($takeawayQr)
                <a href="/api/v1/restaurants/{{ $restaurant->id }}/qr-codes/{{ $takeawayQr->id }}/download?format=svg" class="px-3 py-1.5 bg-white dark:bg-brand-dark-card hover:border-brand-orange border border-gray-200 dark:border-brand-dark-border text-brand-text dark:text-white text-xs font-bold rounded-brand transition-colors flex items-center gap-1.5 shadow-xs" title="Télécharger le fichier vectoriel SVG">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>SVG</span>
                </a>
                <a href="/api/v1/restaurants/{{ $restaurant->id }}/qr-codes/{{ $takeawayQr->id }}/download?format=pdf" class="px-3 py-1.5 bg-white dark:bg-brand-dark-card hover:border-brand-orange border border-gray-200 dark:border-brand-dark-border text-brand-text dark:text-white text-xs font-bold rounded-brand transition-colors flex items-center gap-1.5 shadow-xs" title="Télécharger l'affiche A5 PDF">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>PDF A5</span>
                </a>
                <a href="{{ url('/?qr='.$takeawayQr->token) }}" target="_blank" class="px-3.5 py-1.5 bg-brand-orange hover:bg-brand-orange-dark text-white text-xs font-bold rounded-brand transition-colors shadow-sm flex items-center gap-1">
                    <span>Tester le menu ↗</span>
                </a>
            @else
                @can('manageQrCodes', $restaurant)
                    <button type="button" class="btn-create-takeaway-qr px-3.5 py-2 bg-brand-orange hover:bg-brand-orange-dark text-white text-xs font-bold rounded-brand transition-colors shadow-sm disabled:opacity-60 disabled:cursor-wait">
                        Générer le QR code à emporter
                    </button>
                @endcan
            @endif
        </div>
    </div>

    <!-- Grille des Tables du Restaurant -->
    <div data-live-region="tables-grid">
        <div class="flex items-center justify-between mb-4">
            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">
                Tables en Salle &amp; Terrasses ({{ $tables->count() }})
            </h4>
            <div class="flex items-center gap-4 text-xs font-medium text-gray-500">
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Libre</span>
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span> Occupée / En cours</span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @forelse($tables as $table)
                @php
                    $isOccupied = $table->is_occupied;
                    $activeOrdersCount = $activeOrdersByTable->get($table->id, collect())->count();
                    $qr = $table->qrCodes->firstWhere('status', 'active');
                @endphp
                <div class="table-card bg-white dark:bg-brand-dark-card border {{ $isOccupied ? 'border-amber-400 dark:border-amber-500/50 shadow-amber-500/5' : 'border-gray-200 dark:border-brand-dark-border' }} rounded-brand-lg p-5 shadow-sm hover:border-brand-orange/40 transition-all flex flex-col justify-between"
                     data-id="{{ $table->id }}">
                    <div>
                        <!-- En-tête de la carte table -->
                        <div class="flex items-start justify-between">
                            <div>
                                <span class="text-[12px] font-bold uppercase tracking-wider text-gray-400">
                                    Table #{{ $table->id }}
                                </span>
                                <h4 class="font-bold text-lg text-brand-text dark:text-white truncate">
                                    {{ $table->label }}
                                </h4>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $isOccupied ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' }}">
                                {{ $isOccupied ? 'Occupée' : 'Libre' }}
                                @if($isOccupied && $activeOrdersCount > 0)
                                    ({{ $activeOrdersCount }})
                                @endif
                            </span>
                        </div>

                        <!-- Caractéristiques -->
                        <div class="mt-3 flex items-center gap-3 text-xs text-gray-500">
                            <span class="flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <span>{{ $table->capacity }} couverts</span>
                            </span>
                            <span>•</span>
                            <span class="{{ $table->is_active ? 'text-emerald-600 font-medium' : 'text-gray-400' }}">
                                {{ $table->is_active ? 'Active' : 'Désactivée' }}
                            </span>
                        </div>

                        <!-- Bloc QR Code & Token -->
                        @if($qr)
                            <div class="mt-4 p-3 bg-gray-50 dark:bg-brand-dark rounded-brand border border-gray-100 dark:border-brand-dark-border space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-sm font-bold text-gray-700 dark:text-gray-200 whitespace-nowrap">QR code</span>
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0" aria-hidden="true"></span>
                                        Actif
                                    </span>
                                </div>
                                <button
                                    type="button"
                                    class="btn-config-table-qr w-full h-10 rounded-brand bg-brand-light dark:bg-brand-orange/15 hover:bg-brand-orange hover:text-white text-brand-orange text-xs font-bold transition-colors inline-flex items-center justify-center gap-1.5"
                                    data-table-id="{{ $table->id }}"
                                    data-table-label="{{ $table->label }}"
                                    data-table-capacity="{{ $table->capacity }}"
                                    data-table-active="{{ $table->is_active ? '1' : '0' }}"
                                    data-qr-id="{{ $qr->id }}"
                                    data-qr-token="{{ $qr->token }}"
                                    title="Afficher et configurer le QR code de cette table"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span>Gérer le QR code</span>
                                </button>
                            </div>
                        @else
                            <div class="mt-4 p-3 bg-amber-50 dark:bg-amber-950/30 rounded-brand text-xs text-amber-700 dark:text-amber-300 space-y-2.5">
                                <p class="font-semibold">Aucun QR code actif pour cette table.</p>
                                <button type="button" class="btn-create-table-qr w-full h-10 rounded-brand bg-brand-orange hover:bg-brand-orange-dark text-white text-xs font-bold transition-colors inline-flex items-center justify-center gap-1.5" data-table-id="{{ $table->id }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="3" d="M12 5v14M5 12h14"/></svg>
                                    <span>Générer le QR code</span>
                                </button>
                            </div>
                        @endif
                    </div>

                    <!-- Actions Table -->
                    @php
                        $tableAction = 'h-10 px-2 rounded-brand border text-xs font-bold transition-colors inline-flex items-center justify-center gap-1.5 whitespace-nowrap';
                    @endphp
                    <div class="mt-5 pt-3 border-t border-gray-100 dark:border-brand-dark-border space-y-2">
                        @if($isOccupied && auth()->user()?->can('releaseTables', $restaurant))
                            <button
                                type="button"
                                class="btn-close-table w-full {{ $tableAction }} border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100"
                                data-id="{{ $table->id }}"
                                data-label="{{ $table->label }}"
                                title="Clôturer les commandes et libérer la table"
                            >
                                Libérer la table
                            </button>
                        @endif

                        <div class="grid grid-cols-2 gap-2">
                            @if($qr)
                                <a href="/?qr={{ $qr->token }}" target="_blank" class="{{ $tableAction }} border-gray-200 dark:border-brand-dark-border bg-gray-50 dark:bg-brand-dark text-gray-700 dark:text-gray-200 hover:bg-brand-orange hover:text-white hover:border-brand-orange" title="Ouvrir le menu client de cette table">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    <span>Tester</span>
                                </a>
                                <a href="/api/v1/restaurants/{{ $restaurant->id }}/qr-codes/{{ $qr->id }}/download?format=pdf" target="_blank" class="{{ $tableAction }} border-gray-200 dark:border-brand-dark-border bg-gray-50 dark:bg-brand-dark text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800" title="Télécharger le chevalet A5 en PDF">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <span>PDF</span>
                                </a>
                            @endif
                            <button
                                type="button"
                                class="btn-edit-table {{ $tableAction }} border-gray-200 dark:border-brand-dark-border text-gray-700 dark:text-gray-200 hover:text-brand-orange hover:border-brand-orange hover:bg-brand-light dark:hover:bg-brand-orange/15"
                                data-id="{{ $table->id }}"
                                data-label="{{ $table->label }}"
                                data-capacity="{{ $table->capacity }}"
                                data-active="{{ $table->is_active ? '1' : '0' }}"
                                title="Modifier la table"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>Modifier</span>
                            </button>
                            <button
                                type="button"
                                class="btn-delete-table {{ $tableAction }} border-gray-200 dark:border-brand-dark-border text-gray-700 dark:text-gray-200 hover:text-red-600 hover:border-red-300 hover:bg-red-50 dark:hover:bg-red-950/40"
                                data-id="{{ $table->id }}"
                                data-label="{{ $table->label }}"
                                title="Supprimer la table"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Supprimer</span>
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-4 text-center py-12 bg-white dark:bg-brand-dark-card rounded-brand-lg border border-gray-200 dark:border-brand-dark-border text-gray-400 text-sm">
                    Aucune table enregistrée pour ce restaurant. Cliquez sur « + Nouvelle Table » pour en ajouter une.
                </div>
            @endforelse
        </div>
    </div>
</div>
