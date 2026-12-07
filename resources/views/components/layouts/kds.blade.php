<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('partials.theme')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B0F19">

    <title>{{ $title ?? 'Écran cuisine · Qreatery' }}</title>

    @fonts

    <!-- Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    @include('partials.restaurant-brand')
</head>
<body class="min-h-full md:h-full bg-gray-50 dark:bg-[#080C14] text-gray-900 dark:text-gray-100 font-sans antialiased flex flex-col md:overflow-hidden select-none selection:bg-brand-orange selection:text-white">
    <!-- Barre KDS supérieure haute visibilité avec effet glassmorphism -->
    <header class="bg-white dark:bg-[#0B0F19] border-b border-gray-200 dark:border-gray-800/80 px-3 sm:px-4 py-2.5 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 shrink-0 shadow-lg z-20">
        <div class="flex items-center gap-3 min-w-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="relative flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-brand-orange opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-brand-orange shadow-xs"></span>
                </span>
                <h1 class="text-lg font-black tracking-wide text-gray-900 dark:text-white flex items-center gap-2.5 min-w-0">
                    <span class="whitespace-nowrap">Cuisine</span>
                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-gray-100 dark:bg-[#111827] border border-gray-300 dark:border-gray-700/80 text-brand-orange tracking-normal shadow-2xs truncate max-w-[40vw] sm:max-w-none">
                        {{ $restaurantName ?? 'Qreatery' }}
                    </span>
                </h1>
            </div>

            <!-- Indicateur de flux temps réel / polling REC-13 -->
            <div id="kds-connection-badge" class="flex items-center gap-1.5 px-3 py-1 rounded-full bg-gray-100 dark:bg-gray-900 border border-gray-300 dark:border-gray-700 text-gray-600 dark:text-gray-400 text-xs font-medium whitespace-nowrap shrink-0">
                <span class="w-2 h-2 rounded-full bg-current"></span>
                <span id="kds-connection-label">Connexion…</span>
            </div>
        </div>

        <!-- Centre : Compteurs d'état & Légende sévérité -->
        @if(isset($headerMetrics))
            <div class="order-last md:order-none w-full md:w-auto flex flex-wrap items-center gap-2 sm:gap-3">
                {{ $headerMetrics }}
            </div>
        @else
            <div class="hidden lg:flex items-center gap-2.5 text-xs">
                <div class="flex items-center gap-1.5 bg-gray-100 dark:bg-[#111827] px-3 py-1 rounded-full border border-gray-200 dark:border-gray-800">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span class="text-gray-600 dark:text-gray-400 font-medium">&lt; 15 min</span>
                </div>
                <div class="flex items-center gap-1.5 bg-gray-100 dark:bg-[#111827] px-3 py-1 rounded-full border border-gray-200 dark:border-gray-800">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    <span class="text-gray-600 dark:text-gray-400 font-medium">15 à 30 min</span>
                </div>
                <div class="flex items-center gap-1.5 bg-gray-100 dark:bg-[#111827] px-3 py-1 rounded-full border border-gray-200 dark:border-gray-800">
                    <span class="w-2 h-2 rounded-full bg-brand-orange"></span>
                    <span class="text-gray-600 dark:text-gray-400 font-medium">30 à 45 min</span>
                </div>
                <div class="flex items-center gap-1.5 bg-rose-950/50 px-3 py-1 rounded-full border border-rose-800/60">
                    <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                    <span class="text-rose-400 font-bold">plus de 45 min (retard)</span>
                </div>
            </div>
        @endif

        <!-- Droite : Son et Horloge KDS haute visibilité -->
        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            @include('partials.theme-toggle')
            @include('partials.logout-button')
            <button
                type="button"
                id="kds-audio-toggle"
                class="touch-target px-3 py-1.5 bg-gray-100 dark:bg-[#111827] hover:bg-gray-200 dark:hover:bg-gray-800 border border-gray-300 dark:border-gray-700/80 rounded-brand text-xs font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-2 transition-all active:scale-95 focus-ring shadow-xs"
                aria-label="Activer ou désactiver les alertes sonores"
            >
                <svg class="w-4 h-4 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                </svg>
                <span id="kds-audio-label" class="hidden sm:inline">Son activé</span>
            </button>

            <div id="kds-live-clock" class="hidden sm:block text-sm font-mono font-bold text-amber-400 bg-gray-100 dark:bg-[#111827] px-3.5 py-1.5 rounded-brand border border-gray-300 dark:border-gray-700/80 shadow-xs tracking-wider">
                {{ now()->format('H:i:s') }}
            </div>
        </div>
    </header>

    <!-- Vue principale KDS (Grille fluide pour colonnes Kanban) -->
    <main class="flex-1 md:min-h-0 md:overflow-hidden p-3 sm:p-4 bg-gray-50 dark:bg-[#080C14]">
        {{ $slot }}
    </main>

    @stack('modals')

    @stack('scripts')
    <script>
        // Horloge KDS en secondes
        setInterval(function() {
            var clock = document.getElementById('kds-live-clock');
            if (clock) {
                var now = new Date();
                clock.textContent = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            }
        }, 1000);
    </script>
</body>
</html>
