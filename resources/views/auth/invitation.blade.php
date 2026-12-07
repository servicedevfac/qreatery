<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('partials.theme')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F97316">

    <title>Créer mon compte{{ $restaurantName ? ' · '.$restaurantName : ' · Qreatery' }}</title>

    @fonts

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.restaurant-brand', ['brandRestaurant' => $restaurant])
</head>
<body class="min-h-full bg-gray-50 dark:bg-brand-dark text-brand-text dark:text-gray-100 font-sans antialiased flex items-center justify-center p-6">
    <main class="w-full max-w-md bg-white dark:bg-brand-dark-card border border-gray-200 dark:border-brand-dark-border rounded-brand-lg shadow-sm p-8 space-y-6">
        <div class="text-center">
            <a href="/" class="inline-flex items-center gap-2.5 font-black text-lg tracking-tight text-brand-text dark:text-white">
                <span class="w-12 h-12 rounded-brand bg-brand-orange text-white flex items-center justify-center text-lg shadow-sm overflow-hidden">
                    @if($restaurant?->logo_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($restaurant->logo_path) }}" alt="{{ $restaurantName }}" class="w-full h-full object-cover">
                    @else
                        {{ $restaurantName ? mb_strtoupper(mb_substr($restaurantName, 0, 1)) : 'Q' }}
                    @endif
                </span>
                <span>{{ $restaurantName ?? 'Qreatery' }}</span>
            </a>
        </div>

        @if(! $isValid)
            <div class="space-y-3 text-center">
                <h1 class="text-xl font-bold text-brand-text dark:text-white">Lien d'invitation expiré</h1>
                <p class="text-base text-gray-600 dark:text-gray-300 leading-relaxed">
                    Ce lien n'est plus valable. Demandez au propriétaire de l'établissement de vous renvoyer une invitation.
                </p>
                <a href="/login" class="inline-flex items-center justify-center w-full min-h-11 px-4 py-2.5 bg-brand-orange hover:bg-brand-orange-dark text-white text-base font-bold rounded-brand transition-colors shadow-sm">
                    Aller à la connexion
                </a>
            </div>
        @else
            <div class="space-y-1.5 text-center">
                <h1 class="text-xl font-bold text-brand-text dark:text-white">Créer mon compte</h1>
                <p class="text-base text-gray-600 dark:text-gray-300">
                    @if($restaurantName)
                        Vous rejoignez l'équipe de <strong>{{ $restaurantName }}</strong>.
                    @else
                        Vous avez été invité à rejoindre une équipe sur Qreatery.
                    @endif
                </p>
            </div>

            @if($errors->any())
                <div class="p-3 rounded-brand bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/50 text-sm text-red-700 dark:text-red-300 space-y-1" role="alert">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('invitation.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                @if($restaurant)
                    <input type="hidden" name="restaurant" value="{{ $restaurant->slug }}">
                @endif

                <div class="space-y-1.5">
                    <label for="invitation-email" class="block text-sm font-semibold text-gray-700 dark:text-gray-200">Adresse e-mail</label>
                    <input id="invitation-email" type="email" name="email" value="{{ $email }}" readonly
                        class="w-full px-3 py-2.5 text-base bg-gray-100 dark:bg-brand-dark border border-gray-200 dark:border-brand-dark-border rounded-brand text-gray-600 dark:text-gray-300">
                </div>

                <div class="space-y-1.5">
                    <label for="invitation-name" class="block text-sm font-semibold text-gray-700 dark:text-gray-200">Nom complet</label>
                    <input id="invitation-name" type="text" name="name" value="{{ old('name', $name) }}" required autocomplete="name"
                        class="w-full px-3 py-2.5 text-base bg-white dark:bg-brand-dark border border-gray-300 dark:border-brand-dark-border rounded-brand focus:ring-1 focus:ring-brand-orange focus:border-brand-orange">
                </div>

                <div class="space-y-1.5">
                    <label for="invitation-password" class="block text-sm font-semibold text-gray-700 dark:text-gray-200">Mot de passe</label>
                    <div class="relative">
                        <input id="invitation-password" type="password" name="password" required autocomplete="new-password"
                            class="w-full px-3 py-2.5 text-base bg-white dark:bg-brand-dark border border-gray-300 dark:border-brand-dark-border rounded-brand focus:ring-1 focus:ring-brand-orange focus:border-brand-orange pr-12">
                        <x-password-toggle target="invitation-password" />
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Au moins 8 caractères, avec majuscules, minuscules et chiffres.</p>
                </div>

                <div class="space-y-1.5">
                    <label for="invitation-password-confirmation" class="block text-sm font-semibold text-gray-700 dark:text-gray-200">Confirmer le mot de passe</label>
                    <div class="relative">
                        <input id="invitation-password-confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                            class="w-full px-3 py-2.5 text-base bg-white dark:bg-brand-dark border border-gray-300 dark:border-brand-dark-border rounded-brand focus:ring-1 focus:ring-brand-orange focus:border-brand-orange pr-12">
                        <x-password-toggle target="invitation-password-confirmation" />
                    </div>
                </div>

                <button type="submit" class="w-full inline-flex items-center justify-center min-h-11 px-4 py-2.5 bg-brand-orange hover:bg-brand-orange-dark text-white text-base font-bold rounded-brand transition-colors shadow-sm">
                    Créer mon compte et accéder à mon espace
                </button>
            </form>
        @endif
    </main>
</body>
</html>
